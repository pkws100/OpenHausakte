<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use DateInterval;
use DateTimeImmutable;
use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Authorization;
use OpenHausakte\Core\Controller;
use OpenHausakte\Core\Csrf;
use OpenHausakte\Core\Session;
use OpenHausakte\Repositories\AssetRepository;
use OpenHausakte\Repositories\MaintenanceRepository;

final class MaintenanceController extends Controller
{
    public const INTERVAL_UNIT_LABELS = [
        'days' => 'Tage',
        'weeks' => 'Wochen',
        'months' => 'Monate',
        'years' => 'Jahre',
    ];

    public function __construct(
        private readonly MaintenanceRepository $maintenance = new MaintenanceRepository(),
        private readonly AssetRepository $assets = new AssetRepository()
    ) {
    }

    public function index(): void
    {
        $user = Auth::requireLogin();
        $today = date('Y-m-d');
        $upcomingUntil = date('Y-m-d', strtotime('+30 days'));
        $currentFilter = $this->overviewFilter($_GET['filter'] ?? null);

        $this->render('maintenance/index', [
            'title' => match ($currentFilter) {
                'due' => 'Faellige Wartungen',
                'upcoming' => 'Wartungen der naechsten 30 Tage',
                'missing_rules' => 'Geraete ohne Wartungsregel',
                default => 'Wartung',
            },
            'currentFilter' => $currentFilter,
            'filterOptions' => [
                'all' => 'Alle',
                'due' => 'Faellig',
                'upcoming' => 'Naechste 30 Tage',
                'missing_rules' => 'Ohne Wartung',
            ],
            'dueMaintenance' => in_array($currentFilter, ['upcoming', 'missing_rules'], true) ? [] : $this->withCompletionPermission($this->maintenance->dueForUser($user, $today, null), $user),
            'upcomingMaintenance' => in_array($currentFilter, ['due', 'missing_rules'], true) ? [] : $this->withCompletionPermission($this->maintenance->upcomingForUser($user, $today, $upcomingUntil, null), $user),
            'laterMaintenance' => $currentFilter === 'all' ? $this->withCompletionPermission($this->maintenance->laterForUser($user, $upcomingUntil, null), $user) : [],
            'recentMaintenanceEvents' => $currentFilter === 'all' ? $this->maintenance->recentEventsForUser($user) : [],
            'assetsWithoutMaintenance' => $currentFilter === 'missing_rules' ? $this->withRuleCreationPermission($this->maintenance->assetsWithoutActiveRuleForUser($user), $user) : [],
        ]);
    }

    public function createForm(): void
    {
        $user = Auth::requireLogin();
        $asset = $this->assetFromQuery($user);

        if ($asset === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($asset, $user)) {
            $this->forbidden();
            return;
        }

        $this->render('maintenance/rule_form', [
            'title' => 'Wartungsregel anlegen',
            'asset' => $asset,
            'rule' => null,
            'intervalUnitLabels' => self::INTERVAL_UNIT_LABELS,
            'action' => '/maintenance-rules',
            'submitLabel' => 'Wartungsregel speichern',
        ]);
    }

    public function create(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $assetId = $this->positiveInt($_POST['asset_id'] ?? null);
        $asset = $this->assets->findForUser($assetId, $user);

        if ($asset === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($asset, $user)) {
            $this->forbidden();
            return;
        }

        $data = $this->ruleData();

        if (!$this->validRuleData($data)) {
            Session::flash('danger', 'Bitte Titel, Intervall und Faelligkeit korrekt eintragen.');
            $this->redirect('/maintenance-rules/new?asset_id=' . $assetId);
            return;
        }

        $this->maintenance->create($assetId, $data);
        Session::flash('success', 'Wartungsregel wurde angelegt.');
        $this->redirect('/assets/show?id=' . $assetId);
    }

