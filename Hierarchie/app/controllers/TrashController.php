<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLog;
use app\models\Product;
use app\models\User;
use app\utils\Csrf;
use app\utils\ErrorPage;
use flight\database\PdoWrapper;
use Flight;
use Throwable;

// Corbeille : éléments dont deleted_at est rempli (produits et utilisateurs).
// - Voir la corbeille et restaurer : managers et administrateurs
//   (restaurer un utilisateur reste réservé aux administrateurs, comme avant).
// - Supprimer définitivement : administrateurs seulement.
// Les droits sont vérifiés par le middleware Role dans routes.php ET ici, dans le contrôleur.
final class TrashController
{
    private const TYPES = ['product', 'user'];

    private PdoWrapper $db;

    public function __construct(PdoWrapper $db)
    {
        $this->db = $db;
    }

    public function index(): void
    {
        $role = (string) ($_SESSION['user']['role'] ?? '');
        $isAdmin = $role === 'admin';

        $message = $_SESSION['flash_message'] ?? null;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_message'], $_SESSION['flash_error']);

        Flight::render('trash', [
            'products' => Product::findTrashed($this->db),
            // Seul l'administrateur peut restaurer un utilisateur : lui seul voit cette section
            'users' => $isAdmin ? User::findDeleted($this->db) : [],
            'isAdmin' => $isAdmin,
            'message' => is_string($message) ? $message : null,
            'error' => is_string($error) ? $error : null,
            'csrfToken' => Csrf::token(),
        ]);
    }

    public function restore(): void
    {
        $params = $this->readParams();

        if ($params === null) {
            return;
        }

        [$type, $id] = $params;

        if ($type === 'user' && !$this->isAdmin()) {
            ErrorPage::halt(403, 'Seul un administrateur peut restaurer un utilisateur.');
            return;
        }

        $label = $this->labelOf($type, $id);

        if ($label === null) {
            $this->fail('Élément introuvable.');
            return;
        }

        $success = $this->inTransaction(function () use ($type, $id, $label): bool {
            $done = $type === 'product'
                ? Product::restore($this->db, $id)
                : User::restore($this->db, $id);

            if ($done) {
                AuditLog::record($this->db, $type . '.restore', $type, $id, $label);
            }

            return $done;
        });

        if (!$success) {
            $this->fail('Cet élément n’est pas dans la corbeille.');
            return;
        }

        $_SESSION['flash_message'] = $type === 'product'
            ? 'Produit restauré : il est de nouveau dans le catalogue.'
            : 'Utilisateur restauré : son compte est de nouveau actif.';

        Flight::redirect('/trash');
    }

    public function purge(): void
    {
        // Défense en profondeur : la route est déjà réservée aux administrateurs
        if (!$this->isAdmin()) {
            ErrorPage::halt(403, 'Accès interdit.');
            return;
        }

        $params = $this->readParams();

        if ($params === null) {
            return;
        }

        [$type, $id] = $params;

        $label = $this->labelOf($type, $id);

        if ($label === null) {
            $this->fail('Élément introuvable.');
            return;
        }

        // Règle des données liées : un élément déjà utilisé par des commandes
        // reste dans la corbeille, pour ne jamais casser l'historique.
        $linked = $type === 'product'
            ? Product::hasOrderLines($this->db, $id)
            : User::hasOrders($this->db, $id);

        if ($linked) {
            $this->fail(
                'Suppression définitive impossible : cet élément est lié à des commandes. '
                . 'Il reste dans la corbeille.'
            );
            return;
        }

        $success = $this->inTransaction(function () use ($type, $id, $label): bool {
            $done = $type === 'product'
                ? Product::deletePermanently($this->db, $id)
                : User::deletePermanently($this->db, $id);

            if ($done) {
                AuditLog::record($this->db, $type . '.purge', $type, $id, $label);
            }

            return $done;
        });

        if (!$success) {
            $this->fail('Seuls les éléments déjà dans la corbeille peuvent être supprimés définitivement.');
            return;
        }

        $_SESSION['flash_message'] = 'Élément supprimé définitivement.';
        Flight::redirect('/trash');
    }

    /* ------------------------------------------------------------------
     | Outils privés
     ------------------------------------------------------------------ */

    // Vérifie le jeton CSRF puis le type et l'identifiant venus du formulaire.
    // Retourne [type, id], ou null après avoir affiché une erreur.
    private function readParams(): ?array
    {
        $data = Flight::request()->data;

        if (!Csrf::verify($data->csrf_token)) {
            ErrorPage::halt(403, 'Requête invalide.');
            return null;
        }

        $type = $data->type;
        $id = filter_var($data->id, FILTER_VALIDATE_INT);

        if (
            !is_string($type)
            || !in_array($type, self::TYPES, true)
            || !is_int($id)
            || $id <= 0
        ) {
            ErrorPage::halt(400, 'Paramètres invalides.');
            return null;
        }

        return [$type, $id];
    }

    private function isAdmin(): bool
    {
        return ($_SESSION['user']['role'] ?? '') === 'admin';
    }

    // Nom de l'élément (pour le journal), ou null s'il n'existe pas
    private function labelOf(string $type, int $id): ?string
    {
        if ($type === 'product') {
            $item = Product::findIncludingDeleted($this->db, $id);

            return $item === null ? null : (string) $item['name'];
        }

        $item = User::findById($this->db, $id);

        return $item === null ? null : (string) $item['username'];
    }

    private function fail(string $error): void
    {
        $_SESSION['flash_error'] = $error;
        Flight::redirect('/trash');
    }

    // Action + écriture dans le journal dans la même transaction
    private function inTransaction(callable $action): bool
    {
        $this->db->beginTransaction();

        try {
            $result = $action();
            $this->db->commit();

            return $result;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }
}