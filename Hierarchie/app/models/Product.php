<?php
namespace app\models;
use flight\database\PdoWrapper;

final class Product
{
    // Afficher les produits avec pagination
    public static function findPage(PdoWrapper $db, int $limit, int $offset): array
    {
        $rows = $db->fetchAll(
            'SELECT p.id, p.name, p.price_cents, p.stock,
                    c.name AS category_name
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             ORDER BY p.id ASC
             LIMIT ? OFFSET ?',
            [$limit, $offset]
        );

        $products = [];

        foreach ($rows as $row) {
            $products[] = $row->getData();
        }

        return $products;
    }

    // Compter les produits
    public static function countAll(PdoWrapper $db): int
    {
        $result = $db->fetchField('SELECT COUNT(*) FROM products');

        return (int) $result;
    }

    // Tous les produits (id, nom, prix) pour une liste déroulante
    public static function findAllForSelect(PdoWrapper $db): array
    {
        $rows = $db->fetchAll(
            'SELECT id, name, price_cents
             FROM products
             ORDER BY name ASC'
        );

        $products = [];

        foreach ($rows as $row) {
            $products[] = $row->getData();
        }

        return $products;
    }

    // Rechercher un produit par son ID
    public static function findById(PdoWrapper $db, int $id): ?array
    {
        $row = $db->fetchRow(
            'SELECT p.id, p.name, p.description, p.price_cents,
                    p.stock, p.category_id, p.created_at,
                    c.name AS category_name
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.id = ?',
            [$id]
        );

        $data = $row->getData();

        if ($data === []) {
            return null;
        }

        return $data;
    }

    // Ajouter un produit
    public static function create(PdoWrapper $db, array $data): int
    {
        $db->runQuery(
            'INSERT INTO products (name, description, price_cents, stock, category_id)
             VALUES (?, ?, ?, ?, ?)',
            [
                $data['name'],
                $data['description'],
                $data['price_cents'],
                $data['stock'],
                $data['category_id']
            ]
        );

        return (int) $db->lastInsertId();
    }

    // Modifier un produit
    public static function update(PdoWrapper $db, int $id, array $data): bool
    {
        $result = $db->runQuery(
            'UPDATE products
             SET name = ?, description = ?, price_cents = ?,
                 stock = ?, category_id = ?
             WHERE id = ?',
            [
                $data['name'],
                $data['description'],
                $data['price_cents'],
                $data['stock'],
                $data['category_id'],
                $id
            ]
        );

        if ($result->rowCount() > 0) {
            return true;
        }

        return false;
    }
}