<?php

declare(strict_types=1);

namespace app\middlewares;

use flight\database\PdoWrapper;
use flight\Engine;

final class RequireRole
{
    private Engine $app;

    private array $roles;

    public function __construct(
        Engine $app,
        array $roles
    ) {
        $this->app = $app;
        $this->roles = $roles;
    }

    public function before(array $params): void
    {
        $userId = $_SESSION['user']['id'] ?? null;

        $db = $this->app->get('db');

        if (
            !is_int($userId)
            || !$db instanceof PdoWrapper
        ) {
            $this->app->halt(
                403,
                'Accès interdit.'
            );

            return;
        }

        $user = $db->fetchRow(
            'SELECT role FROM users WHERE id = ?',
            [$userId]
        );

        $data = $user->getData();

        $role = $data['role'] ?? null;

        if (
            !is_string($role)
            || !in_array($role, $this->roles, true)
        ) {
            $this->app->halt(
                403,
                'Vous ne possédez pas les autorisations nécessaires.'
            );

            return;
        }

        // Actualisation du rôle dans la session.
        $_SESSION['user']['role'] = $role;
    }

    public function after(array &$params): ?bool
    {
        return null;
    }
}