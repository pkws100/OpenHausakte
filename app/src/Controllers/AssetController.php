<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Authorization;
use OpenHausakte\Core\Controller;
use OpenHausakte\Core\Csrf;
use OpenHausakte\Core\QrCodeService;
use OpenHausakte\Core\Session;
use OpenHausakte\Core\UploadManager;
use OpenHausakte\Repositories\AssetRepository;
use OpenHausakte\Repositories\DocumentRepository;
use OpenHausakte\Repositories\EventRepository;
use OpenHausakte\Repositories\MaintenanceRepository;
use OpenHausakte\Repositories\ObjectRepository;
use OpenHausakte\Repositories\RoomRepository;
use OpenHausakte\Services\ImageThumbnailService;
use RuntimeException;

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

    private const EDITABLE_STATUS_LABELS = [
        'active' => 'Aktiv',
        'defective' => 'Defekt',
        'repaired' => 'Repariert',
        'replaced' => 'Ersetzt',
        'disposed' => 'Entsorgt',
    ];

    public function __construct(
        private readonly AssetRepository $assets = new AssetRepository(),
        private readonly DocumentRepository $documents = new DocumentRepository(),
        private readonly EventRepository $events = new EventRepository(),
        private readonly MaintenanceRepository $maintenance = new MaintenanceRepository(),
        private readonly ObjectRepository $objects = new ObjectRepository(),
        private readonly RoomRepository $rooms = new RoomRepository(),
        private readonly QrCodeService $qrCodes = new QrCodeService(),
        private readonly UploadManager $uploadManager = new UploadManager(),
        private readonly ImageThumbnailService $imageThumbnails = new ImageThumbnailService()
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
            'assets' => $this->assets->allForRoomWithNextMaintenance((int) $room['id']),
            'documents' => $this->documents->allForRoom((int) $room['id']),
            'documentTypeLabels' => DocumentController::DOCUMENT_TYPE_LABELS,
            'roomQr' => $this->qrData('/qr/room?token=' . rawurlencode((string) $room['qr_token']), '/qr/room/print?id=' . (int) $room['id']),
            'statusLabels' => self::STATUS_LABELS,
            'canWrite' => Authorization::canWriteObject($room, $user),
        ]);
    }

    public function overview(): void
    {
        $user = Auth::requireLogin();
        $hasObjectFilter = array_key_exists('object_id', $_GET);
        $objectId = $hasObjectFilter ? $this->positiveInt($_GET['object_id'] ?? null) : 0;
        $object = null;
        $assets = [];

        if ($hasObjectFilter && $objectId === 0) {
            $this->notFound();
            return;
        }

        if ($hasObjectFilter) {
            $object = $this->objects->findForUser($objectId, $user);

            if ($object === null) {
                $this->notFound();
                return;
            }

            $assets = $this->assets->allForObjectWithNextMaintenance($objectId, $user);
        } else {
            $assets = $this->assets->allForUserWithNextMaintenance($user);
        }

        $this->render('assets/overview', [
            'title' => $object === null ? 'Alle Geraete' : 'Geraeteliste - ' . $object['name'],
            'overviewObject' => $object,
            'assets' => $assets,
            'statusLabels' => self::STATUS_LABELS,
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
            'statusLabels' => self::EDITABLE_STATUS_LABELS,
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

        $photos = $this->validatedPhotoUploads('/assets/new?room_id=' . $roomId);

        if ($photos === false) {
            return;
        }

        $assetId = $this->assets->create($roomId, $data);
        $this->events->createAutomatic($assetId, (int) $user['id'], 'created', 'Geraet angelegt');

        try {
            $this->storePhotoUploads($assetId, $photos, []);
        } catch (\RuntimeException $exception) {
            Session::flash('danger', 'Geraet wurde ohne Foto angelegt: ' . $exception->getMessage());
            $this->redirect('/assets/edit?id=' . $assetId);
            return;
        }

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
            'statusLabels' => self::EDITABLE_STATUS_LABELS,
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

        $photos = $this->validatedPhotoUploads('/assets/edit?id=' . $assetId);

        if ($photos === false) {
            return;
        }

        $changedFields = $this->changedAssetFields($asset, $data);

        $this->assets->update($assetId, $data);

        try {
            $storedPhotos = $this->storePhotoUploads($assetId, $photos, $asset);
        } catch (\RuntimeException $exception) {
            Session::flash('danger', $exception->getMessage());
            $this->redirect('/assets/edit?id=' . $assetId);
            return;
        }

        if ($changedFields !== [] || $storedPhotos !== []) {
            $description = $changedFields === []
                ? 'Fotos aktualisiert.'
                : 'Geaendert: ' . implode(', ', $changedFields) . ($storedPhotos === [] ? '' : '; Fotos aktualisiert.');
            $this->events->createAutomatic($assetId, (int) $user['id'], 'updated', 'Geraet aktualisiert', $description);
        }

        Session::flash('success', 'Geraet wurde aktualisiert.');
        $this->redirect('/assets/show?id=' . $assetId);
    }

    public function photo(): void
    {
        $user = Auth::requireLogin();
        $asset = $this->assetFromQuery($user);

        if ($asset === null) {
            $this->notFound();
            return;
        }

        $type = (string) ($_GET['type'] ?? 'main');
        $storagePath = match ($type) {
            'main' => $asset['main_photo_path'] ?? null,
            'nameplate' => $asset['nameplate_photo_path'] ?? null,
            default => null,
        };

        if (!is_string($storagePath) || $storagePath === '') {
            $this->notFound();
            return;
        }

        try {
            $path = (($_GET['variant'] ?? '') === 'thumb')
                ? $this->imageThumbnails->thumbnailFor($storagePath, 'assets-' . $type, (int) $asset['id'])
                : $this->uploadManager->absolutePath($storagePath);
        } catch (RuntimeException) {
            $this->notFound();
            return;
        }

        if (!is_file($path)) {
            $this->notFound();
            return;
        }

        header('Content-Type: image/jpeg');
        header('Content-Length: ' . (string) filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: inline');
        header_remove('Expires');
        header_remove('Pragma');
        header_remove('Cache-Control');
        header('Cache-Control: private, no-store, max-age=0, must-revalidate');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
            return;
        }

        readfile($path);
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

    private function validatedPhotoUploads(string $redirectTo): array|false
    {
        $photos = [];

        foreach (['main_photo' => 'main', 'nameplate_photo' => 'nameplate'] as $field => $type) {
            $file = $_FILES[$field] ?? [];

            if (!$this->uploadManager->hasUploadedFile($file)) {
                continue;
            }

            try {
                $photos[$type] = $this->uploadManager->validateAssetPhoto($file);
            } catch (\RuntimeException $exception) {
                Session::flash('danger', $exception->getMessage());
                $this->redirect($redirectTo);
                return false;
            }
        }

        return $photos;
    }

    private function storePhotoUploads(int $assetId, array $photos, array $previousAsset): array
    {
        $stored = [];

        foreach ($photos as $type => $metadata) {
            $photoData = $this->uploadManager->storeValidatedAssetPhoto($metadata, $assetId, (string) $type);
            $column = $type === 'nameplate' ? 'nameplate_photo_path' : 'main_photo_path';
            $this->assets->updatePhotoPath($assetId, $column, (string) $photoData['storage_path']);
            $this->removeStoredFile($previousAsset[$column] ?? null);
            $stored[] = (string) $type;
        }

        return $stored;
    }

    private function removeStoredFile(mixed $storagePath): void
    {
        if (!is_string($storagePath) || $storagePath === '') {
            return;
        }

        $path = $this->uploadManager->absolutePath($storagePath);

        if (is_file($path)) {
            @unlink($path);
        }
    }

    private function changedAssetFields(array $asset, array $data): array
    {
        $labels = [
            'category_id' => 'Kategorie',
            'name' => 'Name',
            'manufacturer' => 'Hersteller',
            'model' => 'Modell',
            'serial_number' => 'Seriennummer',
            'inventory_number' => 'Inventarnummer',
            'purchase_date' => 'Kaufdatum',
            'install_date' => 'Installationsdatum',
            'warranty_until' => 'Garantie',
            'status' => 'Status',
            'condition_note' => 'Zustand',
            'notes' => 'Notizen',
        ];
        $changed = [];

        foreach ($labels as $field => $label) {
            $oldValue = $asset[$field] ?? null;
            $newValue = $data[$field] ?? null;

            if ((string) ($oldValue ?? '') !== (string) ($newValue ?? '')) {
                $changed[] = $label;
            }
        }

        return $changed;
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

        return array_key_exists($value, self::EDITABLE_STATUS_LABELS) ? $value : 'active';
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
