<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Authorization;
use OpenHausakte\Core\Controller;
use OpenHausakte\Core\Csrf;
use OpenHausakte\Core\QrCodeService;
use OpenHausakte\Core\Session;
use OpenHausakte\Repositories\AssetRepository;
use OpenHausakte\Repositories\DocumentRepository;
use OpenHausakte\Repositories\EventRepository;
use OpenHausakte\Repositories\MaintenanceRepository;
use OpenHausakte\Repositories\RoomRepository;

final class AssetController extends Controller
{
    private const STATUS_LABELS = [
        'active' => 'Aktiv',
        'defective' => 'Defekt',
        'repaired' => 'Repariert',
        'replaced' => 'Ersetzt',
        'disposed' => 'Entsorgt',
        'archived' => 'Archiviert',
    ];

    public function __construct(
        private readonly AssetRepository $assets = new AssetRepository(),
        private readonly DocumentRepository $documents = new DocumentRepository(),
        private readonly EventRepository $events = new EventRepository(),
        private readonly MaintenanceRepository $maintenance = new MaintenanceRepository(),
        private readonly RoomRepository $rooms = new RoomRepository(),
        private readonly QrCodeService $qrCodes = new QrCodeService()
    ) {
    }

    public function index(): void
    {
        $user = Auth::requireLogin();
        $room = $this->roomFromQuery($user);

        if ($room === null) {
            $this->notFound();
            return;
        }

        $this->render('assets/index', [
            'title' => 'Geraete',
            'room' => $room,
            'assets' => $this->assets->allForRoom((int) $room['id']),
            'roomQr' => $this->qrData('/qr/room?token=' . rawurlencode((string) $room['qr_token']), '/qr/room/print?id=' . (int) $room['id']),
            'statusLabels' => self::STATUS_LABELS,
            'canWrite' => Authorization::canWriteObject($room, $user),
        ]);
    }

    public function show(): void
    {
        $user = Auth::requireLogin();
        $asset = $this->assetFromQuery($user);

        if ($asset === null) {
            $this->notFound();
            return;
        }

        $this->render('assets/show', [
            'title' => $asset['name'],
            'asset' => $asset,
            'documents' => $this->documents->allForAsset((int) $asset['id']),
            'documentTypeLabels' => DocumentController::DOCUMENT_TYPE_LABELS,
            'maintenanceRules' => $this->maintenance->allForAsset((int) $asset['id']),
            'maintenanceEvents' => $this->maintenance->eventsForAsset((int) $asset['id']),
            'intervalUnitLabels' => MaintenanceController::INTERVAL_UNIT_LABELS,
            'events' => $this->events->allForAsset((int) $asset['id']),
            'eventTypeLabels' => EventController::EVENT_TYPE_LABELS,
            'statusLabels' => self::STATUS_LABELS,
            'assetQr' => $this->qrData('/qr/asset?token=' . rawurlencode((string) $asset['qr_token']), '/qr/asset/print?id=' . (int) $asset['id']),
            'canWrite' => Authorization::canWriteObject($asset, $user),
        ]);
    }

    public function printView(): void
    {
        $user = Auth::requireLogin();
        $asset = $this->assetFromQuery($user);

        if ($asset === null) {
            $this->notFound();
            return;
        }

        $events = $this->events->allForAsset((int) $asset['id']);

        $this->render('assets/print', [
            'title' => 'Geraeteakte - ' . $asset['name'],
            'asset' => $asset,
            'documents' => $this->documents->allForAsset((int) $asset['id']),
            'documentTypeLabels' => DocumentController::DOCUMENT_TYPE_LABELS,
            'maintenanceRules' => $this->maintenance->allForAsset((int) $asset['id']),
            'maintenanceEvents' => $this->maintenance->allEventsForAssetChronological((int) $asset['id']),
            'intervalUnitLabels' => MaintenanceController::INTERVAL_UNIT_LABELS,
            'events' => array_reverse($events),
            'eventTypeLabels' => EventController::EVENT_TYPE_LABELS,
            'statusLabels' => self::STATUS_LABELS,
            'assetQr' => $this->qrData('/qr/asset?token=' . rawurlencode((string) $asset['qr_token']), '/qr/asset/print?id=' . (int) $asset['id']),
            'generatedAt' => date('Y-m-d H:i'),
        ]);
    }

