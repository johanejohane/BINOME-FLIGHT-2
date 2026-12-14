<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Order;
use app\models\User;
use app\utils\ErrorPage;
use app\utils\LineChart;
use app\utils\ListQuery;
use app\utils\Money;
use DateTimeImmutable;
use flight\database\PdoWrapper;
use Flight;

final class DashboardController
{
    private const DEFAULT_PERIOD = '30d';

    // Durée maximale d'une période personnalisée (en jours)
    private const MAX_DAYS = 366;

    private const PERIODS = [
        'today' => 'Aujourd’hui',
        '7d' => '7 derniers jours',
        '30d' => '30 derniers jours',
        '90d' => '90 derniers jours',
        'year' => 'Depuis le 1er janvier',
        'custom' => 'Période personnalisée',
    ];

    private PdoWrapper $db;

    public function __construct(PdoWrapper $db)
    {
        $this->db = $db;
    }

    public function index(): void
    {
        $user = User::findById($this->db, (int) ($_SESSION['user']['id'] ?? 0));

        if ($user === null) {
            ErrorPage::halt(403, 'Accès interdit.');
            return;
        }

        $isStaff = in_array($user['role'], ['manager', 'admin'], true);

        // Même périmètre que les listes : un utilisateur simple ne voit que ses commandes.
        $scope = $isStaff ? null : (int) $user['id'];

        // Les dates de la base (created_at) sont en UTC, comme le fuseau configuré dans config.php.
        $today = date('Y-m-d');
        $period = $this->resolvePeriod($today);

        $from = $period['from'];
        $to = $period['to'];

        /*
         * Tous les chiffres viennent des mêmes fonctions que les listes de commandes
         * (Order::countAll, Order::sumTotal, même clause WHERE) : le tableau de bord
         * et les listes ne peuvent pas donner des totaux différents.
         */

        // Commandes du jour : état d'aujourd'hui, indépendant de la période choisie
        $todayCount = Order::countAll($this->db, $scope, [
            'date_from' => $today,
            'date_to' => $today,
        ]);

        // Commandes en attente : validées mais pas encore livrées, à ce jour (toutes dates)
        $pendingCount = Order::countAll($this->db, $scope, ['status' => 'validated']);

        // Nombre et montant par statut sur la période
        $summary = Order::summaryByStatus($this->db, $scope, [
            'date_from' => $from,
            'date_to' => $to,
        ]);

        $revenueCents = 0;
        foreach (Order::REVENUE_STATUSES as $status) {
            $revenueCents += $summary[$status]['total_cents'];
        }

        $ordersInPeriod = 0;
        foreach ($summary as $line) {
            $ordersInPeriod += $line['orders'];
        }

        $totalCents = 0;
        foreach ($summary as $line) {
            $totalCents += $line['total_cents'];
        }

        // Évolution du chiffre d'affaires : jour, semaine ou mois selon la durée
        $days = $this->daysBetween($from, $to);
        $granularity = $days <= 31 ? 'day' : ($days <= 183 ? 'week' : 'month');

        $series = $this->fillBuckets(
            $from,
            $to,
            $granularity,
            Order::revenueSeries($this->db, $scope, $from, $to, $granularity)
        );

        $chart = null;

        if ($revenueCents > 0) {
            $chart = LineChart::render(
                array_column($series, 'short'),
                array_column($series, 'revenue_cents'),
                'Chiffre d’affaires ' . $this->granularityLabel($granularity),
                'Courbe du chiffre d’affaires des commandes validées et livrées, du '
                    . $this->formatDate($from) . ' au ' . $this->formatDate($to)
                    . '. Total : ' . Money::format($revenueCents) . '.'
            );
        }

        Flight::render('dashboard', [
            'isStaff' => $isStaff,
            'periods' => self::PERIODS,
            'period' => $period,
            'today' => $today,
            'todayCount' => $todayCount,
            'pendingCount' => $pendingCount,
            'summary' => $summary,
            'statuses' => Order::STATUS_LABELS,
            'revenueStatuses' => Order::REVENUE_STATUSES,
            'revenueCents' => $revenueCents,
            'ordersInPeriod' => $ordersInPeriod,
            'totalCents' => $totalCents,
            'granularityLabel' => $this->granularityLabel($granularity),
            'series' => $series,
            'chart' => $chart,
        ]);
    }

