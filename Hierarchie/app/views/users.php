<?php

/**
 * @var array<int, array{id: int|string, username: string, email: string, role: string, deleted_at: string|null}> $users
 * @var string $role
 * @var string|null $message
 * @var string $csrfToken
 * @var int $page
 * @var int $totalPages
 * @var int $totalUsers
 * @var int $firstUser
 * @var int $lastUser
 */
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestion des utilisateurs</title>
    <link rel="stylesheet" href="/css/style.css">
</head>

<body>

    <main>

        <h1>Gestion des utilisateurs</h1>

        <p>
            <a href="/home">Retour à l'accueil</a>
        </p>

        <?php if ($role === 'admin'): ?>

            <p>
                <a href="/users/new">
                    Créer un utilisateur
                </a>
            </p>

        <?php endif; ?>

        <?php if (is_string($message)): ?>

            <p role="status">
                <?= htmlspecialchars(
                    $message,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </p>

        <?php endif; ?>

        <p>
            <?php if ($totalUsers === 0): ?>

                Aucun utilisateur.

            <?php else: ?>

                Affichage de <?= $firstUser ?>
                à <?= $lastUser ?>
                sur <?= $totalUsers ?> utilisateurs.

            <?php endif; ?>
        </p>

        <table border="1" cellpadding="8">

            <thead>

                <tr>
                    <th>ID</th>
                    <th>Nom d'utilisateur</th>
                    <th>Email</th>
                    <th>Rôle</th>

                    <?php if (in_array($role, ['manager', 'admin'], true)): ?>
                        <?php if ($role === 'admin'): ?>
                        <th>État</th>
                        <?php endif; ?>
                        <th>Actions</th>
                    <?php endif; ?>

                </tr>

            </thead>

            <tbody>

                <?php foreach ($users as $user): ?>

                    <tr>

                        <td>
                            <?= (int) $user['id'] ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $user['username'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $user['email'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $user['role'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <?php if ($role === 'admin'): ?>
                            <td>
                                <?php if ($user['deleted_at'] === null): ?>
                                    Actif
                                <?php else: ?>
                                    Supprimé le
                                    <?= htmlspecialchars(
                                        $user['deleted_at'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>

                        <?php if ($role === 'admin'): ?>

                            <td>

                                <?php if ($user['deleted_at'] !== null): ?>
                                    <form action="/users/restore" method="POST">
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= (int) $user['id'] ?>">
                                        <button type="submit">Réactiver</button>
                                    </form>

                                    <form
                                        action="/users/delete-permanently"
                                        method="POST"
                                        onsubmit="return confirm('Supprimer définitivement cet utilisateur ?');">
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= (int) $user['id'] ?>">
                                        <button type="submit">Supprimer définitivement</button>
                                    </form>

                                <?php elseif ($user['role'] === 'user'): ?>

                                    <?php
                                    $targetRole = $user['role'] === 'user'
                                        ? 'manager'
                                        : 'admin';
                                    ?>

                                    <form
                                        action="/users/promote"
                                        method="POST">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars(
                                                        $csrfToken,
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>">

                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= (int) $user['id'] ?>">

                                        <input
                                            type="hidden"
                                            name="target_role"
                                            value="<?= $targetRole ?>">

                                        <button type="submit">

                                            Promouvoir en
                                            <?= $targetRole ?>

                                        </button>

                                    </form>

                                    <form action="/users/delete" method="POST">
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= (int) $user['id'] ?>">
                                        <button type="submit">Supprimer</button>
                                    </form>

                                <?php elseif ($user['role'] === 'manager'): ?>
                                    <form action="/users/promote" method="POST">
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= (int) $user['id'] ?>">
                                        <input
                                            type="hidden"
                                            name="target_role"
                                            value="admin">
                                        <button type="submit">Promouvoir en admin</button>
                                    </form>

                                <?php else: ?>
                                    Aucun changement possible.
                                <?php endif; ?>

                            </td>

                        <?php elseif ($role === 'manager'): ?>
                            <td>
                                <?php if ($user['role'] === 'user'): ?>
                                    <form action="/users/delete" method="POST">
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= (int) $user['id'] ?>">
                                        <button type="submit">Supprimer</button>
                                    </form>
                                <?php else: ?>
                                    Aucune action possible.
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

        <?php if ($totalPages > 1): ?>

            <nav aria-label="Pagination">

                <?php if ($page > 1): ?>

                    <a href="/users?page=<?= $page - 1 ?>">
                        Précédent
                    </a>

                <?php endif; ?>

                <span>
                    Page <?= $page ?> / <?= $totalPages ?>
                </span>

                <?php if ($page < $totalPages): ?>

                    <a href="/users?page=<?= $page + 1 ?>">
                        Suivant
                    </a>

                <?php endif; ?>

            </nav>

        <?php endif; ?>

    </main>

</body>

</html>