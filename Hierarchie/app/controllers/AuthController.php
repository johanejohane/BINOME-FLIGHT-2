<?php

namespace app\controllers;

use app\models\User;
use flight\database\SimplePdo;
use Flight;
use PDOException;
use RuntimeException;

final class AuthController
{
    private SimplePdo $db;
    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }
    public function showLogin(): void
    {
        if (isset($_SESSION['user'])) {
            Flight::redirect('/home');
            return;
        }
        $this->ensureCsrfToken();
        Flight::render('login', [
            'error' => null,
            'csrfToken' => $_SESSION['csrf_token']
        ]);
    }
    public function login(): void
    {
        $request = Flight::request();
        $csrfToken = $request->data->csrf_token;
        $username = $request->data->username;
        $password = $request->data->password;
        if (!$this->verifyCsrf($csrfToken)) {
            Flight::halt(403, 'Requête invalide.');
            return;
        }
        if (
            !is_string($username)
            || !is_string($password)
            || trim($username) === ''
            || $password === ''
        ) {
            $this->renderLoginError('Identifiants invalides.');
            return;
        }
        $user = User::findCredentialsByUsername(
            $this->db,
            trim($username)
        );
        if (
            $user === null
            || !password_verify(
                $password,
                $user['hash_password']
            )
        ) {
            $this->renderLoginError(
                'Nom d’utilisateur ou mot de passe incorrect.'
            );
            return;
        }
        session_regenerate_id(true);
        $_SESSION['token'] = bin2hex(random_bytes(32));
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role']
        ];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        Flight::redirect('/home');
    }
    public function home(): void
    {
        Flight::render('home', [
            'username' => $_SESSION['user']['username'],
            'role' => $_SESSION['user']['role'],
            'csrfToken' => $_SESSION['csrf_token']
        ]);
    }
    public function users(): void
    {
        $perPage = 10;
        $isAdmin = ($_SESSION['user']['role'] ?? '') === 'admin';
        $totalUsers = User::countAll($this->db, $isAdmin);
        $totalPages = max(
            1,
            (int) ceil($totalUsers / $perPage)
        );
        $requestedPage = filter_var(
            Flight::request()->query->page,
            FILTER_VALIDATE_INT
        );
        $page = (
            is_int($requestedPage)
            && $requestedPage > 0
        )
            ? min($requestedPage, $totalPages)
            : 1;
        $message = $_SESSION['flash_message'] ?? null;
        unset($_SESSION['flash_message']);
        
        Flight::render('users', [
            'users' => User::findPage(
                $this->db,
                $perPage,
                ($page - 1) * $perPage,
                $isAdmin
            ),
            'role' => $_SESSION['user']['role'],
            'message' => $message,
            'csrfToken' => $_SESSION['csrf_token'],
            'page' => $page,
            'totalPages' => $totalPages,
            'totalUsers' => $totalUsers,
            'firstUser' => $totalUsers === 0
                ? 0
                : (($page - 1) * $perPage) + 1,
            'lastUser' => min(
                $page * $perPage,
                $totalUsers
            )
        ]);
    }
    public function showCreateUser(): void
    {
        $formToken = $this->createUserFormToken();
        Flight::render('users-create', [
            'errors' => [],
            'form' => [
                'username' => '',
                'email' => ''
            ],
            'csrfToken' => $_SESSION['csrf_token'],
            'formToken' => $formToken
        ]);
    }

    public function createUser(): void
    {
        $request = Flight::request();
        $csrfToken = $request->data->csrf_token;
        if (!$this->verifyCsrf($csrfToken)) {
            Flight::halt(403, 'Requête invalide.');
            return;
        }
        $formToken = $request->data->form_token;
        if (!$this->consumeCreateUserFormToken($formToken)) {
            Flight::halt(409, 'Ce formulaire a déjà été envoyé ou a expiré.');
            return;
        }
        $username = $request->data->username;
        $email = $request->data->email;
        $password = $request->data->password;
        $form = [
            'username' => is_string($username)
                ? trim($username)
                : '',
            'email' => is_string($email)
                ? trim($email)
                : ''
        ];
        $errors = [];

        if (
            !is_string($username)
            || !preg_match(
                '/\A[a-zA-Z0-9_-]{3,32}\z/',
                $form['username']
            )
        ) {
            $errors['username'] =
                'Le nom doit contenir entre 3 et 32 caractères.';
        }

        if (
            !is_string($email)
            || filter_var(
                $form['email'],
                FILTER_VALIDATE_EMAIL
            ) === false
        ) {
            $errors['email'] = 'Adresse email invalide.';
        }
        if (
            !is_string($password)
            || strlen($password) < 8
        ) {
            $errors['password'] =
                'Le mot de passe doit contenir au moins 8 caractères.';
        }

        if ($errors !== []) {
            $this->renderCreateUser($form, $errors);
            return;
        }


        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        if ($passwordHash === false) {
            throw new RuntimeException(
                'Impossible de sécuriser le mot de passe.'
            );
        }

        try {

            $user = new User(
                $form['username'],
                $passwordHash,
                $form['email'],
                'user'
            );

            $user->create($this->db);
        } catch (PDOException $exception) {

            $message = $exception->getMessage();

            if (strpos($message, 'users.username') !== false) {
                $errors['username'] =
                    'Ce nom d’utilisateur existe déjà.';
            } elseif (strpos($message, 'users.email') !== false) {
                $errors['email'] =
                    'Cette adresse email existe déjà.';
            } else {
                throw $exception;
            }

            $this->renderCreateUser($form, $errors);
            return;
        }

        $_SESSION['flash_message'] =
            'Utilisateur créé avec succès.';

        Flight::redirect('/users');
    }


    public function promoteUser(): void
    {
        $request = Flight::request();

        $csrfToken = $request->data->csrf_token;

        if (!$this->verifyCsrf($csrfToken)) {
            Flight::halt(403, 'Requête invalide.');
            return;
        }

        $userId = filter_var(
            $request->data->user_id,
            FILTER_VALIDATE_INT
        );
        $targetRole = $request->data->target_role;
        if (
            !is_int($userId)
            || $userId <= 0
            || !is_string($targetRole)
        ) {
            Flight::halt(400, 'Paramètres invalides.');
            return;
        }
        if ($userId === (int) $_SESSION['user']['id']) {
            $_SESSION['flash_message'] =
                'Vous ne pouvez pas modifier votre propre rôle.';
            Flight::redirect('/users');
            return;
        }
        $success = User::promote(
            $this->db,
            $userId,
            $targetRole
        );
        $_SESSION['flash_message'] = $success
            ? 'Rôle modifié avec succès.'
            : 'Aucune modification effectuée.';
        Flight::redirect('/users');
    }

    public function deleteUser(): void
    {
        $request = Flight::request();
        if (!$this->verifyCsrf($request->data->csrf_token)) {
            Flight::halt(403, 'Requête invalide.');
            return;
        }

        $userId = filter_var($request->data->user_id, FILTER_VALIDATE_INT);
        $action = $request->data->delete_action;
        if (!is_int($userId) || $userId <= 0 || !is_string($action)) {
            Flight::halt(400, 'Paramètres invalides.');
            return;
        }
        if ($userId === (int) $_SESSION['user']['id']) {
            $_SESSION['flash_message'] = 'Vous ne pouvez pas supprimer votre propre compte.';
            Flight::redirect('/users');
            return;
        }

        $role = $_SESSION['user']['role'] ?? '';
        if ($action === 'soft' && in_array($role, ['manager', 'admin'], true)) {
            $success = User::softDelete($this->db, $userId);
            $message = $success
                ? 'Utilisateur supprimé (suppression logique).'
                : 'Suppression impossible : seuls les utilisateurs peuvent être supprimés par cette action.';
        } elseif ($action === 'restore' && $role === 'admin') {
            $success = User::restore($this->db, $userId);
            $message = $success
                ? 'Utilisateur réactivé avec succès.'
                : 'Cet utilisateur est déjà actif ou introuvable.';
        } elseif ($action === 'permanent' && $role === 'admin') {
            $success = User::deletePermanently($this->db, $userId);
            $message = $success
                ? 'Utilisateur supprimé définitivement.'
                : 'Utilisateur introuvable.';
        } else {
            Flight::halt(403, 'Accès interdit.');
            return;
        }

        $_SESSION['flash_message'] = $message;
        Flight::redirect('/users');
    }
    public function logout(): void
    {
        $request = Flight::request();
        $csrfToken = $request->data->csrf_token;
        if (!$this->verifyCsrf($csrfToken)) {
            Flight::halt(403, 'Requête invalide.');
            return;
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax'
                ]
            );
        }
        session_destroy();
        Flight::redirect('/login');
    }
    private function verifyCsrf(String $token): bool
    {
        return (
            is_string($token)
            && isset($_SESSION['csrf_token'])
            && is_string($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token)
        );
    }
    private function ensureCsrfToken(): void
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(
                random_bytes(32)
            );
        }
    }
    private function renderLoginError(string $error): void
    {
        $this->ensureCsrfToken();
        Flight::render('login', [
            'error' => $error,
            'csrfToken' => $_SESSION['csrf_token']
        ]);
    }
    private function renderCreateUser(
        array $form,
        array $errors
    ): void {
        Flight::render('users-create', [
            'errors' => $errors,
            'form' => $form,
            'csrfToken' => $_SESSION['csrf_token'],
            'formToken' => $this->createUserFormToken()
        ]);
    }

    private function createUserFormToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $_SESSION['create_user_form_token'] = $token;
        return $token;
    }

    private function consumeCreateUserFormToken($token): bool
    {
        $expectedToken = $_SESSION['create_user_form_token'] ?? null;
        unset($_SESSION['create_user_form_token']);

        return (
            is_string($token)
            && is_string($expectedToken)
            && hash_equals($expectedToken, $token)
        );
    }
}
