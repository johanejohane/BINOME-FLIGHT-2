<?php
namespace app\controllers;

use app\models\AuditLog;
use app\models\Category;
use app\models\Product;
use app\utils\Csrf;
use app\utils\ErrorPage;
use app\utils\ListContext;
use app\utils\ListQuery;
use app\utils\Money;
use flight\database\PdoWrapper;
use Flight;
use Throwable;

final class ProductController
{
    private const PER_PAGE = 10;

    private PdoWrapper $db;

    public function __construct(PdoWrapper $db)
    {
        $this->db = $db;
    }

    /* ------------------------------------------------------------------
     | Lecture (tout utilisateur connecté)
     ------------------------------------------------------------------ */

    public function index(): void
    {
        // Mémorise filtres, tri et page pour les liens « retour à la liste »
        ListContext::remember('products', '/products');

        $query = Flight::request()->query;

        // Paramètres de l'adresse : chacun est contrôlé avant d'être utilisé
        $filters = [
            'q' => ListQuery::text($query->q),
            'category_id' => ListQuery::positiveInt($query->category_id),
        ];

        [$sort, $dir] = ListQuery::sort(
            $query->sort,
            $query->dir,
            array_keys(Product::SORTABLE),
            'id',
            'asc'
        );

        $total = Product::countAll($this->db, $filters);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = ListQuery::page($query->page, $totalPages);

        $message = $_SESSION['flash_message'] ?? null;
        unset($_SESSION['flash_message']);

        Flight::render('products', [
            'products' => Product::findPage(
                $this->db,
                self::PER_PAGE,
                ($page - 1) * self::PER_PAGE,
                $filters,
                $sort,
                $dir
            ),
            'categories' => Category::findAll($this->db),
            'role' => $_SESSION['user']['role'],
            'message' => $message,
            // Paramètres à conserver dans les liens (tri, pagination)
            'query' => [
                'q' => $filters['q'],
                'category_id' => $filters['category_id'],
                'sort' => $sort,
                'dir' => $dir,
            ],
            'defaults' => ['sort' => 'id', 'dir' => 'asc', 'page' => 1],
            'hasFilters' => $filters['q'] !== '' || $filters['category_id'] !== null,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'first' => $total === 0 ? 0 : (($page - 1) * self::PER_PAGE) + 1,
            'last' => min($page * self::PER_PAGE, $total),
        ]);
    }

    public function show(string $id): void
    {
        $product = Product::findById($this->db, (int) $id);

        if ($product === null) {
            ErrorPage::halt(404, 'Produit introuvable.');
            return;
        }

        $message = $_SESSION['flash_message'] ?? null;
        unset($_SESSION['flash_message']);

        Flight::render('product-detail', [
            'product' => $product,
            'role' => $_SESSION['user']['role'],
            'message' => $message,
            'csrfToken' => Csrf::token(),
        ]);
    }

    /* ------------------------------------------------------------------
     | Écriture (manager et admin, vérifié par le middleware RequireRole)
     ------------------------------------------------------------------ */

    public function showCreate(): void
    {
        $this->renderForm(
            null,
            [
                'name' => '',
                'description' => '',
                'price' => '',
                'stock' => '0',
                'category_id' => '',
            ],
            []
        );
    }

    public function create(): void
    {
        if (!Csrf::verify(Flight::request()->data->csrf_token)) {
            ErrorPage::halt(403, 'Requête invalide.');
            return;
        }

        [$form, $errors, $clean] = $this->validate();

        if ($errors !== []) {
            $this->renderForm(null, $form, $errors);
            return;
        }

        $id = Product::create($this->db, $clean);

        $_SESSION['flash_message'] = 'Produit créé avec succès.';
        Flight::redirect('/products/' . $id);
    }

    public function showEdit(string $id): void
    {
        $product = Product::findById($this->db, (int) $id);

        if ($product === null) {
            ErrorPage::halt(404, 'Produit introuvable.');
            return;
        }

        $this->renderForm(
            (int) $product['id'],
            [
                'name' => (string) $product['name'],
                'description' => (string) $product['description'],
                'price' => Money::toInput((int) $product['price_cents']),
                'stock' => (string) $product['stock'],
                'category_id' => (string) $product['category_id'],
            ],
            []
        );
    }

