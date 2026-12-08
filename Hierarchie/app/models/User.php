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
    public static function findPasswordHashById(
        PdoWrapper $db,
        int $id
    ): ?string {
        $user = $db->fetchRow(
            'SELECT hash_password
             FROM users
             WHERE id = ?',
            [$id]
        );
        $data = $user->getData();
        return $data === [] ? null : $data['hash_password'];
    }
    public static function updateProfile(
        PdoWrapper $db,
        int $id,
        string $username,
        string $email
    ): bool {
        $statement = $db->runQuery(
            'UPDATE users
             SET username = ?, email = ?
             WHERE id = ?',
            [$username, $email, $id]
        );
        return $statement->rowCount() > 0;
    }
    public static function updatePassword(
        PdoWrapper $db,
        int $id,
        string $currentHash,
        string $newHash
    ): bool {
        $statement = $db->runQuery(
            'UPDATE users
             SET hash_password = ?
             WHERE id = ? AND hash_password = ?',
            [$newHash, $id, $currentHash]
        );
        return $statement->rowCount() > 0;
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
