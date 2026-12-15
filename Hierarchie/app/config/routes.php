<?php

declare(strict_types=1);
use app\api\Reponse;
use app\controllers\AuditController;
use app\controllers\AuthController;
use app\controllers\DashboardController;
use app\controllers\OrderController;
use app\controllers\ProductController;
use app\controllers\TrashController;
use app\middlewares\AuthUser;
use app\middlewares\Role;
use app\middlewares\SecurityHeadersMiddleware;
use app\utils\ErrorPage;
use flight\Engine;
use flight\net\Router;

/** @var Router $router */
/** @var Engine $app */

/*
|--------------------------------------------------------------------------
| Page affichée quand une adresse n'existe pas
|--------------------------------------------------------------------------
*/

/*$app->map('notFound', static function (): void {
    ErrorPage::halt(404, 'La page demandée n’existe pas.');
});*/
$app->map('notFound', static function () use ($app): void {
    if (str_starts_with($app->request()->url, '/api')) {
        Reponse::erreur('Route introuvable', 404);
        return;
    }

    ErrorPage::halt(404, 'La page demandée n’existe pas.');
});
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

$orderController = new OrderController(
    $app->db()
);

$dashboardController = new DashboardController(
    $app->db()
);

$trashController = new TrashController(
    $app->db()
);

$auditController = new AuditController(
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
        $productController,
        $orderController,
        $dashboardController,
        $trashController,
        $auditController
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

        /*
        |--------------------------------------------------------------------------
        | Corbeille : voir et restaurer (managers et administrateurs)
        | La restauration d'un utilisateur est vérifiée « administrateur » dans TrashController.
        |--------------------------------------------------------------------------
        */

        $router->get(
            '/trash',
            [$trashController, 'index']
        )->addMiddleware([
            AuthUser::class,
            new Role(
                $app,
                ['manager', 'admin']
            )
        ]);

        $router->post(
            '/trash/restore',
            [$trashController, 'restore']
        )->addMiddleware([
            AuthUser::class,
            new Role(
                $app,
                ['manager', 'admin']
            )
        ]);

        /*
        |--------------------------------------------------------------------------
        | Corbeille : suppression définitive et journal (administrateurs seulement)
        |--------------------------------------------------------------------------
        */

        $router->post(
            '/trash/purge',
            [$trashController, 'purge']
        )->addMiddleware([
            AuthUser::class,
            new Role(
                $app,
                ['admin']
            )
        ]);

        $router->get(
            '/audit',
            [$auditController, 'index']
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

        $router->post(
            '/products/@id:[0-9]+/delete',
            [$productController, 'delete']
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

        /*
        |--------------------------------------------------------------------------
        | Tableau de bord : tout utilisateur connecté
        | (un utilisateur simple ne voit que les chiffres de ses commandes)
        |--------------------------------------------------------------------------
        */

        $router->get(
            '/dashboard',
            [$dashboardController, 'index']
        )->addMiddleware(AuthUser::class);

        /*
        |--------------------------------------------------------------------------
        | Commandes : tout utilisateur connecté
        | (les droits sur chaque commande sont vérifiés dans OrderController :
        | un utilisateur n'accède qu'à ses propres commandes)
        | /orders/new est déclarée avant /orders/@id
        |--------------------------------------------------------------------------
        */

        $router->get(
            '/orders',
            [$orderController, 'index']
        )->addMiddleware(AuthUser::class);

        $router->get(
            '/orders/new',
            [$orderController, 'showCreate']
        )->addMiddleware(AuthUser::class);

        $router->post(
            '/orders',
            [$orderController, 'create']
        )->addMiddleware(AuthUser::class);

        $router->get(
            '/orders/@id:[0-9]+',
            [$orderController, 'show']
        )->addMiddleware(AuthUser::class);

        /*
        |--------------------------------------------------------------------------
        | Lignes de commande (brouillon uniquement, vérifié dans le contrôleur)
        |--------------------------------------------------------------------------
        */

        $router->post(
            '/orders/@id:[0-9]+/lines',
            [$orderController, 'addLine']
        )->addMiddleware(AuthUser::class);

        $router->post(
            '/orders/@id:[0-9]+/lines/@lineId:[0-9]+',
            [$orderController, 'updateLine']
        )->addMiddleware(AuthUser::class);

        $router->post(
            '/orders/@id:[0-9]+/lines/@lineId:[0-9]+/delete',
            [$orderController, 'removeLine']
        )->addMiddleware(AuthUser::class);

        /*
        |--------------------------------------------------------------------------
        | Statuts : validation par le propriétaire (ou un gestionnaire)
        |--------------------------------------------------------------------------
        */

        $router->post(
            '/orders/@id:[0-9]+/validate',
            [$orderController, 'validateOrder']
        )->addMiddleware(AuthUser::class);

        /*
        |--------------------------------------------------------------------------
        | Statuts : livraison et annulation réservées aux managers et administrateurs
        |--------------------------------------------------------------------------
        */

        $router->post(
            '/orders/@id:[0-9]+/deliver',
            [$orderController, 'deliver']
        )->addMiddleware([
            AuthUser::class,
            new Role(
                $app,
                ['manager', 'admin']
            )
        ]);

        $router->post(
            '/orders/@id:[0-9]+/cancel',
            [$orderController, 'cancel']
        )->addMiddleware([
            AuthUser::class,
            new Role(
                $app,
                ['manager', 'admin']
            )
        ]);

    },
    [
        SecurityHeadersMiddleware::class
    ]
);