<?php

namespace app\api;

use flight\Engine;

final class DeprecationMiddleware
{
    private const SUNSET = 'Wed, 30 Jun 2027 23:59:59 GMT';
    private const SUCCESSEUR = '/api/v2/commandes';

    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function before(array $params = []): void
    {
        $response = $this->app->response();
        $response->header('Deprecation', 'true');
        $response->header('Sunset', self::SUNSET);
        $response->header(
            'Link',
            '<' . self::SUCCESSEUR . '>; rel="successor-version"'
        );
    }
}
