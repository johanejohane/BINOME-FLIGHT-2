<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;

final class Order
{
    // Statuts autorisés (identiques au CHECK du schéma SQL).
    public const STATUS_LABELS = [
        'draft' => 'Brouillon',
        'validated' => 'Validée',
        'delivered' => 'Livrée',
        'cancelled' => 'Annulée',
    ];
   // Changements de statut permis : statut actuel => statuts suivants.
    // « delivered » et « cancelled » sont des statuts finaux.
    private const TRANSITIONS = [
        'draft' => ['validated', 'cancelled'],
        'validated' => ['delivered', 'cancelled'],
        'delivered' => [],
        'cancelled' => [],
    ];

    // Texte à afficher pour un statut (le texte, pas seulement une couleur).
    public static function label(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? $status;
    }
    // Vérifier qu'un changement de statut est permis
    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    // Compter les commandes (null = toutes, sinon celles d'un client)
    public static function countAll(PdoWrapper $db, ?int $userId): int
    {
        if ($userId === null) {
            return (int) $db->fetchField('SELECT COUNT(*) FROM orders');
        }

        return (int) $db->fetchField(
            'SELECT COUNT(*) FROM orders WHERE user_id = ?',
            [$userId]
        );
    }

    // Afficher les commandes avec pagination (null = toutes, sinon celles d'un client)
    public static function findPage(
        PdoWrapper $db,
        int $limit,
        int $offset,
        ?int $userId
    ): array {
        $sql = 'SELECT o.id, o.status, o.total_cents, o.created_at,
                       u.username AS customer_name,
                       (SELECT COUNT(*)
                        FROM order_lines l
                        WHERE l.order_id = o.id) AS line_count
                FROM orders o
                INNER JOIN users u ON u.id = o.user_id';
        $params = [];

        if ($userId !== null) {
            $sql .= ' WHERE o.user_id = ?';
            $params[] = $userId;
        }

        $sql .= ' ORDER BY o.id DESC LIMIT ? OFFSET ?';
        $params[] = $limit;
        $params[] = $offset;

        $rows = $db->fetchAll($sql, $params);

        $orders = [];

        foreach ($rows as $row) {
            $orders[] = $row->getData();
        }

        return $orders;
    }

    // Rechercher une commande par son ID (avec son client)
    public static function findById(PdoWrapper $db, int $id): ?array
    {
        $row = $db->fetchRow(
            'SELECT o.id, o.user_id, o.status, o.total_cents,
                    o.created_at, o.updated_at,
                    u.username AS customer_name,
                    u.email AS customer_email
             FROM orders o
             INNER JOIN users u ON u.id = o.user_id
             WHERE o.id = ?',
            [$id]
        );

        $data = $row->getData();
        if ($data === []) {
            return null;
        }
        return $data;
    }

    // Créer une commande vide (statut « draft », total à 0)
    public static function create(PdoWrapper $db, int $userId): int
    {
        $db->runQuery(
            'INSERT INTO orders (user_id) VALUES (?)',
            [$userId]
        );

        return (int) $db->lastInsertId();
    }

    // Recalculer le total à partir des lignes : somme des quantité × prix unitaire.
    // Appelée à chaque ajout, modification ou retrait de ligne.
    public static function recalculateTotal(PdoWrapper $db, int $orderId): void
    {
        $db->runQuery(
            'UPDATE orders
             SET total_cents = (
                     SELECT COALESCE(SUM(quantity * unit_price_cents), 0)
                     FROM order_lines
                     WHERE order_id = ?
                 ),
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = ?',
            [$orderId, $orderId]
        );
    }

    // Changer le statut. La condition « status = ancien statut » rend le changement
    // atomique : si quelqu'un l'a modifié entre-temps, rien n'est mis à jour.
    public static function changeStatus(
        PdoWrapper $db,
        int $id,
        string $from,
        string $to
    ): bool {
        if (!self::canTransition($from, $to)) {
            return false;
        }

        $result = $db->runQuery(
            'UPDATE orders
             SET status = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND status = ?',
            [$to, $id, $from]
        );

        return $result->rowCount() > 0;
    }
}