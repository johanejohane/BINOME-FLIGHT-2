<?php

declare(strict_types=1);

namespace app\models;

use app\utils\ListQuery;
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

    // Colonnes triables : clé de l'adresse => expression SQL.
    // Seules ces expressions écrites ici arrivent dans ORDER BY : jamais du texte venu de l'adresse.
    public const SORTABLE = [
        'id' => 'o.id',
        'customer' => 'u.username COLLATE NOCASE',
        'status' => 'o.status',
        'lines' => 'line_count',
        'total' => 'o.total_cents',
        'date' => 'o.created_at',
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

    /**
     * Compter les commandes correspondant aux filtres.
     *
     * @param int|null            $userId  null = toutes les commandes, sinon celles d'un client
     * @param array<string,mixed> $filters q, status, date_from, date_to
     */
    public static function countAll(
        PdoWrapper $db,
        ?int $userId,
        array $filters = []
    ): int {
        [$where, $params] = self::buildWhere($userId, $filters);

        return (int) $db->fetchField(
            'SELECT COUNT(*)
             FROM orders o
             INNER JOIN users u ON u.id = o.user_id'
            . $where,
            $params
        );
    }

    /**
     * Afficher une page de commandes filtrées et triées.
     *
     * @param array<string,mixed> $filters q, status, date_from, date_to
     */
    public static function findPage(
        PdoWrapper $db,
        int $limit,
        int $offset,
        ?int $userId,
        array $filters = [],
        string $sort = 'id',
        string $dir = 'desc'
    ): array {
        [$where, $params] = self::buildWhere($userId, $filters);

        // Colonne issue de la liste blanche, sens limité à ASC ou DESC.
        $orderBy = self::SORTABLE[$sort] ?? self::SORTABLE['id'];
        $direction = strtolower($dir) === 'asc' ? 'ASC' : 'DESC';

        $params[] = $limit;
        $params[] = $offset;

        $rows = $db->fetchAll(
            'SELECT o.id, o.status, o.total_cents, o.created_at,
                    u.username AS customer_name,
                    (SELECT COUNT(*)
                     FROM order_lines l
                     WHERE l.order_id = o.id) AS line_count
             FROM orders o
             INNER JOIN users u ON u.id = o.user_id'
            . $where
            // o.id en dernier critère : l'ordre reste stable d'une page à l'autre
            . ' ORDER BY ' . $orderBy . ' ' . $direction . ', o.id ASC
             LIMIT ? OFFSET ?',
            $params
        );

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

    /**
     * Construit la clause WHERE. Les valeurs sont toujours passées en paramètres (?),
     * jamais collées dans le texte SQL.
     *
     * @param  array<string,mixed> $filters
     * @return array{0: string, 1: array<int,mixed>}
     */
    private static function buildWhere(?int $userId, array $filters): array
    {
        $conditions = [];
        $params = [];

        // Un utilisateur simple ne voit que ses commandes
        if ($userId !== null) {
            $conditions[] = 'o.user_id = ?';
            $params[] = $userId;
        }

        // Statut
        $status = $filters['status'] ?? '';
        if (is_string($status) && isset(self::STATUS_LABELS[$status])) {
            $conditions[] = 'o.status = ?';
            $params[] = $status;
        }

        // Dates (création) : du jour 00:00 inclus jusqu'au lendemain 00:00 exclu
        $from = ListQuery::date($filters['date_from'] ?? null);
        if ($from !== null) {
            $conditions[] = 'o.created_at >= ?';
            $params[] = $from . ' 00:00:00';
        }

        $to = ListQuery::date($filters['date_to'] ?? null);
        if ($to !== null) {
            $conditions[] = 'o.created_at < ?';
            $params[] = ListQuery::nextDay($to) . ' 00:00:00';
        }

        // Recherche : numéro de commande ; pour un gestionnaire aussi nom ou email du client
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $parts = [];

            $number = ltrim($q, '#');
            if (preg_match('/\A\d{1,9}\z/', $number) === 1) {
                $parts[] = 'o.id = ?';
                $params[] = (int) $number;
            }

            if ($userId === null) {
                $like = ListQuery::likePattern($q);
                $parts[] = 'u.username LIKE ?' . ListQuery::LIKE_ESCAPE;
                $params[] = $like;
                $parts[] = 'u.email LIKE ?' . ListQuery::LIKE_ESCAPE;
                $params[] = $like;
            }

            // Aucun critère possible (ex. texte cherché par un utilisateur simple) : aucun résultat
            $conditions[] = $parts === [] ? '0 = 1' : '(' . implode(' OR ', $parts) . ')';
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        return [$where, $params];
    }
}