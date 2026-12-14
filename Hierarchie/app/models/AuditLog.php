<?php
namespace app\models;
use flight\database\PdoWrapper;

// Journal des actions sensibles. L'acteur est lu dans la session :
// les contrôleurs n'ont donc qu'à appeler AuditLog::record() après l'action.
final class AuditLog
{
    private const LABELS = [
        'user.soft_delete' => 'Utilisateur mis à la corbeille',
        'user.restore' => 'Utilisateur restauré',
        'user.purge' => 'Utilisateur supprimé définitivement',
        'product.soft_delete' => 'Produit mis à la corbeille',
        'product.restore' => 'Produit restauré',
        'product.purge' => 'Produit supprimé définitivement',
    ];

    private const ENTITY_LABELS = [
        'user' => 'Utilisateur',
        'product' => 'Produit',
    ];

    public static function record(
        PdoWrapper $db,
        string $action,
        string $entityType,
        ?int $entityId,
        string $details = ''
    ): void {
        $actor = $_SESSION['user'] ?? null;

        $actorId = null;
        $actorName = '';

        if (is_array($actor)) {
            if (isset($actor['id']) && filter_var($actor['id'], FILTER_VALIDATE_INT) !== false) {
                $actorId = (int) $actor['id'];
            }

            if (isset($actor['username']) && is_string($actor['username'])) {
                $actorName = $actor['username'];
            }
        }

        $db->runQuery(
            'INSERT INTO audit_log (
                user_id,
                actor_username,
                action,
                entity_type,
                entity_id,
                details
            )
            VALUES (?, ?, ?, ?, ?, ?)',
            [
                $actorId,
                $actorName,
                $action,
                $entityType,
                $entityId,
                mb_substr($details, 0, 255)
            ]
        );
    }

    // Dernières entrées du journal, la plus récente en premier
    public static function findRecent(PdoWrapper $db, int $limit = 100): array
    {
        $rows = $db->fetchAll(
            'SELECT id, actor_username, action, entity_type,
                    entity_id, details, created_at
             FROM audit_log
             ORDER BY id DESC
             LIMIT ?',
            [$limit]
        );

        return array_map(
            static function ($row): array {
                return $row->getData();
            },
            $rows
        );
    }

    public static function countAll(PdoWrapper $db): int
    {
        return (int) $db->fetchField('SELECT COUNT(*) FROM audit_log');
    }

    public static function label(string $action): string
    {
        return self::LABELS[$action] ?? $action;
    }

    public static function entityLabel(string $entityType): string
    {
        return self::ENTITY_LABELS[$entityType] ?? $entityType;
    }
}