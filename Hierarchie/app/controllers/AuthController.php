<?php

namespace app\controllers;

use app\models\User;
use app\utils\ErrorPage;
use app\utils\ListContext;
use flight\database\PdoWrapper;
use Flight;
use PDOException;
use RuntimeException;

final class AuthController
{
    private PdoWrapper $db;
    public function __construct(PdoWrapper $db)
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
            // Message fixe affiché après une déconnexion (jamais de texte venant de l'adresse)
            'message' => Flight::request()->query->logged_out === '1'
                ? 'Vous avez été déconnecté.'
                : null,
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
            ErrorPage::halt(403, 'Requête invalide.');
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
    public function showProfile(): void
    {
        $message = $_SESSION['flash_message'] ?? null;
        unset($_SESSION['flash_message']);

        $this->renderProfile(
            [
                'username' => $_SESSION['user']['username'],
                'email' => $_SESSION['user']['email']
            ],
            null,
            null,
            $message
        );
    }
    public function updateProfile(): void
    {
        $request = Flight::request();
        if (!$this->verifyCsrf($request->data->csrf_token)) {
            ErrorPage::halt(403, 'Requête invalide.');
            return;
        }

        $username = $request->data->username;
        $email = $request->data->email;
        $form = [
            'username' => is_string($username) ? trim($username) : '',
            'email' => is_string($email) ? trim($email) : ''
        ];

        if (
            !is_string($username)
            || !preg_match('/\A[a-zA-Z0-9_-]{3,32}\z/', $form['username'])
        ) {
            $this->renderProfile(
                $form,
                'Le nom doit contenir entre 3 et 32 caractères.',
                null
            );
            return;
        }
        if (
            !is_string($email)
            || filter_var($form['email'], FILTER_VALIDATE_EMAIL) === false
        ) {
            $this->renderProfile(
                $form,
                'Adresse email invalide.',
                null
            );
            return;
        }

        try {
            $updated = User::updateProfile(
                $this->db,
                (int) $_SESSION['user']['id'],
                $form['username'],
                $form['email']
            );
        } catch (PDOException $exception) {
            $message = $exception->getMessage();
            if (
                strpos($message, 'users.username') !== false
                || strpos($message, 'users.email') !== false
            ) {
                $this->renderProfile(
                    $form,
                    'Ce nom ou cette adresse email est déjà utilisé.',
                    null
                );
                return;
            }
            throw $exception;
        }

        if (!$updated) {
            $this->renderProfile(
                $form,
                'Aucune modification effectuée.',
                null
            );
            return;
        }

        $_SESSION['user']['username'] = $form['username'];
        $_SESSION['user']['email'] = $form['email'];
        $_SESSION['flash_message'] = 'Profil modifié avec succès.';
        Flight::redirect('/profile');
    }
    public function changePassword(): void
    {
        $request = Flight::request();
        if (!$this->verifyCsrf($request->data->csrf_token)) {
            ErrorPage::halt(403, 'Requête invalide.');
            return;
        }

        $currentPassword = $request->data->current_password;
        $newPassword = $request->data->new_password;
        $confirmPassword = $request->data->confirm_password;
        $profile = [
            'username' => $_SESSION['user']['username'],
            'email' => $_SESSION['user']['email']
        ];

        if (
            !is_string($currentPassword)
            || !is_string($newPassword)
            || !is_string($confirmPassword)
            || $currentPassword === ''
            || $newPassword === ''
            || $confirmPassword === ''
        ) {
            $this->renderProfile(
                $profile,
                null,
                'Tous les champs du formulaire de mot de passe sont obligatoires.'
            );
            return;
        }
        if (strlen($newPassword) < 8) {
            $this->renderProfile(
                $profile,
                null,
                'Le nouveau mot de passe doit contenir au moins 8 caractères.'
            );
            return;
        }
        if (strlen($newPassword) > 72) {
            $this->renderProfile(
                $profile,
                null,
                'Le nouveau mot de passe ne doit pas dépasser 72 caractères.'
            );
            return;
        }
        if ($newPassword !== $confirmPassword) {
            $this->renderProfile(
                $profile,
                null,
                'La confirmation du nouveau mot de passe ne correspond pas.'
            );
            return;
        }

        $userId = (int) $_SESSION['user']['id'];
        $currentHash = User::findPasswordHashById($this->db, $userId);
        if (
            $currentHash === null
            || !password_verify($currentPassword, $currentHash)
        ) {
            $this->renderProfile(
                $profile,
                null,
                'Le mot de passe actuel est incorrect.'
            );
            return;
        }

        if ($newPassword === $currentPassword) {
            $this->renderProfile(
                $profile,
                null,
                'Le nouveau mot de passe doit être différent de l’ancien.'
            );
            return;
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        if ($newHash === false) {
            throw new RuntimeException(
                'Impossible de sécuriser le mot de passe.'
            );
        }
        if (!User::updatePassword(
            $this->db,
            $userId,
            $currentHash,
            $newHash
        )) {
            $this->renderProfile(
                $profile,
                null,
                'Le mot de passe n’a pas pu être modifié. Réessayez.'
            );
            return;
        }

        session_regenerate_id(true);
        $_SESSION['token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['flash_message'] = 'Mot de passe modifié avec succès.';
        Flight::redirect('/profile');
    }
    public function users(): void
    {
        // Mémorise la page pour les liens « retour à la liste »
        ListContext::remember('users', '/users');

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
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_message'], $_SESSION['flash_error']);

        Flight::render('users', [
            'users' => User::findPage(
                $this->db,
                $perPage,
                ($page - 1) * $perPage,
                $isAdmin
            ),
            'role' => $_SESSION['user']['role'],
            'message' => $message,
            'error' => $error,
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
        Flight::render('users-create', [
            'errors' => [],
            'form' => [
                'username' => '',
                'email' => ''
            ],
            'csrfToken' => $_SESSION['csrf_token']
        ]);
    }

    public function createUser(): void
    {
        $request = Flight::request();
        $csrfToken = $request->data->csrf_token;
        if (!$this->verifyCsrf($csrfToken)) {
            ErrorPage::halt(403, 'Requête invalide.');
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
            $errors[] =
                'Le nom doit contenir entre 3 et 32 caractères.';
        }

        if (
            !is_string($email)
            || filter_var(
                $form['email'],
                FILTER_VALIDATE_EMAIL
            ) === false
        ) {
            $errors[] = 'Adresse email invalide.';
        }
        if (
            !is_string($password)
            || strlen($password) < 8
        ) {
            $errors[] =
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
                $errors[] =
                    'Ce nom d’utilisateur existe déjà.';
            } elseif (strpos($message, 'users.email') !== false) {
                $errors[] =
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
            ErrorPage::halt(403, 'Requête invalide.');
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
            ErrorPage::halt(400, 'Paramètres invalides.');
            return;
        }
        if ($userId === (int) $_SESSION['user']['id']) {
            $_SESSION['flash_error'] =
                'Vous ne pouvez pas modifier votre propre rôle.';
            Flight::redirect('/users');
            return;
        }
        $success = User::promote(
            $this->db,
            $userId,
            $targetRole
        );
        $_SESSION[$success ? 'flash_message' : 'flash_error'] = $success
            ? 'Rôle modifié avec succès.'
            : 'Aucune modification effectuée.';
        Flight::redirect('/users');
    }
    public function deleteUser(): void
    {
        $request = Flight::request();
        if (!$this->verifyCsrf($request->data->csrf_token)) {
            ErrorPage::halt(403, 'Requête invalide.');
            return;
        }

        $userId = filter_var(
            $request->data->user_id,
            FILTER_VALIDATE_INT
        );
        if (!is_int($userId) || $userId <= 0) {
            ErrorPage::halt(400, 'Identifiant utilisateur invalide.');
            return;
        }
        if ($userId === (int) $_SESSION['user']['id']) {
            $_SESSION['flash_error'] =
                'Vous ne pouvez pas supprimer votre propre compte.';
            Flight::redirect('/users');
            return;
        }

        $success = User::softDelete($this->db, $userId);
        $_SESSION[$success ? 'flash_message' : 'flash_error'] = $success
            ? 'Utilisateur supprimé (suppression logique).'
            : 'Suppression impossible : seuls les utilisateurs actifs peuvent être supprimés.';
        Flight::redirect('/users');
    }
    public function restoreUser(): void
    {
        $request = Flight::request();
        if (!$this->verifyCsrf($request->data->csrf_token)) {
            ErrorPage::halt(403, 'Requête invalide.');
            return;
        }

        $userId = filter_var(
            $request->data->user_id,
            FILTER_VALIDATE_INT
        );
        if (!is_int($userId) || $userId <= 0) {
            ErrorPage::halt(400, 'Identifiant utilisateur invalide.');
            return;
        }

        $success = User::restore($this->db, $userId);
        $_SESSION[$success ? 'flash_message' : 'flash_error'] = $success
            ? 'Utilisateur réactivé avec succès.'
            : 'Cet utilisateur est déjà actif ou introuvable.';
        Flight::redirect('/users');
    }
    public function deletePermanentlyUser(): void
    {
        $request = Flight::request();
        if (!$this->verifyCsrf($request->data->csrf_token)) {
            ErrorPage::halt(403, 'Requête invalide.');
            return;
        }

        $userId = filter_var(
            $request->data->user_id,
            FILTER_VALIDATE_INT
        );
        if (!is_int($userId) || $userId <= 0) {
            ErrorPage::halt(400, 'Identifiant utilisateur invalide.');
            return;
        }
        if ($userId === (int) $_SESSION['user']['id']) {
            $_SESSION['flash_error'] =
                'Vous ne pouvez pas supprimer votre propre compte.';
            Flight::redirect('/users');
            return;
        }

        // Règle des données liées : les commandes d'un utilisateur bloquent sa suppression définitive
        if (User::hasOrders($this->db, $userId)) {
            $_SESSION['flash_error'] =
                'Cet utilisateur a des commandes : il ne peut pas être supprimé définitivement. '
                . 'Son compte reste désactivé.';
            Flight::redirect('/users');
            return;
        }

        $success = User::deletePermanently($this->db, $userId);
        $_SESSION[$success ? 'flash_message' : 'flash_error'] = $success
            ? 'Utilisateur supprimé définitivement.'
            : 'Seuls les utilisateurs déjà supprimés peuvent être effacés définitivement.';
        Flight::redirect('/users');
    }
    public function logout(): void
    {
        $request = Flight::request();
        $csrfToken = $request->data->csrf_token;
        if (!$this->verifyCsrf($csrfToken)) {
            ErrorPage::halt(403, 'Requête invalide.');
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
        Flight::redirect('/login?logged_out=1');
    }
    private function verifyCsrf($token): bool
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
            'message' => null,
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
            'csrfToken' => $_SESSION['csrf_token']
        ]);
    }

    private function renderProfile(
        array $form,
        ?string $profileError,
        ?string $passwordError,
        ?string $message = null
    ): void {
        Flight::render('profile', [
            'form' => $form,
            'profileError' => $profileError,
            'passwordError' => $passwordError,
            'message' => $message,
            'csrfToken' => $_SESSION['csrf_token']
        ]);
    }
}