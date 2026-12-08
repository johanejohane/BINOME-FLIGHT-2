<?php

declare(strict_types=1);

namespace app\middlewares;

use flight\database\PdoWrapper;
use flight\Engine;

final class Role
{
    public function __construct(
        private Engine $app,
        private array $roles
    ) {}

    public function before(array $params = []): void
    {
        $userId = $_SESSION['user']['id'] ?? null;
        $db = $this->app->db();

        if (
            (!is_int($userId) && !is_string($userId))
            || filter_var($userId, FILTER_VALIDATE_INT) === false
            || !$db instanceof PdoWrapper
        ) {
            $this->app->halt(403, 'Accès interdit.');
            return;
        }

        $user = $db->fetchRow(
            'SELECT role FROM users WHERE id = ? AND deleted_at IS NULL',
            [(int) $userId]
        );
        $userData = $user?->getData() ?? [];
        $role = $userData['role'] ?? null;

        if (!is_string($role) || !in_array($role, $this->roles, true)) {
            $this->app->halt(403, 'Accès interdit.');
            return;
        }

        $_SESSION['user']['role'] = $role;
    }

    public function after(array &$params): ?bool
    {
        return null;
    }
}
