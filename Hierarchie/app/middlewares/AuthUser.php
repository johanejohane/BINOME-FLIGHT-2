<?php

declare(strict_types=1);

namespace app\middlewares;

use flight\Engine;

final class AuthUser
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function before(array $params): void
    {
        $token = $_SESSION['token'] ?? null;

        $user = $_SESSION['user'] ?? null;

        if (
            !is_string($token)
            || preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1
            || !is_array($user)
            || !isset($user['id'], $user['username'])
        ) {
            $this->app->response()->header(
                'Location',
                '/login'
            );

            $this->app->halt(303);
        }
    }

    public function after(array &$params): ?bool
    {
        return null;
    }
}