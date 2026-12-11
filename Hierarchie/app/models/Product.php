<?php
namespace app\models;

use app\utils\ListQuery;
use flight\database\PdoWrapper;

final class Product
{
    public const SORTABLE = [
        'id' => 'p.id',
        'name' => 'p.name COLLATE NOCASE',
        'category' => 'c.name COLLATE NOCASE',
        'price' => 'p.price_cents',
        'stock' => 'p.stock',
    ];

    public static function findPage(
        PdoWrapper $db,
        int $limit,
        int $offset,
        array $filters = [],
        string $sort = 'id',
        string $dir = 'asc'
    ): array {
        [$where, $params] = self::buildWhere($filters);

        $orderBy = self::SORTABLE[$sort] ?? self::SORTABLE['id'];
        $direction = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';

        $params[] = $limit;
        $params[] = $offset;

        $rows = $db->fetchAll(
            'SELECT p.id, p.name, p.price_cents, p.stock,
                    c.name AS category_name
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id'
            . $where
            . ' ORDER BY ' . $orderBy . ' ' . $direction . ', p.id ASC
             LIMIT ? OFFSET ?',
            $params
        );

        $products = [];

        foreach ($rows as $row) {
            $products[] = $row->getData();
        }

        return $products;
    }

    public static function countAll(PdoWrapper $db, array $filters = []): int
    {
        [$where, $params] = self::buildWhere($filters);

        $result = $db->fetchField(
            'SELECT COUNT(*) FROM products p' . $where,
            $params
        );

        return (int) $result;
    }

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

    private static function buildWhere(array $filters): array
    {
        $conditions = [];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));

        if ($q !== '') {
            $like = ListQuery::likePattern($q);

            $conditions[] = '(p.name LIKE ?' . ListQuery::LIKE_ESCAPE
                . ' OR p.description LIKE ?' . ListQuery::LIKE_ESCAPE . ')';

            $params[] = $like;
            $params[] = $like;
        }

        $categoryId = $filters['category_id'] ?? null;

        if (is_int($categoryId) && $categoryId > 0) {
            $conditions[] = 'p.category_id = ?';
            $params[] = $categoryId;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        return [$where, $params];
    }
}