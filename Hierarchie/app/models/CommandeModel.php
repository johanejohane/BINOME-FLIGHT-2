<?php

namespace app\models;

use Flight;
use PDO;

class CommandeModel
{
    public static function lister(): array
    {
        $pdo = Flight::db();
        return $pdo->query('SELECT * FROM commandes ORDER BY id')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function trouver(int $id): ?array
    {
        // TODO : requête préparée, retourne null si absent
        $pdo = Flight::db();
        $stmt = $pdo->prepare('SELECT * FROM commandes WHERE id =:id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function creer(array $data): int
    {
        // TODO : INSERT, retourne l'id créé
        $pdo = Flight::db();
        $stmt = $pdo->prepare('INSERT INTO commandes (client,montant,statut,date_cmd) VALUES (:client, :montant, :statut, :date_cmd)');
        $stmt->execute([
            ':client' => $data['client'],
            ':montant' => $data['montant'],
            ':statut' => $data['statut'] ?? 'en_attente',
            ':date_cmd' => $data['date_cmd'],
        ]);
        return (int) Flight::db()->lastInsertId();
    }

    public static function modifier(int $id, array $data): bool
    {
        // TODO : UPDATE, retourne false si aucune ligne modifiée
        $pdo = Flight::db();
        $stmt = $pdo->prepare('UPDATE commandes SET client = :client,montant = :montant,statut = :statut,date_cmd = :date_cmd WHERE id = :id');
        $stmt->execute([
            ':client' => $data['client'],
            ':montant' => $data['montant'],
            ':statut' => $data['statut'] ?? 'en_attente',
            ':date_cmd' => $data['date_cmd'],
            ':id' => $id,
        ]);
        return $stmt->rowCount() > 0;
    }

    public static function supprimer(int $id): bool
    {
        // TODO : DELETE
        $pdo = Flight::db();
        $stmt = $pdo->prepare('DELETE  FROM commandes  WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return  $stmt->rowCount() > 0;
    }
}
