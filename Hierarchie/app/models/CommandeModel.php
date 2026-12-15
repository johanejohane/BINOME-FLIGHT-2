<?php

namespace app\models;

use Flight;
use PDO;

class CommandeModel
{
    public static function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        $pdo = Flight::db();
        $sql = 'SELECT * FROM commandes';
        if ($statut !== null) {
            $sql .= ' WHERE statut = :statut';
        }
        $sql .= ' ORDER BY id';
        if ($limite !== null) {
            $sql .= ' LIMIT :limite OFFSET :decalage';
        }

        $stmt = $pdo->prepare($sql);
        if ($statut !== null) {
            $stmt->bindValue(':statut', $statut, PDO::PARAM_STR);
        }
        if ($limite !== null) {
            $stmt->bindValue(':limite', max(0, $limite), PDO::PARAM_INT);
            $stmt->bindValue(':decalage', max(0, $decalage), PDO::PARAM_INT);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function compter(?string $statut = null): int
    {
        $pdo = Flight::db();
        $sql = 'SELECT COUNT(*) FROM commandes';
        if ($statut !== null) {
            $sql .= ' WHERE statut = :statut';
        }

        $stmt = $pdo->prepare($sql);
        if ($statut !== null) {
            $stmt->bindValue(':statut', $statut, PDO::PARAM_STR);
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn();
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

    public const STATUTS = ['en_attente', 'payee', 'livree', 'annulee'];

    public static function valider(array $data): array
    {
        $erreurs = [];
        if (!isset($data['client']) || !is_string($data['client']) || trim($data['client']) === '') {
            $erreurs['client'] = 'obligatoire';
        }
        if (!isset($data['montant']) || !is_int($data['montant']) || $data['montant'] < 0) {
            $erreurs['montant'] = 'entier positif attendu';
        }
        // statut facultatif, mais s'il est fourni il doit être autorisé
        if (isset($data['statut']) && !in_array($data['statut'], self::STATUTS, true)) {
            $erreurs['statut'] = 'valeur autorisée : ' . implode(', ', self::STATUTS);
        }
        $date = $data['date_cmd'] ?? null;
        $d = is_string($date) ? \DateTime::createFromFormat('Y-m-d', $date) : false;
        if (!$d || $d->format('Y-m-d') !== $date) {
            $erreurs['date_cmd'] = 'date attendue au format AAAA-MM-JJ';
        }
        return $erreurs;
    }
}
