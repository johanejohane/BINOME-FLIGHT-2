<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Order;
use app\models\OrderLine;
use app\models\Product;
use app\models\User;
use app\utils\Csrf;
use app\utils\ErrorPage;
use app\utils\ListContext;
use app\utils\ListQuery;
use flight\database\PdoWrapper;
use Flight;

final class OrderController
{
    private const PER_PAGE = 10;

    private PdoWrapper $db;

    public function __construct(PdoWrapper $db)
    {
        $this->db = $db;
    }

    /* ------------------------------------------------------------------
     | Liste, création et détail
     | Règle : un utilisateur ne voit et ne modifie que SES commandes ;
     | un manager ou un admin voit et gère toutes les commandes.
     ------------------------------------------------------------------ */

    public function index(): void
    {
        $user = $this->currentUser();

        if ($user === null) {
            return;
        }

        // Mémorise filtres, tri et page pour les liens « retour à la liste »
        ListContext::remember('orders', '/orders');

        $isStaff = $this->isStaff($user);

        // null = toutes les commandes, sinon seulement celles du client connecté.
        // Ce périmètre vient de la session, jamais de l'adresse.
        $scope = $isStaff ? null : (int) $user['id'];

        $query = Flight::request()->query;

        // Paramètres de l'adresse : chacun est contrôlé avant d'être utilisé
        $q = ListQuery::text($query->q);
        $status = ListQuery::oneOf($query->status, array_keys(Order::STATUS_LABELS));
        $dateFrom = ListQuery::date($query->date_from);
        $dateTo = ListQuery::date($query->date_to);

        // Période incohérente : message d'erreur et dates ignorées pour la recherche
        $dateError = null;
        $effectiveFrom = $dateFrom;
        $effectiveTo = $dateTo;

        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            $dateError = 'La date de début doit être antérieure ou égale à la date de fin.';
            $effectiveFrom = null;
            $effectiveTo = null;
        }

        $filters = [
            'q' => $q,
            'status' => $status,
            'date_from' => $effectiveFrom,
            'date_to' => $effectiveTo,
        ];

        [$sort, $dir] = ListQuery::sort(
            $query->sort,
            $query->dir,
            array_keys(Order::SORTABLE),
            'id',
            'desc'
        );

        $total = Order::countAll($this->db, $scope, $filters);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = ListQuery::page($query->page, $totalPages);

