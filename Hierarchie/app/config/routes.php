<?php

declare(strict_types=1);

use app\controllers\AuthController;
use app\controllers\ProductController;
use app\middlewares\AuthUser;
use app\middlewares\Role;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** @var Router $router */
/** @var Engine $app */

/*
|--------------------------------------------------------------------------
| Contrôleur
|--------------------------------------------------------------------------
*/

$authController = new AuthController(
    $app->db()
);

$productController = new ProductController(
    $app->db()
);

/*
|--------------------------------------------------------------------------
| Routes publiques
|--------------------------------------------------------------------------
*/

$router->group(
    '',
    function (Router $router) use (
        $app,
        $authController,
        $productController
    ): void {

        /*
        |--------------------------------------------------------------------------
        | Connexion
        |--------------------------------------------------------------------------
        */

        $router->get(
            '/',
            [$authController, 'showLogin']
        );

        $router->get(
            '/login',
            [$authController, 'showLogin']
        );

        $router->post(
            '/login',
            [$authController, 'login']
        );

        /*
        |--------------------------------------------------------------------------
        | Routes accessibles aux utilisateurs connectés
        |--------------------------------------------------------------------------
        */

        $router->get(
            '/home',
            [$authController, 'home']
        )->addMiddleware(AuthUser::class);

        $router->get(
            '/profile',
            [$authController, 'showProfile']
        )->addMiddleware(AuthUser::class);

        $router->post(
            '/profile',
            [$authController, 'updateProfile']
        )->addMiddleware(AuthUser::class);

        $router->post(
            '/profile/password',
            [$authController, 'changePassword']
        )->addMiddleware(AuthUser::class);

        $router->post(
            '/logout',
            [$authController, 'logout']
        )->addMiddleware(AuthUser::class);

        /*
        |--------------------------------------------------------------------------
        | Routes accessibles aux managers et administrateurs
        |--------------------------------------------------------------------------
        */

        $router->get(
            '/users',
            [$authController, 'users']
        )->addMiddleware([
            AuthUser::class,
            new Role(
                $app,
                ['manager', 'admin']
            )
        ]);

        $router->post(
            '/users/delete',
            [$authController, 'deleteUser']
        )->addMiddleware([
            AuthUser::class,
            new Role(
                $app,
                ['manager', 'admin']
            )
        ]);

        /*
        |--------------------------------------------------------------------------
        | Routes accessibles uniquement aux administrateurs
        |--------------------------------------------------------------------------
        */

        $router->get(
            '/users/new',
            [$authController, 'showCreateUser']
        )->addMiddleware([
            AuthUser::class,
            new Role(
                $app,
                ['admin']
            )
        ]);

        $router->post(
            '/users',
            [$authController, 'createUser']
        )->addMiddleware([
            AuthUser::class,
            new Role(
                $app,
                ['admin']
            )
        ]);

        $router->post(
            '/users/promote',
            [$authController, 'promoteUser']
        )->addMiddleware([
            AuthUser::class,
            new Role(
                $app,
                ['admin']
            )
        ]);

        $router->post(
            '/users/restore',
            [$authController, 'restoreUser']
        )->addMiddleware([
            AuthUser::class,
            new Role(
                $app,
                ['admin']
            )
        ]);

        $router->post(
            '/users/delete-permanently',
            [$authController, 'deletePermanentlyUser']
        )->addMiddleware([
            AuthUser::class,
            new Role(
                $app,
                ['admin']
            )
        ]);

        /*
        |--------------------------------------------------------------------------
        | Produits : lecture pour tout utilisateur connecté
        |--------------------------------------------------------------------------
        */

        $router->get(
            '/products',
            [$productController, 'index']
        )->addMiddleware(AuthUser::class);

        /*
        |--------------------------------------------------------------------------
        | Produits : écriture pour les managers et administrateurs
        | (/products/new est déclarée avant /products/@id)
        |--------------------------------------------------------------------------
        */

        $router->get(
            '/products/new',
            [$productController, 'showCreate']
        )->addMiddleware([
            AuthUser::class,
            new Role(
                $app,
                ['manager', 'admin']
            )
        ]);

        $router->post(
            '/products',
            [$productController, 'create']
        )->addMiddleware([
            AuthUser::class,
            new Role(
                $app,
                ['manager', 'admin']
            )
        ]);

        $router->get(
            '/products/@id:[0-9]+/edit',
            [$productController, 'showEdit']
        )->addMiddleware([
            AuthUser::class,
            new Role(
                $app,
                ['manager', 'admin']
            )
        ]);

        $router->post(
            '/products/@id:[0-9]+',
            [$productController, 'update']
        )->addMiddleware([
            AuthUser::class,
            new Role(
                $app,
                ['manager', 'admin']
            )
        ]);

        /*
        |--------------------------------------------------------------------------
        | Produits : détail (lecture)
        |--------------------------------------------------------------------------
        */

        $router->get(
            '/products/@id:[0-9]+',
            [$productController, 'show']
        )->addMiddleware(AuthUser::class);

    },
    [
        SecurityHeadersMiddleware::class
    ]
);