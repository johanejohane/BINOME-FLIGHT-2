<?php

namespace app\models;

use flight\database\PdoWrapper;

final class Product{
    public function findPage(PdoWrapper $db,int $limit,int $offset): array
    {
        $rows = $db->fetchAll(
            'SELECT SELECT p.id, p.name, p.price_cents, p.stock,c.name AS category_name
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             ORDER BY p.id ASC
             LIMIT ? OFFSET ?',
             [$limit,$offset]
        );
        $products = [];
        foreach ($rows as $row) {
            $products[] = $row->getData();
        }
        return $products;
    }

    public function countAll(PdoWrapper $db): int
    {
        $result = $db->fetchField('SELECT COUNT(*) products');
        return $result;
    }
}   