    /**
     * Période demandée dans l'adresse (?period=30d, ou ?period=custom&date_from=...&date_to=...).
     * Une période invalide ne bloque pas la page : message d'erreur et période par défaut.
     *
     * @return array{selected: string, label: string, from: string, to: string, typed_from: string|null, typed_to: string|null, error: string|null}
     */
    private function resolvePeriod(string $today): array
    {
        $query = Flight::request()->query;

        $selected = ListQuery::oneOf($query->period, array_keys(self::PERIODS));
        if ($selected === '') {
            $selected = self::DEFAULT_PERIOD;
        }

        $typedFrom = ListQuery::date($query->date_from);
        $typedTo = ListQuery::date($query->date_to);
        $error = null;
        $effective = $selected;

        if ($selected === 'custom') {
            if ($typedFrom === null || $typedTo === null) {
                $error = 'Renseignez la date de début et la date de fin de la période personnalisée.';
            } elseif ($typedFrom > $typedTo) {
                $error = 'La date de début doit être antérieure ou égale à la date de fin.';
            } elseif ($this->daysBetween($typedFrom, $typedTo) > self::MAX_DAYS) {
                $error = 'La période ne peut pas dépasser ' . self::MAX_DAYS . ' jours.';
            } else {
                return [
                    'selected' => 'custom',
                    'label' => self::PERIODS['custom'],
                    'from' => $typedFrom,
                    'to' => $typedTo,
                    'typed_from' => $typedFrom,
                    'typed_to' => $typedTo,
                    'error' => null,
                ];
            }

            // Période personnalisée incorrecte : on affiche la période par défaut
            $effective = self::DEFAULT_PERIOD;
        }

        $todayDate = new DateTimeImmutable($today);

        switch ($effective) {
            case 'today':
                $from = $today;
                break;
            case '7d':
                $from = $todayDate->modify('-6 days')->format('Y-m-d');
                break;
            case '90d':
                $from = $todayDate->modify('-89 days')->format('Y-m-d');
                break;
            case 'year':
                $from = $todayDate->format('Y') . '-01-01';
                break;
            default: // 30d
                $from = $todayDate->modify('-29 days')->format('Y-m-d');
                break;
        }

        return [
            'selected' => $selected,
            'label' => self::PERIODS[$effective] ?? self::PERIODS[self::DEFAULT_PERIOD],
            'from' => $from,
            'to' => $today,
            'typed_from' => $typedFrom,
            'typed_to' => $typedTo,
            'error' => $error,
        ];
    }

    // Nombre de jours d'une période, bornes comprises.
    private function daysBetween(string $from, string $to): int
    {
        return (int) (new DateTimeImmutable($from))
            ->diff(new DateTimeImmutable($to))
            ->days + 1;
    }

    private function formatDate(string $iso): string
    {
        return (new DateTimeImmutable($iso))->format('d/m/Y');
    }

    private function granularityLabel(string $granularity): string
    {
        if ($granularity === 'day') {
            return 'par jour';
        }

        if ($granularity === 'week') {
            return 'par semaine';
        }

        return 'par mois';
    }

    /**
     * Ajoute les périodes sans commande (à zéro) pour que la courbe n'ait pas de trou.
     *
     * @param  array<string, array{orders: int, revenue_cents: int}> $found
     * @return array<int, array{key: string, short: string, label: string, orders: int, revenue_cents: int}>
     */
    private function fillBuckets(
        string $from,
        string $to,
        string $granularity,
        array $found
    ): array {
        $start = new DateTimeImmutable($from);
        $end = new DateTimeImmutable($to);
        $buckets = [];

        if ($granularity === 'day') {
            for ($d = $start; $d <= $end; $d = $d->modify('+1 day')) {
                $buckets[] = [
                    'key' => $d->format('Y-m-d'),
                    'short' => $d->format('d/m'),
                    'label' => $d->format('d/m/Y'),
                ];
            }
        } elseif ($granularity === 'week') {
            // Les semaines commencent le lundi (comme la requête SQL)
            $d = $start->modify('-' . ((int) $start->format('N') - 1) . ' days');

            for (; $d <= $end; $d = $d->modify('+7 days')) {
                $buckets[] = [
                    'key' => $d->format('Y-m-d'),
                    'short' => $d->format('d/m'),
                    'label' => 'Semaine du ' . $d->format('d/m/Y'),
                ];
            }
        } else {
            $d = $start->modify('first day of this month');

            for (; $d <= $end; $d = $d->modify('first day of next month')) {
                $buckets[] = [
                    'key' => $d->format('Y-m'),
                    'short' => $d->format('m/Y'),
                    'label' => $d->format('m/Y'),
                ];
            }
        }

        $result = [];

        foreach ($buckets as $bucket) {
            $values = $found[$bucket['key']] ?? ['orders' => 0, 'revenue_cents' => 0];

            $result[] = [
                'key' => $bucket['key'],
                'short' => $bucket['short'],
                'label' => $bucket['label'],
                'orders' => $values['orders'],
                'revenue_cents' => $values['revenue_cents'],
            ];
        }

        return $result;
    }
}