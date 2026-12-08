<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilisateurs</title>
    <link rel="stylesheet" href="/css/style.css">
</head>

<body class="users-page">
    <main>
        <nav aria-label="Fil d’Ariane">
            <ol>
                <li><a href="/home">Accueil</a></li>
                <li aria-current="page">Utilisateurs</li>
            </ol>
        </nav>
        <h1>Liste des utilisateurs</h1>
        <?php if ($role === 'admin'): ?>
            <p><a href="/users/new">Créer un utilisateur</a></p>
        <?php endif; ?>

        <?php if (is_string($message)): ?>
            <p role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <p>
            <?php if ($totalUsers === 0): ?>
                Aucun utilisateur à afficher.
            <?php else: ?>
                Utilisateurs <?= $firstUser ?> à <?= $lastUser ?> sur <?= $totalUsers ?>
            <?php endif; ?>
        </p>

        <table>
            <thead>
                <tr>
                    <th>Nom d’utilisateur</th>
                    <th>Email</th>
                    <th>Rôle</th>
                    <?php if ($role === 'admin'): ?>
                        <th>Action</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?></td>
                        <?php if ($role === 'admin'): ?>
                            <td>
                                <?php if ($user['role'] === 'user' || $user['role'] === 'manager'): ?>
                                    <form action="/users/promote" method="post">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                        <input type="hidden" name="target_role" value="<?= $user['role'] === 'user' ? 'manager' : 'admin' ?>">
                                        <button type="submit">
                                            Promouvoir en <?= $user['role'] === 'user' ? 'manager' : 'admin' ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($totalPages > 1): ?>
            <nav aria-label="Pagination des utilisateurs">
                <ul>
                    <li>
                        <?php if ($page > 1): ?>
                            <a href="/users?page=<?= $page - 1 ?>" rel="prev">Précédent</a>
                        <?php else: ?>
                            <span aria-disabled="true">Précédent</span>
                        <?php endif; ?>
                    </li>
                    <li aria-current="page">Page <?= $page ?> sur <?= $totalPages ?></li>
                    <li>
                        <?php if ($page < $totalPages): ?>
                            <a href="/users?page=<?= $page + 1 ?>" rel="next">Suivant</a>
                        <?php else: ?>
                            <span aria-disabled="true">Suivant</span>
                        <?php endif; ?>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </main>
</body>

</html>