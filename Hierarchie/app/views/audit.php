<?php

use app\models\AuditLog;

/**
 * @var array<int, array{id: int|string, actor_username: string, action: string, entity_type: string, entity_id: int|string|null, details: string, created_at: string}> $entries
 * @var int $total
 * @var int $limit
 */

$e = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Journal des actions</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/feedback.css">
    <script src="/js/feedback.js" nonce="<?= $e(Flight::get('csp_nonce')) ?>" defer></script>
</head>

<body>

    <main>

        <?= \app\utils\Breadcrumb::render([['Accueil', '/home'], ['Journal']]) ?>

        <h1>Journal des actions sensibles</h1>

        <?php if ($entries === []): ?>

            <p>Aucune action enregistrée pour le moment.</p>

        <?php else: ?>

            <p>
                <?= count($entries) ?> entrée(s) la/les plus récente(s) affichée(s)
                sur <?= (int) $total ?> au total (maximum <?= (int) $limit ?>).
            </p>

            <table border="1" cellpadding="8">
                <thead>
                    <tr>
                        <th>Date (UTC)</th>
                        <th>Acteur</th>
                        <th>Action</th>
                        <th>Élément</th>
                        <th>Détails</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $entry): ?>
                        <tr>
                            <td><?= $e($entry['created_at']) ?></td>
                            <td><?= $entry['actor_username'] === '' ? 'Inconnu' : $e($entry['actor_username']) ?></td>
                            <td><?= $e(AuditLog::label((string) $entry['action'])) ?></td>
                            <td>
                                <?= $e(AuditLog::entityLabel((string) $entry['entity_type'])) ?>
                                <?= $entry['entity_id'] === null ? '' : 'n° ' . (int) $entry['entity_id'] ?>
                            </td>
                            <td><?= $e($entry['details']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php endif; ?>

    </main>

</body>

</html>