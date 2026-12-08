<?php
namespace app\models;

use flight\database\PdoWrapper;

final class Category
{
     /**
     * @return array<int, array{id: int|string, name: string}>
     */
    public function findAll(PdoWrapper $db)
    {
        $rows = $db->fetchAll('SELECT * FROM  categories ORDER BY  name ASC');
        $categories = [];
        foreach($rows as $row)
        {
            $categories[]= $row->getData();
        }
        return $categories;
    }

    public function exist(PdoWrapper $db,int $id): bool
    {
        $result = $db->fetchField(
            'SELECT COUNT(*) categories WHERE id = ?',[$id]
        );
        if ($result > 0) {
            return true;
        }
        return false;
    }
}