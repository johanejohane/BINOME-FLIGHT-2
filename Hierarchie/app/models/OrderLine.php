<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;
use Throwable;

final class OrderLine
{
    // Quantité maximale par ligne (identique au CHECK du schéma SQL).
    public const MAX_QUANTITY = 999;

    // Lignes d'une commande, avec le nom du produit et le total de chaque ligne
    public static function findByOrder(PdoWrapper $db, int $orderId): array
    {
        $rows = $db->fetchAll(
            'SELECT l.id, l.product_id, l.quantity, l.unit_price_cents,
                    (l.quantity * l.unit_price_cents) AS line_total_cents,
                    p.name AS product_name
             FROM order_lines l
             INNER JOIN products p ON p.id = l.product_id
             WHERE l.order_id = ?
             ORDER BY l.id ASC',
            [$orderId]
        );

        $lines = [];

        foreach ($rows as $row) {
            $lines[] = $row->getData();
        }

        return $lines;
    }

    // Compter les lignes d'une commande
    public static function countByOrder(PdoWrapper $db, int $orderId): int
    {
        return (int) $db->fetchField(
            'SELECT COUNT(*) FROM order_lines WHERE order_id = ?',
            [$orderId]
        );
    }

    // Rechercher une ligne PAR SON ID ET PAR SA COMMANDE : l'identifiant de ligne
    // vient de l'adresse, on vérifie donc qu'elle appartient bien à cette commande.
    public static function findInOrder(
        PdoWrapper $db,
        int $lineId,
        int $orderId
    ): ?array {
        $row = $db->fetchRow(
            'SELECT id, product_id, quantity, unit_price_cents
             FROM order_lines
             WHERE id = ? AND order_id = ?',
            [$lineId, $orderId]
        );

        $data = $row->getData();

        if ($data === []) {
            return null;
        }

        return $data;
    }

    // Rechercher la ligne d'un produit dans une commande (null si absent)
    public static function findByProduct(
        PdoWrapper $db,
        int $orderId,
        int $productId
    ): ?array {
        $row = $db->fetchRow(
            'SELECT id, quantity, unit_price_cents
             FROM order_lines
             WHERE order_id = ? AND product_id = ?',
            [$orderId, $productId]
        );

        $data = $row->getData();

        if ($data === []) {
            return null;
        }

        return $data;
    }

    // Ajouter un produit à la commande. Le prix du produit est COPIÉ dans la ligne.
    // Si le produit est déjà dans la commande, on augmente sa quantité
    // (la ligne garde le prix copié lors du premier ajout).
    public static function add(
        PdoWrapper $db,
        int $orderId,
        int $productId,
        int $quantity,
        int $unitPriceCents
    ): void {
        $db->beginTransaction();

        try {
            $db->runQuery(
                'INSERT INTO order_lines
                     (order_id, product_id, quantity, unit_price_cents)
                 VALUES (?, ?, ?, ?)
                 ON CONFLICT (order_id, product_id)
                 DO UPDATE SET quantity = quantity + excluded.quantity',
                [$orderId, $productId, $quantity, $unitPriceCents]
            );

            Order::recalculateTotal($db, $orderId);

            $db->commit();
        } catch (Throwable $exception) {
            $db->rollBack();
            throw $exception;
        }
    }

    // Modifier la quantité d'une ligne, puis recalculer le total
    public static function updateQuantity(
        PdoWrapper $db,
        int $orderId,
        int $lineId,
        int $quantity
    ): bool {
        $db->beginTransaction();

        try {
            $result = $db->runQuery(
                'UPDATE order_lines
                 SET quantity = ?
                 WHERE id = ? AND order_id = ?',
                [$quantity, $lineId, $orderId]
            );

            Order::recalculateTotal($db, $orderId);

            $db->commit();
        } catch (Throwable $exception) {
            $db->rollBack();
            throw $exception;
        }

        return $result->rowCount() > 0;
    }

    // Retirer une ligne, puis recalculer le total
    public static function remove(
        PdoWrapper $db,
        int $orderId,
        int $lineId
    ): bool {
        $db->beginTransaction();

        try {
            $result = $db->runQuery(
                'DELETE FROM order_lines
                WHERE id = ? AND order_id = ?',
                [$lineId, $orderId]
            );

            Order::recalculateTotal($db, $orderId);

            $db->commit();
        } catch (Throwable $exception) {
            $db->rollBack();
            throw $exception;
        }

        return $result->rowCount() > 0;
    }
}