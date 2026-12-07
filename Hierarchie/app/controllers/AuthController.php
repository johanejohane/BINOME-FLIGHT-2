<?php

namespace app\controllers;
use app\models\User;
use flight\database\PdoWrapper;
use Flight;
use PDOException;
use RuntimeException;
class AuthController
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

        /*
        |--------------------------------------------------------------------------
        | Régénération de la session
        |--------------------------------------------------------------------------
        */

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

}