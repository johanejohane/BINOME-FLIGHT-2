<?php

declare(strict_types=1);

namespace app\middlewares;

use flight\database\SimplePdo;
use flight\Engine;

final class AuthUser
{
    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function before(): void
    {
        $token = $_SESSION['token'] ?? null;
        $user = $_SESSION['user'] ?? null;

        if (
            !is_string($token)
            || preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1
            || !is_array($user)
            || !isset($user['id'], $user['username'])
            || filter_var($user['id'], FILTER_VALIDATE_INT) === false
        ) {
            $this->app->response()->header('Location', '/login');
            $this->app->halt(303);
        }

        $db = $this->app->db();
        if (!$db instanceof SimplePdo) {
            $this->app->halt(500, 'Service de base de données indisponible.');
            return;
        }

        $userRecord = $db->fetchRow(
            'SELECT deleted_at FROM users WHERE id = ?',
            [(int) $user['id']]
        );
        $userData = $userRecord->getData();
        if ($userData === [] || $userData['deleted_at'] !== null) {
            $_SESSION = [];
            session_regenerate_id(true);
            $this->app->response()->header('Location', '/login');
            $this->app->halt(303);
        }
    }

    public function after(array &$params): ?bool
    {
        return null;
    }

    private Engine $app;
}
