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
use OpenHausakte\Repositories\MaintenanceRepository;
use OpenHausakte\Repositories\ObjectRepository;
use OpenHausakte\Repositories\RoomRepository;
use OpenHausakte\Services\ImageThumbnailService;
use RuntimeException;

final class RoomController extends Controller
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
        private readonly ObjectRepository $objects = new ObjectRepository(),
        private readonly RoomRepository $rooms = new RoomRepository(),
        private readonly AssetRepository $assets = new AssetRepository(),
        private readonly DocumentRepository $documents = new DocumentRepository(),
        private readonly MaintenanceRepository $maintenance = new MaintenanceRepository(),
        private readonly QrCodeService $qrCodes = new QrCodeService(),
        private readonly UploadManager $uploadManager = new UploadManager(),
        private readonly ImageThumbnailService $imageThumbnails = new ImageThumbnailService()
    ) {
    }

    public function index(): void
    {
        $user = Auth::requireLogin();
        $object = $this->objectFromQuery($user);
        $roomSort = $this->roomSortDirection($_GET['rooms_sort'] ?? null);

        if ($object === null) {
            $this->notFound();
            return;
        }

        $this->render('rooms/index', [
            'title' => 'Raeume',
            'object' => $object,
            'rooms' => $this->rooms->allForObject((int) $object['id'], $roomSort),
            'currentRoomSort' => $roomSort,
            'roomSortOptions' => [
                'asc' => 'Nummer aufsteigend',
                'desc' => 'Nummer absteigend',
            ],
            'canWrite' => Authorization::canWriteObject($object, $user),
        ]);
    }

    public function overview(): void
    {
        $user = Auth::requireLogin();

        $this->render('rooms/overview', [
            'title' => 'Alle Raeume',
            'rooms' => $this->rooms->allForUser($user),
        ]);
    }

    public function printView(): void
    {
        $user = Auth::requireLogin();
        $room = $this->roomFromQuery($user);

        if ($room === null) {
            $this->notFound();
            return;
        }

        $today = date('Y-m-d');
        $upcomingUntil = date('Y-m-d', strtotime('+30 days'));

        $this->render('rooms/print', [
            'title' => 'Raumakte - ' . $room['name'],
            'room' => $room,
            'assets' => $this->assets->allForRoomWithNextMaintenance((int) $room['id']),
            'documents' => $this->documents->allForRoom((int) $room['id']),
            'documentTypeLabels' => DocumentController::DOCUMENT_TYPE_LABELS,
            'dueMaintenance' => $this->maintenance->dueForRoom((int) $room['id'], $today),
            'upcomingMaintenance' => $this->maintenance->upcomingForRoom((int) $room['id'], $today, $upcomingUntil),
            'statusLabels' => self::STATUS_LABELS,
            'roomQr' => $this->qrData('/qr/room?token=' . rawurlencode((string) $room['qr_token']), '/qr/room/print?id=' . (int) $room['id']),
            'generatedAt' => date('Y-m-d H:i'),
        ]);
    }

    public function createForm(): void
    {
        $user = Auth::requireLogin();
        $object = $this->objectFromQuery($user);

        if ($object === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($object, $user)) {
            $this->forbidden();
            return;
        }

        $this->render('rooms/form', [
            'title' => 'Raum anlegen',
            'object' => $object,
            'room' => null,
            'action' => '/rooms',
            'submitLabel' => 'Raum speichern',
        ]);
    }

    public function create(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $objectId = $this->positiveInt($_POST['object_id'] ?? null);
        $object = $this->objects->findForUser($objectId, $user);

        if ($object === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($object, $user)) {
            $this->forbidden();
            return;
        }

        $data = $this->roomData();

        if ($data['name'] === '') {
            Session::flash('danger', 'Bitte einen Raumnamen eintragen.');
            $this->redirect('/rooms/new?object_id=' . $objectId);
            return;
        }

        $photo = $this->validatedRoomPhoto('/rooms/new?object_id=' . $objectId);

        if ($photo === false) {
            return;
        }

        $roomId = $this->rooms->create($objectId, $data);

        if (is_array($photo)) {
            try {
                $photoData = $this->uploadManager->storeValidatedRoomPhoto($photo, $roomId);
                $this->rooms->updatePhotoPath($roomId, (string) $photoData['storage_path']);
            } catch (\RuntimeException $exception) {
                Session::flash('danger', 'Raum wurde ohne Foto angelegt: ' . $exception->getMessage());
                $this->redirect('/rooms/edit?id=' . $roomId);
                return;
            }
        }

        Session::flash('success', 'Raum wurde angelegt.');
        $this->redirect('/rooms?object_id=' . $objectId);
    }

    public function editForm(): void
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

        $this->render('rooms/form', [
            'title' => 'Raum bearbeiten',
            'object' => ['id' => $room['object_id'], 'name' => $room['object_name']],
            'room' => $room,
            'action' => '/rooms/update',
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

        $roomId = $this->positiveInt($_POST['id'] ?? null);
        $room = $this->rooms->findForUser($roomId, $user);

        if ($room === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($room, $user)) {
            $this->forbidden();
            return;
        }

        $data = $this->roomData();

        if ($data['name'] === '') {
            Session::flash('danger', 'Bitte einen Raumnamen eintragen.');
            $this->redirect('/rooms/edit?id=' . $roomId);
            return;
        }

        $photo = $this->validatedRoomPhoto('/rooms/edit?id=' . $roomId);

        if ($photo === false) {
            return;
        }

        $this->rooms->update($roomId, $data);

        if (is_array($photo)) {
            try {
                $photoData = $this->uploadManager->storeValidatedRoomPhoto($photo, $roomId);
                $this->rooms->updatePhotoPath($roomId, (string) $photoData['storage_path']);
                $this->removeStoredFile($room['photo_path'] ?? null);
            } catch (\RuntimeException $exception) {
                Session::flash('danger', $exception->getMessage());
                $this->redirect('/rooms/edit?id=' . $roomId);
                return;
            }
        }

        Session::flash('success', 'Raum wurde aktualisiert.');
        $this->redirect('/rooms?object_id=' . (int) $room['object_id']);
    }

    public function photo(): void
    {
        $user = Auth::requireLogin();
        $room = $this->roomFromQuery($user);

        if ($room === null || empty($room['photo_path'])) {
            $this->notFound();
            return;
        }

        try {
            $path = (($_GET['variant'] ?? '') === 'thumb')
                ? $this->imageThumbnails->thumbnailFor((string) $room['photo_path'], 'rooms', (int) $room['id'])
                : $this->uploadManager->absolutePath((string) $room['photo_path']);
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

        $roomId = $this->positiveInt($_POST['id'] ?? null);
        $room = $this->rooms->findForUser($roomId, $user);

        if ($room === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($room, $user)) {
            $this->forbidden();
            return;
        }

        $this->rooms->deactivate($roomId);
        Session::flash('success', 'Raum wurde archiviert.');
        $this->redirect('/rooms?object_id=' . (int) $room['object_id']);
    }

    private function objectFromQuery(array $user): ?array
    {
        return $this->objects->findForUser($this->positiveInt($_GET['object_id'] ?? null), $user);
    }

    private function roomFromQuery(array $user): ?array
    {
        return $this->rooms->findForUser($this->positiveInt($_GET['id'] ?? null), $user);
    }

    private function roomSortDirection(mixed $value): string
    {
        $sort = is_string($value) ? strtolower($value) : 'asc';

        return in_array($sort, ['asc', 'desc'], true) ? $sort : 'asc';
    }

    private function qrData(string $relativeLink, string $printLink): array
    {
        return [
            'relativeLink' => $relativeLink,
            'printLink' => $printLink,
            'svg' => $this->qrCodes->svg($this->qrCodes->absoluteUrl($relativeLink)),
        ];
    }

    private function roomData(): array
    {
        return [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'description' => $this->optionalString($_POST['description'] ?? null),
            'sort_order' => $this->intOrZero($_POST['sort_order'] ?? null),
        ];
    }

    private function validatedRoomPhoto(string $redirectTo): array|false|null
    {
        $file = $_FILES['photo'] ?? [];

        if (!$this->uploadManager->hasUploadedFile($file)) {
            return null;
        }

        try {
            return $this->uploadManager->validateAssetPhoto($file);
        } catch (\RuntimeException $exception) {
            Session::flash('danger', $exception->getMessage());
            $this->redirect($redirectTo);
            return false;
        }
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

    private function optionalString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function positiveInt(mixed $value): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $int === false ? 0 : (int) $int;
    }

    private function intOrZero(mixed $value): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT);

        return $int === false ? 0 : (int) $int;
    }
}
