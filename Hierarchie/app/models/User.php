<?php
declare(strict_types=1);
namespace app\models;
use flight\database\PdoWrapper;
final class User
{
    private string $username;
    private string $hashPassword;
    private string $email;
    private string $role;
    public function __construct(
        string $username,
        string $hashPassword,
        string $email,
        string $role = 'user'
    ) {
        $this->username = $username;
        $this->hashPassword = $hashPassword;
        $this->email = $email;
        $this->role = $role;
    }
    public function create(PdoWrapper $db): int
    {
        $db->runQuery(
            'INSERT INTO users (
                username,
                hash_password,
                email,
                role,
                jwt_token
            )
            VALUES (?, ?, ?, ?, ?)',
            [
                $this->username,
                $this->hashPassword,
                $this->email,
                $this->role,
                ''
            ]
        );
        return (int) $db->lastInsertId();
    }
    public static function findById(
        PdoWrapper $db,
        int $id
    ): ?array {
        $user = $db->fetchRow(
            'SELECT id, username, email, role
             FROM users
             WHERE id = ?',
            [$id]
        );
        $data = $user->getData();
        return $data === [] ? null : $data;
    }
    public static function findCredentialsByUsername(
        PdoWrapper $db,
        string $username
    ): ?array {
        $user = $db->fetchRow(
            'SELECT id, username, hash_password, email, role, jwt_token
             FROM users
             WHERE username = ?',
            [$username]
        );
        $data = $user->getData();
        return $data === [] ? null : $data;
    }
    public static function findPage(
        PdoWrapper $db,
        int $limit,
        int $offset
    ): array {
        $results = $db->fetchAll(
            'SELECT id, username, email, role
             FROM users
             ORDER BY id ASC
             LIMIT ? OFFSET ?',
            [$limit, $offset]
        );
        return array_map(
            static function ($user): array {
                return $user->getData();
            },
            $results
        );
    }
    public static function countAll(
        PdoWrapper $db
    ): int {
        return (int) $db->fetchField(
            'SELECT COUNT(*) FROM users'
        );
    }
    // Tous les comptes (id, nom, email) pour une liste déroulante de clients
    public static function findAllForSelect(PdoWrapper $db): array
    {
        $rows = $db->fetchAll(
            'SELECT id, username, email
             FROM users
             ORDER BY username ASC'
        );
        return array_map(
            static function ($user): array {
                return $user->getData();
            },
            $rows
        );
    }
    public static function promote(
        PdoWrapper $db,
        int $id,
        string $targetRole
    ): bool {
        if ($targetRole === 'manager') {
            $currentRole = 'user';
        } elseif ($targetRole === 'admin') {
            $currentRole = 'manager';
        } else {
            return false;
        }
        $statement = $db->runQuery(
            'UPDATE users
             SET role = ?
             WHERE id = ?
             AND role = ?',
            [
                $targetRole,
                $id,
                $currentRole
            ]
        );
        return $statement->rowCount() > 0;
    }
}