    public function createForm(): void
    {
        $user = Auth::requireLogin();
        $room = $this->roomFromQuery($user);

        if ($room === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($room, $user)) {
            $this->forbidden();
            return;
        }

        $this->render('assets/form', [
            'title' => 'Geraet anlegen',
            'asset' => null,
            'room' => $room,
            'categories' => $this->assets->categories(),
            'statusLabels' => self::STATUS_LABELS,
            'action' => '/assets',
            'submitLabel' => 'Geraet speichern',
        ]);
    }

    public function create(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $roomId = $this->positiveInt($_POST['room_id'] ?? null);
        $room = $this->rooms->findForUser($roomId, $user);

        if ($room === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($room, $user)) {
            $this->forbidden();
            return;
        }

        $data = $this->assetData();

        if ($data['name'] === '') {
            Session::flash('danger', 'Bitte einen Geraetenamen eintragen.');
            $this->redirect('/assets/new?room_id=' . $roomId);
            return;
        }

        $assetId = $this->assets->create($roomId, $data);
        Session::flash('success', 'Geraet wurde angelegt.');
        $this->redirect('/assets/show?id=' . $assetId);
    }

    public function editForm(): void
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

        $this->render('assets/form', [
            'title' => 'Geraet bearbeiten',
            'asset' => $asset,
            'room' => ['id' => $asset['room_id'], 'name' => $asset['room_name']],
            'categories' => $this->assets->categories(),
            'statusLabels' => self::STATUS_LABELS,
            'action' => '/assets/update',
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

        $assetId = $this->positiveInt($_POST['id'] ?? null);
        $asset = $this->assets->findForUser($assetId, $user);

        if ($asset === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($asset, $user)) {
            $this->forbidden();
            return;
        }

        $data = $this->assetData();

        if ($data['name'] === '') {
            Session::flash('danger', 'Bitte einen Geraetenamen eintragen.');
            $this->redirect('/assets/edit?id=' . $assetId);
            return;
        }

        $this->assets->update($assetId, $data);
        Session::flash('success', 'Geraet wurde aktualisiert.');
        $this->redirect('/assets/show?id=' . $assetId);
    }

    public function delete(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $assetId = $this->positiveInt($_POST['id'] ?? null);
        $asset = $this->assets->findForUser($assetId, $user);

        if ($asset === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($asset, $user)) {
            $this->forbidden();
            return;
        }

        $this->assets->deactivate($assetId);
        Session::flash('success', 'Geraet wurde archiviert.');
        $this->redirect('/assets?room_id=' . (int) $asset['room_id']);
    }

    private function roomFromQuery(array $user): ?array
    {
        return $this->rooms->findForUser($this->positiveInt($_GET['room_id'] ?? null), $user);
    }

    private function assetFromQuery(array $user): ?array
    {
        return $this->assets->findForUser($this->positiveInt($_GET['id'] ?? null), $user);
    }

    private function qrData(string $relativeLink, string $printLink): array
    {
        return [
            'relativeLink' => $relativeLink,
            'printLink' => $printLink,
            'svg' => $this->qrCodes->svg($this->qrCodes->absoluteUrl($relativeLink)),
        ];
    }

    private function assetData(): array
    {
        return [
            'category_id' => $this->categoryId($_POST['category_id'] ?? null),
            'name' => trim((string) ($_POST['name'] ?? '')),
            'manufacturer' => $this->optionalString($_POST['manufacturer'] ?? null),
            'model' => $this->optionalString($_POST['model'] ?? null),
            'serial_number' => $this->optionalString($_POST['serial_number'] ?? null),
            'inventory_number' => $this->optionalString($_POST['inventory_number'] ?? null),
            'purchase_date' => $this->dateOrNull($_POST['purchase_date'] ?? null),
            'install_date' => $this->dateOrNull($_POST['install_date'] ?? null),
            'warranty_until' => $this->dateOrNull($_POST['warranty_until'] ?? null),
            'status' => $this->status($_POST['status'] ?? null),
            'condition_note' => $this->optionalString($_POST['condition_note'] ?? null),
            'notes' => $this->optionalString($_POST['notes'] ?? null),
        ];
    }

    private function categoryId(mixed $value): ?int
    {
        $categoryId = $this->positiveInt($value);

        if ($categoryId === 0) {
            return null;
        }

        foreach ($this->assets->categories() as $category) {
            if ((int) $category['id'] === $categoryId) {
                return $categoryId;
            }
        }

        return null;
    }

    private function status(mixed $value): string
    {
        $value = (string) $value;

        return array_key_exists($value, self::STATUS_LABELS) ? $value : 'active';
    }

    private function optionalString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function dateOrNull(mixed $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        return $value;
    }

    private function positiveInt(mixed $value): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $int === false ? 0 : (int) $int;
    }
}