    public function editForm(): void
    {
        $user = Auth::requireLogin();
        $rule = $this->ruleFromQuery($user);

        if ($rule === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($rule, $user)) {
            $this->forbidden();
            return;
        }

        $this->render('maintenance/rule_form', [
            'title' => 'Wartungsregel bearbeiten',
            'asset' => [
                'id' => $rule['asset_id'],
                'name' => $rule['asset_name'],
                'room_name' => $rule['room_name'],
                'object_name' => $rule['object_name'],
            ],
            'rule' => $rule,
            'intervalUnitLabels' => self::INTERVAL_UNIT_LABELS,
            'action' => '/maintenance-rules/update',
            'submitLabel' => 'Aenderungen speichern',
        ]);
    }

    public function completeForm(): void
    {
        $user = Auth::requireLogin();
        $rule = $this->ruleFromQuery($user);

        if ($rule === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($rule, $user)) {
            $this->forbidden();
            return;
        }

        $this->render('maintenance/complete_form', [
            'title' => 'Wartung erledigen',
            'rule' => $rule,
            'asset' => [
                'id' => $rule['asset_id'],
                'name' => $rule['asset_name'],
                'room_name' => $rule['room_name'],
                'object_name' => $rule['object_name'],
            ],
            'doneAt' => date('Y-m-d'),
            'defaultTitle' => 'Wartung: ' . $rule['title'],
        ]);
    }

    public function update(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $ruleId = $this->positiveInt($_POST['id'] ?? null);
        $rule = $this->maintenance->findForUser($ruleId, $user);

        if ($rule === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($rule, $user)) {
            $this->forbidden();
            return;
        }

        $data = $this->ruleData();

        if (!$this->validRuleData($data)) {
            Session::flash('danger', 'Bitte Titel, Intervall und Faelligkeit korrekt eintragen.');
            $this->redirect('/maintenance-rules/edit?id=' . $ruleId);
            return;
        }

        $this->maintenance->update($ruleId, $data);
        Session::flash('success', 'Wartungsregel wurde aktualisiert.');
        $this->redirect('/assets/show?id=' . (int) $rule['asset_id']);
    }

    public function complete(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $ruleId = $this->positiveInt($_POST['id'] ?? null);
        $rule = $this->maintenance->findForUser($ruleId, $user);

        if ($rule === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($rule, $user)) {
            $this->forbidden();
            return;
        }

        $data = $this->completionData();

        if ($data['done_at'] === null || $data['title'] === '') {
            Session::flash('danger', 'Bitte Datum und Titel eintragen.');
            $this->redirect('/maintenance-rules/complete?id=' . $ruleId);
            return;
        }

        if ($data['cost_amount'] === false) {
            Session::flash('danger', 'Bitte Kosten als Zahl eintragen oder leer lassen.');
            $this->redirect('/maintenance-rules/complete?id=' . $ruleId);
            return;
        }

        $nextDueAt = $this->addInterval(
            $data['done_at'],
            (int) $rule['interval_value'],
            (string) $rule['interval_unit']
        );

        $this->maintenance->completeRule($ruleId, $rule, (int) $user['id'], $data, $nextDueAt);
        Session::flash('success', 'Wartung wurde als erledigt gespeichert.');
        $this->redirect('/assets/show?id=' . (int) $rule['asset_id']);
    }

    public function delete(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $ruleId = $this->positiveInt($_POST['id'] ?? null);
        $rule = $this->maintenance->findForUser($ruleId, $user);

        if ($rule === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($rule, $user)) {
            $this->forbidden();
            return;
        }

        $this->maintenance->deactivate($ruleId);
        Session::flash('success', 'Wartungsregel wurde archiviert.');
        $this->redirect('/assets/show?id=' . (int) $rule['asset_id']);
    }

    private function assetFromQuery(array $user): ?array
    {
        return $this->assets->findForUser($this->positiveInt($_GET['asset_id'] ?? null), $user);
    }

    private function withCompletionPermission(array $rules, array $user): array
    {
        return array_map(
            static fn (array $rule): array => [
                ...$rule,
                'can_complete' => Authorization::canWriteObject($rule, $user),
            ],
            $rules
        );
    }

