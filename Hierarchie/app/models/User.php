<?php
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
             WHERE username = ? AND deleted_at IS NULL',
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
             WHERE id = ? AND deleted_at IS NULL',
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
             WHERE id = ? AND deleted_at IS NULL',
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
             WHERE id = ? AND hash_password = ? AND deleted_at IS NULL',
            [$newHash, $id, $currentHash]
        );

        return $statement->rowCount() > 0;
    }

    public static function findPage(
        PdoWrapper $db,
        int $limit,
        int $offset,
        bool $includeDeleted = false
    ): array {
        $deletedFilter = $includeDeleted ? '' : 'WHERE deleted_at IS NULL';

        $results = $db->fetchAll(
            "SELECT id, username, email, role, deleted_at
             FROM users
             $deletedFilter
             ORDER BY id ASC
             LIMIT ? OFFSET ?",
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
        PdoWrapper $db,
        bool $includeDeleted = false
    ): int {
        return (int) $db->fetchField(
            'SELECT COUNT(*) FROM users'
            . ($includeDeleted ? '' : ' WHERE deleted_at IS NULL')
        );
    }

    // Utilisateurs de la corbeille. has_orders = 1 si l'utilisateur a des commandes.
    public static function findDeleted(PdoWrapper $db): array
    {
        $rows = $db->fetchAll(
            'SELECT u.id, u.username, u.email, u.role, u.deleted_at,
                    EXISTS (
                        SELECT 1 FROM orders o WHERE o.user_id = u.id
                    ) AS has_orders
             FROM users u
             WHERE u.deleted_at IS NOT NULL
             ORDER BY u.deleted_at DESC, u.id DESC'
        );

        return array_map(
            static function ($user): array {
                return $user->getData();
            },
            $rows
        );
    }

    // Récupérer tous les utilisateurs pour une liste déroulante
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

    // Suppression logique d'un utilisateur
    public static function softDelete(
        PdoWrapper $db,
        int $id
    ): bool {
        $statement = $db->runQuery(
            "UPDATE users
             SET deleted_at = datetime('now')
             WHERE id = ?
             AND role = 'user'
             AND deleted_at IS NULL",
            [$id]
        );

        return $statement->rowCount() > 0;
    }

    // Restaurer un utilisateur supprimé
    public static function restore(
        PdoWrapper $db,
        int $id
    ): bool {
        $statement = $db->runQuery(
            'UPDATE users
             SET deleted_at = NULL
             WHERE id = ? AND deleted_at IS NOT NULL',
            [$id]
        );

        return $statement->rowCount() > 0;
    }

    // Vrai si l'utilisateur a au moins une commande (les commandes bloquent sa suppression définitive)
    public static function hasOrders(
        PdoWrapper $db,
        int $id
    ): bool {
        $statement = $db->runQuery(
            'SELECT COUNT(*) FROM orders WHERE user_id = ?',
            [$id]
        );

        return (int) $statement->fetchColumn() > 0;
    }

    // Supprimer définitivement un utilisateur
    public static function deletePermanently(
        PdoWrapper $db,
        int $id
    ): bool {
        $statement = $db->runQuery(
            'DELETE FROM users
             WHERE id = ? AND deleted_at IS NOT NULL',
            [$id]
        );

        return $statement->rowCount() > 0;
    }

    // Promouvoir un utilisateur vers un rôle supérieur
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
             AND role = ?
             AND deleted_at IS NULL',
            [
                $targetRole,
                $id,
                $currentRole
            ]
        );

        return $statement->rowCount() > 0;
    }
}