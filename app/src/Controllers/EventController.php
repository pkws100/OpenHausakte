<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Authorization;
use OpenHausakte\Core\Controller;
use OpenHausakte\Core\Csrf;
use OpenHausakte\Core\Session;
use OpenHausakte\Repositories\AssetRepository;
use OpenHausakte\Repositories\EventRepository;

final class EventController extends Controller
{
    public const EVENT_TYPE_LABELS = [
        'created' => 'Angelegt',
        'updated' => 'Geaendert',
        'document' => 'Dokument',
        'purchased' => 'Gekauft',
        'installed' => 'Installiert',
        'maintenance' => 'Wartung',
        'defect' => 'Defekt',
        'repair' => 'Reparatur',
        'replaced' => 'Ersetzt',
        'note' => 'Notiz',
    ];

    public function __construct(
        private readonly EventRepository $events = new EventRepository(),
        private readonly AssetRepository $assets = new AssetRepository()
    ) {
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

        $this->render('asset_events/form', [
            'title' => 'Ereignis anlegen',
            'asset' => $asset,
            'event' => null,
            'eventTypeLabels' => self::EVENT_TYPE_LABELS,
            'action' => '/asset-events',
            'submitLabel' => 'Ereignis speichern',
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

        $data = $this->eventData();

        if ($data['title'] === '' || $data['event_date'] === null) {
            Session::flash('danger', 'Bitte Titel und Datum eintragen.');
            $this->redirect('/asset-events/new?asset_id=' . $assetId);
            return;
        }

        if ($data['cost_amount'] === false) {
            Session::flash('danger', 'Bitte Kosten als Zahl eintragen oder leer lassen.');
            $this->redirect('/asset-events/new?asset_id=' . $assetId);
            return;
        }

        $this->events->create($assetId, (int) $user['id'], $data);
        Session::flash('success', 'Ereignis wurde angelegt.');
        $this->redirect('/assets/show?id=' . $assetId);
    }

    public function editForm(): void
    {
        $user = Auth::requireLogin();
        $event = $this->eventFromQuery($user);

        if ($event === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($event, $user)) {
            $this->forbidden();
            return;
        }

        $this->render('asset_events/form', [
            'title' => 'Ereignis bearbeiten',
            'asset' => [
                'id' => $event['asset_id'],
                'name' => $event['asset_name'],
                'room_name' => $event['room_name'],
                'object_name' => $event['object_name'],
            ],
            'event' => $event,
            'eventTypeLabels' => self::EVENT_TYPE_LABELS,
            'action' => '/asset-events/update',
            'submitLabel' => 'Aenderungen speichern',
        ]);
    }

    public function update(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $eventId = $this->positiveInt($_POST['id'] ?? null);
        $event = $this->events->findForUser($eventId, $user);

        if ($event === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($event, $user)) {
            $this->forbidden();
            return;
        }

        $data = $this->eventData();

        if ($data['title'] === '' || $data['event_date'] === null) {
            Session::flash('danger', 'Bitte Titel und Datum eintragen.');
            $this->redirect('/asset-events/edit?id=' . $eventId);
            return;
        }

        if ($data['cost_amount'] === false) {
            Session::flash('danger', 'Bitte Kosten als Zahl eintragen oder leer lassen.');
            $this->redirect('/asset-events/edit?id=' . $eventId);
            return;
        }

        $this->events->update($eventId, $data);
        Session::flash('success', 'Ereignis wurde aktualisiert.');
        $this->redirect('/assets/show?id=' . (int) $event['asset_id']);
    }

    public function delete(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $eventId = $this->positiveInt($_POST['id'] ?? null);
        $event = $this->events->findForUser($eventId, $user);

        if ($event === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($event, $user)) {
            $this->forbidden();
            return;
        }

        $this->events->deactivate($eventId);
        Session::flash('success', 'Ereignis wurde archiviert.');
        $this->redirect('/assets/show?id=' . (int) $event['asset_id']);
    }

    private function assetFromQuery(array $user): ?array
    {
        return $this->assets->findForUser($this->positiveInt($_GET['asset_id'] ?? null), $user);
    }

    private function eventFromQuery(array $user): ?array
    {
        return $this->events->findForUser($this->positiveInt($_GET['id'] ?? null), $user);
    }

    private function eventData(): array
    {
        return [
            'event_type' => $this->eventType($_POST['event_type'] ?? null),
            'event_date' => $this->dateOrNull($_POST['event_date'] ?? null),
            'title' => trim((string) ($_POST['title'] ?? '')),
            'description' => $this->optionalString($_POST['description'] ?? null),
            'cost_amount' => $this->costAmount($_POST['cost_amount'] ?? null),
        ];
    }

    private function eventType(mixed $value): string
    {
        $value = (string) $value;

        return array_key_exists($value, self::EVENT_TYPE_LABELS) ? $value : 'note';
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