    private function overviewFilter(mixed $value): string
    {
        $filter = is_string($value) ? strtolower($value) : 'all';

        return in_array($filter, ['all', 'due', 'upcoming', 'missing_rules'], true) ? $filter : 'all';
    }

    private function withRuleCreationPermission(array $assets, array $user): array
    {
        return array_map(
            static fn (array $asset): array => [
                ...$asset,
                'can_create_rule' => Authorization::canWriteObject($asset, $user),
            ],
            $assets
        );
    }

    private function ruleFromQuery(array $user): ?array
    {
        return $this->maintenance->findForUser($this->positiveInt($_GET['id'] ?? null), $user);
    }

    private function ruleData(): array
    {
        $intervalValue = $this->positiveInt($_POST['interval_value'] ?? null);
        $intervalUnit = $this->intervalUnit($_POST['interval_unit'] ?? null);
        $lastDoneAt = $this->dateOrNull($_POST['last_done_at'] ?? null);
        $manualNextDueAt = $this->dateOrNull($_POST['next_due_at'] ?? null);

        return [
            'title' => trim((string) ($_POST['title'] ?? '')),
            'description' => $this->optionalString($_POST['description'] ?? null),
            'interval_value' => $intervalValue,
            'interval_unit' => $intervalUnit,
            'last_done_at' => $lastDoneAt,
            'next_due_at' => $this->nextDueAt($lastDoneAt, $manualNextDueAt, $intervalValue, $intervalUnit),
        ];
    }

    private function completionData(): array
    {
        return [
            'done_at' => $this->dateOrNull($_POST['done_at'] ?? null),
            'title' => trim((string) ($_POST['title'] ?? '')),
            'note' => $this->optionalString($_POST['note'] ?? null),
            'cost_amount' => $this->costAmount($_POST['cost_amount'] ?? null),
        ];
    }

    private function validRuleData(array $data): bool
    {
        return $data['title'] !== ''
            && $data['interval_value'] > 0
            && array_key_exists($data['interval_unit'], self::INTERVAL_UNIT_LABELS)
            && $data['next_due_at'] !== null;
    }

    private function nextDueAt(?string $lastDoneAt, ?string $manualNextDueAt, int $intervalValue, string $intervalUnit): ?string
    {
        if ($intervalValue <= 0 || !array_key_exists($intervalUnit, self::INTERVAL_UNIT_LABELS)) {
            return null;
        }

        if ($lastDoneAt !== null) {
            return $this->addInterval($lastDoneAt, $intervalValue, $intervalUnit);
        }

        if ($manualNextDueAt !== null) {
            return $manualNextDueAt;
        }

        return $this->addInterval(date('Y-m-d'), $intervalValue, $intervalUnit);
    }

    private function addInterval(string $date, int $intervalValue, string $intervalUnit): string
    {
        $dateTime = new DateTimeImmutable($date);
        $spec = match ($intervalUnit) {
            'days' => 'P' . $intervalValue . 'D',
            'weeks' => 'P' . $intervalValue . 'W',
            'months' => 'P' . $intervalValue . 'M',
            'years' => 'P' . $intervalValue . 'Y',
            default => 'P0D',
        };

        return $dateTime->add(new DateInterval($spec))->format('Y-m-d');
    }

    private function intervalUnit(mixed $value): string
    {
        $value = (string) $value;

        return array_key_exists($value, self::INTERVAL_UNIT_LABELS) ? $value : 'months';
    }

    private function dateOrNull(mixed $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        return $value;
    }

    private function optionalString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function costAmount(mixed $value): string|false|null
    {
        $value = str_replace(',', '.', trim((string) $value));

        if ($value === '') {
            return null;
        }

        if (!preg_match('/^\d+(\.\d{1,2})?$/', $value)) {
            return false;
        }

        return number_format((float) $value, 2, '.', '');
    }

    private function positiveInt(mixed $value): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $int === false ? 0 : (int) $int;
    }
}
