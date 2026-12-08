<?php

declare(strict_types=1);

namespace App\middleware;

use flight\database\SimplePdo;
use flight\Engine;

final class Role
{
    public function __construct(
        private Engine $app,
        private array $roles
    ) {}

    public function before(): void
    {
        $userId = $_SESSION['user']['id'] ?? null;
        $db = $this->app->get('db');

        if (!is_int($userId) || !$db instanceof SimplePdo) {
            $this->app->halt(403, 'Accès interdit.');
            return;
        }

        $user = $db->fetchRow('SELECT role FROM users WHERE id = ?', [$userId]);
        $role = $user?->getData()['role'] ?? null;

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