    public function update(string $id): void
    {
        if (!Csrf::verify(Flight::request()->data->csrf_token)) {
            ErrorPage::halt(403, 'Requête invalide.');
            return;
        }

        $productId = (int) $id;

        if (Product::findById($this->db, $productId) === null) {
            ErrorPage::halt(404, 'Produit introuvable.');
            return;
        }

        [$form, $errors, $clean] = $this->validate();

        if ($errors !== []) {
            $this->renderForm($productId, $form, $errors);
            return;
        }

        Product::update($this->db, $productId, $clean);

        $_SESSION['flash_message'] = 'Produit modifié avec succès.';
        Flight::redirect('/products/' . $productId);
    }

    // Mise à la corbeille (suppression logique) : le produit reste en base et restaurable
    public function delete(string $id): void
    {
        if (!Csrf::verify(Flight::request()->data->csrf_token)) {
            ErrorPage::halt(403, 'Requête invalide.');
            return;
        }

        $productId = (int) $id;
        $product = Product::findById($this->db, $productId);

        if ($product === null) {
            ErrorPage::halt(404, 'Produit introuvable.');
            return;
        }

        // Action et journal dans la même transaction : l'un ne va pas sans l'autre
        $this->db->beginTransaction();

        try {
            Product::softDelete($this->db, $productId);

            AuditLog::record(
                $this->db,
                'product.soft_delete',
                'product',
                $productId,
                (string) $product['name']
            );

            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }

        $_SESSION['flash_message'] = 'Produit mis à la corbeille. Il peut être restauré depuis la corbeille.';
        Flight::redirect('/products');
    }

    /* ------------------------------------------------------------------
     | Outils privés
     ------------------------------------------------------------------ */

    /**
     * Valide les données POST (la validation serveur est la seule qui compte).
     *
     * @return array{0: array<string,string>, 1: array<string,string>, 2: array<string,mixed>}
     */
    private function validate(): array
    {
        $data = Flight::request()->data;

        $form = [
            'name' => is_string($data->name) ? trim($data->name) : '',
            'description' => is_string($data->description)
                ? trim($data->description)
                : '',
            'price' => is_string($data->price) ? trim($data->price) : '',
            'stock' => is_string($data->stock) ? trim($data->stock) : '',
            'category_id' => is_string($data->category_id)
                ? trim($data->category_id)
                : '',
        ];

        $errors = [];
        $clean = [];

        // Nom : 2 à 100 caractères
        $nameLength = mb_strlen($form['name']);
        if ($nameLength < 2 || $nameLength > 100) {
            $errors['name'] = 'Le nom doit contenir entre 2 et 100 caractères.';
        }
        $clean['name'] = $form['name'];

        // Description : facultative, 500 caractères maximum
        if (mb_strlen($form['description']) > 500) {
            $errors['description'] =
                'La description ne doit pas dépasser 500 caractères.';
        }
        $clean['description'] = $form['description'];

        // Prix : positif ou nul, 2 décimales maximum
        $cents = Money::toCents($form['price']);
        if ($cents === null) {
            $errors['price'] =
                'Prix invalide : utilisez un nombre positif avec 2 décimales au plus (ex. 12.50).';
        }
        $clean['price_cents'] = $cents ?? 0;

        // Stock : entier positif ou nul
        if (
            preg_match('/\A\d{1,7}\z/', $form['stock']) !== 1
        ) {
            $errors['stock'] =
                'Le stock doit être un nombre entier supérieur ou égal à 0.';
            $clean['stock'] = 0;
        } else {
            $clean['stock'] = (int) $form['stock'];
        }

        // Catégorie : doit exister en base
        $categoryId = filter_var($form['category_id'], FILTER_VALIDATE_INT);
        if (
            !is_int($categoryId)
            || $categoryId <= 0
            || !Category::exists($this->db, $categoryId)
        ) {
            $errors['category_id'] = 'Veuillez choisir une catégorie valide.';
            $clean['category_id'] = 0;
        } else {
            $clean['category_id'] = $categoryId;
        }

        return [$form, $errors, $clean];
    }

    /**
     * @param array<string,string> $form
     * @param array<string,string> $errors
     */
    private function renderForm(?int $productId, array $form, array $errors): void
    {
        Flight::render('product-form', [
            'productId' => $productId,
            'form' => $form,
            'errors' => $errors,
            'categories' => Category::findAll($this->db),
            'csrfToken' => Csrf::token(),
        ]);
    }
}