        Flight::render('orders', [
            'orders' => Order::findPage(
                $this->db,
                self::PER_PAGE,
                ($page - 1) * self::PER_PAGE,
                $scope,
                $filters,
                $sort,
                $dir
            ),
            // Montant cumulé de TOUTES les commandes filtrées (pas seulement de la page)
            'sum' => Order::sumTotal($this->db, $scope, $filters),
            'isStaff' => $isStaff,
            'statuses' => Order::STATUS_LABELS,
            'message' => $this->pullFlash('flash_message'),
            'error' => $this->pullFlash('flash_error'),
            // Paramètres à conserver dans les liens (tri, pagination)
            'query' => [
                'q' => $q,
                'status' => $status,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'sort' => $sort,
                'dir' => $dir,
            ],
            'defaults' => ['sort' => 'id', 'dir' => 'desc', 'page' => 1],
            'hasFilters' => $q !== ''
                || $status !== ''
                || $effectiveFrom !== null
                || $effectiveTo !== null,
            'dateError' => $dateError,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'first' => $total === 0 ? 0 : (($page - 1) * self::PER_PAGE) + 1,
            'last' => min($page * self::PER_PAGE, $total),
        ]);
    }

    public function showCreate(): void
    {
        $user = $this->currentUser();

        if ($user === null) {
            return;
        }

        $this->renderCreateForm(
            $user,
            ['customer_id' => (string) $user['id']],
            []
        );
    }

    public function create(): void
    {
        if (!Csrf::verify(Flight::request()->data->csrf_token)) {
            ErrorPage::halt(403, 'Requête invalide.');
            return;
        }

        $user = $this->currentUser();

        if ($user === null) {
            return;
        }

        if (!$this->isStaff($user)) {
            // Un simple utilisateur commande toujours pour lui-même :
            // un éventuel champ « customer_id » envoyé est ignoré.
            $customerId = (int) $user['id'];
        } else {
            $form = ['customer_id' => $this->postString('customer_id')];

            $requested = filter_var($form['customer_id'], FILTER_VALIDATE_INT);

            if (
                !is_int($requested)
                || $requested <= 0
                || User::findById($this->db, $requested) === null
            ) {
                $this->renderCreateForm(
                    $user,
                    $form,
                    ['customer_id' => 'Veuillez choisir un client valide.']
                );
                return;
            }

            $customerId = $requested;
        }

        $orderId = Order::create($this->db, $customerId);

        $_SESSION['flash_message'] =
            'Commande créée. Ajoutez maintenant des produits.';
        Flight::redirect('/orders/' . $orderId);
    }

    public function show(string $id): void
    {
        $context = $this->authorize($id);

        if ($context === null) {
            return;
        }

        [$order, $isStaff] = $context;

        $this->renderDetail(
            $order,
            $isStaff,
            ['product_id' => '', 'quantity' => '1'],
            []
        );
    }

    /* ------------------------------------------------------------------
     | Lignes de commande (uniquement tant que la commande est « draft »)
     ------------------------------------------------------------------ */

    public function addLine(string $id): void
    {
        if (!Csrf::verify(Flight::request()->data->csrf_token)) {
            ErrorPage::halt(403, 'Requête invalide.');
            return;
        }

        $context = $this->authorize($id);

        if ($context === null) {
            return;
        }

        [$order, $isStaff] = $context;
        $orderId = (int) $order['id'];

        if (!$this->requireDraft($order)) {
            return;
        }

        $form = [
            'product_id' => $this->postString('product_id'),
            'quantity' => $this->postString('quantity'),
        ];

        $errors = [];
        $product = null;
        $quantity = $this->parseQuantity($form['quantity']);

        // Produit : doit exister en base
        $productId = filter_var($form['product_id'], FILTER_VALIDATE_INT);

        if (is_int($productId) && $productId > 0) {
            $product = Product::findById($this->db, $productId);
        }

        if ($product === null) {
            $errors['product_id'] = 'Veuillez choisir un produit valide.';
        }

        // Quantité : entier de 1 à 999
        if ($quantity === null) {
            $errors['quantity'] = 'La quantité doit être un nombre entier entre 1 et '
                . OrderLine::MAX_QUANTITY . '.';
        }

        // Si le produit est déjà dans la commande, la quantité s'additionne :
        // le total ne doit pas dépasser le maximum.
        if ($errors === []) {
            $existing = OrderLine::findByProduct(
                $this->db,
                $orderId,
                (int) $product['id']
            );

            $alreadyOrdered = $existing === null
                ? 0
                : (int) $existing['quantity'];

            if ($alreadyOrdered + $quantity > OrderLine::MAX_QUANTITY) {
                $errors['quantity'] = 'Ce produit est déjà commandé en '
                    . $alreadyOrdered . ' exemplaire(s) : le total ne peut pas dépasser '
                    . OrderLine::MAX_QUANTITY . '.';
            }
        }

        if ($errors !== []) {
            $this->renderDetail($order, $isStaff, $form, $errors);
            return;
        }

        // Le prix du produit est copié dans la ligne (unit_price_cents).
        OrderLine::add(
            $this->db,
            $orderId,
            (int) $product['id'],
            $quantity,
            (int) $product['price_cents']
        );

        $_SESSION['flash_message'] = 'Produit ajouté à la commande.';
        Flight::redirect('/orders/' . $orderId);
    }

    public function updateLine(string $id, string $lineId): void
    {
        if (!Csrf::verify(Flight::request()->data->csrf_token)) {
            ErrorPage::halt(403, 'Requête invalide.');
            return;
        }

        $context = $this->authorize($id);

        if ($context === null) {
            return;
        }

        [$order] = $context;
        $orderId = (int) $order['id'];

        if (!$this->requireDraft($order)) {
            return;
        }

        if (OrderLine::findInOrder($this->db, (int) $lineId, $orderId) === null) {
            ErrorPage::halt(404, 'Ligne de commande introuvable.');
            return;
        }

        $quantity = $this->parseQuantity($this->postString('quantity'));

        if ($quantity === null) {
            $_SESSION['flash_error'] = 'Quantité invalide : saisissez un nombre entier entre 1 et '
                . OrderLine::MAX_QUANTITY . '. Pour retirer le produit, utilisez « Retirer ».';

            Flight::redirect('/orders/' . $orderId);
            return;
        }

        OrderLine::updateQuantity(
            $this->db,
            $orderId,
            (int) $lineId,
            $quantity
        );

        $_SESSION['flash_message'] = 'Quantité mise à jour.';
        Flight::redirect('/orders/' . $orderId);
    }

    public function removeLine(string $id, string $lineId): void
    {
        if (!Csrf::verify(Flight::request()->data->csrf_token)) {
            ErrorPage::halt(403, 'Requête invalide.');
            return;
        }

        $context = $this->authorize($id);

        if ($context === null) {
            return;
        }

        [$order] = $context;
        $orderId = (int) $order['id'];

        if (!$this->requireDraft($order)) {
            return;
        }

        if (!OrderLine::remove($this->db, $orderId, (int) $lineId)) {
            ErrorPage::halt(404, 'Ligne de commande introuvable.');
            return;
        }

        $_SESSION['flash_message'] = 'Produit retiré de la commande.';
        Flight::redirect('/orders/' . $orderId);
    }

    /* ------------------------------------------------------------------
     | Changements de statut
     | validate : propriétaire, manager ou admin
     | deliver et cancel : manager ou admin (middleware RequireRole + contrôle ici)
     ------------------------------------------------------------------ */

    public function validateOrder(string $id): void
    {
        $this->transition($id, 'validated', 'Commande validée.');
    }

    public function deliver(string $id): void
    {
        $this->transition($id, 'delivered', 'Commande marquée comme livrée.');
    }

    public function cancel(string $id): void
    {
        $this->transition($id, 'cancelled', 'Commande annulée.');
    }

    /* ------------------------------------------------------------------
     | Outils privés
     ------------------------------------------------------------------ */

    private function transition(
        string $id,
        string $to,
        string $successMessage
    ): void {
        if (!Csrf::verify(Flight::request()->data->csrf_token)) {
            ErrorPage::halt(403, 'Requête invalide.');
            return;
        }

        $context = $this->authorize($id);

        if ($context === null) {
            return;
        }

        [$order, $isStaff] = $context;
        $orderId = (int) $order['id'];
        $from = (string) $order['status'];

        // Seul un manager ou un admin livre ou annule une commande.
        if ($to !== 'validated' && !$isStaff) {
            ErrorPage::halt(403, 'Seul un gestionnaire peut effectuer cette action.');
            return;
        }

        if (!Order::canTransition($from, $to)) {
            $_SESSION['flash_error'] = 'Changement de statut impossible : la commande est '
                . Order::label($from) . '.';

            Flight::redirect('/orders/' . $orderId);
            return;
        }

        if (
            $to === 'validated'
            && OrderLine::countByOrder($this->db, $orderId) === 0
        ) {
            $_SESSION['flash_error'] =
                'Impossible de valider une commande vide : ajoutez au moins un produit.';

            Flight::redirect('/orders/' . $orderId);
            return;
        }

        if (!Order::changeStatus($this->db, $orderId, $from, $to)) {
            $_SESSION['flash_error'] =
                'La commande a été modifiée entre-temps. Vérifiez son statut et réessayez.';

            Flight::redirect('/orders/' . $orderId);
            return;
        }

        $_SESSION['flash_message'] = $successMessage;
        Flight::redirect('/orders/' . $orderId);
    }

    /**
     * Utilisateur connecté, lu en base à chaque requête (et non dans la session)
     * pour que son rôle soit toujours à jour.
     *
     * @return array{id: int|string, username: string, email: string, role: string}|null
     */
    private function currentUser(): ?array
    {
        $user = User::findById(
            $this->db,
            (int) ($_SESSION['user']['id'] ?? 0)
        );

        if ($user === null) {
            ErrorPage::halt(403, 'Accès interdit.');
            return null;
        }

        return $user;
    }

    private function isStaff(array $user): bool
    {
        return in_array($user['role'], ['manager', 'admin'], true);
    }

    /**
     * Charge la commande et vérifie le droit d'y accéder :
     * 404 si elle n'existe pas, 403 si elle appartient à un autre client
     * (sauf pour un manager ou un admin).
     *
     * @return array{0: array<string,mixed>, 1: bool}|null [commande, estGestionnaire]
     */
    private function authorize(string $id): ?array
    {
        $user = $this->currentUser();

        if ($user === null) {
            return null;
        }

        $order = Order::findById($this->db, (int) $id);

        if ($order === null) {
            ErrorPage::halt(404, 'Commande introuvable.');
            return null;
        }

        $isStaff = $this->isStaff($user);

        if (!$isStaff && (int) $order['user_id'] !== (int) $user['id']) {
            ErrorPage::halt(403, 'Cette commande ne vous appartient pas.');
            return null;
        }

        return [$order, $isStaff];
    }

    // Les lignes ne se modifient que tant que la commande est un brouillon.
    private function requireDraft(array $order): bool
    {
        if ($order['status'] === 'draft') {
            return true;
        }

        $_SESSION['flash_error'] = 'Cette commande n’est plus modifiable (statut : '
            . Order::label((string) $order['status']) . ').';

        Flight::redirect('/orders/' . (int) $order['id']);

        return false;
    }

    // Quantité : entier de 1 à 999, sinon null
    private function parseQuantity(string $raw): ?int
    {
        if (preg_match('/\A\d{1,3}\z/', $raw) !== 1) {
            return null;
        }

        $quantity = (int) $raw;

        if ($quantity < 1 || $quantity > OrderLine::MAX_QUANTITY) {
            return null;
        }

        return $quantity;
    }

    private function postString(string $key): string
    {
        $value = Flight::request()->data->$key;

        return is_string($value) ? trim($value) : '';
    }

    private function pullFlash(string $key): ?string
    {
        $value = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);

        return is_string($value) ? $value : null;
    }

    /**
     * @param array<string,string> $form
     * @param array<string,string> $errors
     */
    private function renderCreateForm(
        array $user,
        array $form,
        array $errors
    ): void {
        $isStaff = $this->isStaff($user);

        Flight::render('order-form', [
            'isStaff' => $isStaff,
            'currentUsername' => (string) $user['username'],
            'customers' => $isStaff
                ? User::findAllForSelect($this->db)
                : [],
            'form' => $form,
            'errors' => $errors,
            'csrfToken' => Csrf::token(),
        ]);
    }

    /**
     * @param array<string,mixed> $order
     * @param array<string,string> $form
     * @param array<string,string> $errors
     */
    private function renderDetail(
        array $order,
        bool $isStaff,
        array $form,
        array $errors
    ): void {
        Flight::render('order-detail', [
            'order' => $order,
            'lines' => OrderLine::findByOrder(
                $this->db,
                (int) $order['id']
            ),
            'products' => Product::findAllForSelect($this->db),
            'isStaff' => $isStaff,
            'canEdit' => $order['status'] === 'draft',
            'form' => $form,
            'errors' => $errors,
            'message' => $this->pullFlash('flash_message'),
            'error' => $this->pullFlash('flash_error'),
            'csrfToken' => Csrf::token(),
        ]);
    }
}