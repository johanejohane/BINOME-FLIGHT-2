<?php

declare(strict_types=1);

namespace app\controllers;
use app\api\Reponse;
use app\models\AuditLog;
use flight\database\PdoWrapper;
use Flight;

// Journal des actions sensibles : lecture seule, réservé aux administrateurs (voir routes.php).
final class AuditController
{
    private const LIMIT = 100;

    private PdoWrapper $db;

    public function __construct(PdoWrapper $db)
    {
        $this->db = $db;
    }

    public function index(): void
    {
        Flight::render('audit', [
            'entries' => AuditLog::findRecent($this->db, self::LIMIT),
            'total' => AuditLog::countAll($this->db),
            'limit' => self::LIMIT,
        ]);
    }
}