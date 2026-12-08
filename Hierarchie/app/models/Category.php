<?php
declare(strict_types=1);
namespace app\models;
use flight\database\PdoWrapper;
final class Category
{
    // Récupérer toutes les catégories
    public static function findAll(PdoWrapper $db): array
    {
        $rows = $db->fetchAll(
            'SELECT id, name FROM categories ORDER BY name ASC'
        );
        $categories = [];
        foreach ($rows as $row) {
            $categories[] = $row->getData();
        }
        return $categories;
    }
    // Vérifier si une catégorie existe
    public static function exists(PdoWrapper $db, int $id): bool
    {
        $result = $db->fetchField(
            'SELECT COUNT(*) FROM categories WHERE id = ?',
            [$id]
        );
        if ($result > 0) {
            return true;
        }
        return false;
    }
}
