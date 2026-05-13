<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Authorization;
use OpenHausakte\Core\Controller;
use OpenHausakte\Core\Csrf;
use OpenHausakte\Core\Session;
use OpenHausakte\Core\UploadManager;
use OpenHausakte\Repositories\AssetRepository;
use OpenHausakte\Repositories\DocumentRepository;
use OpenHausakte\Repositories\EventRepository;
use OpenHausakte\Repositories\MaintenanceRepository;
use OpenHausakte\Repositories\ObjectRepository;
use OpenHausakte\Repositories\RoomRepository;
use OpenHausakte\Repositories\UserRepository;
use OpenHausakte\Services\ExportService;
use OpenHausakte\Services\ImageThumbnailService;
use OpenHausakte\Services\ObjectBundleService;
use RuntimeException;
use Throwable;

final class ObjectController extends Controller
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
        private readonly EventRepository $events = new EventRepository(),
        private readonly MaintenanceRepository $maintenance = new MaintenanceRepository(),
        private readonly UserRepository $users = new UserRepository(),
        private readonly ExportService $exportService = new ExportService(),
        private readonly ObjectBundleService $objectBundleService = new ObjectBundleService(),
        private readonly UploadManager $uploadManager = new UploadManager(),
        private readonly ImageThumbnailService $imageThumbnails = new ImageThumbnailService()
    ) {
    }

    public function index(): void
    {
        $user = Auth::requireLogin();
        $sort = $this->objectListSort($_GET['sort'] ?? null);
        $objects = array_map(
            static fn (array $object): array => $object + [
                'can_write' => Authorization::canWriteObject($object, $user),
                'can_archive' => Authorization::canArchiveObject($user),
            ],
            $this->objects->allForUser($user, $sort)
        );

        $this->render('objects/index', [
            'title' => 'Objekte',
            'objects' => $objects,
            'currentSort' => $sort,
            'sortOptions' => [
                'updated' => 'Aktualitaet',
                'name' => 'Name',
                'rooms' => 'Raeume',
            ],
            'canCreateObject' => Authorization::canCreateObject($user),
            'canImportObject' => Authorization::isAdmin($user),
        ]);
    }

    public function show(): void
    {
        $user = Auth::requireLogin();
        $object = $this->objectFromQuery($user);
        $roomSort = $this->roomSortDirection($_GET['rooms_sort'] ?? null);

        if ($object === null) {
            $this->notFound();
            return;
        }

        $this->render('objects/show', [
            'title' => $object['name'],
            'object' => $object,
            'rooms' => $this->rooms->allForObject((int) $object['id'], $roomSort),
            'currentRoomSort' => $roomSort,
            'roomSortOptions' => [
                'asc' => 'Nummer aufsteigend',
                'desc' => 'Nummer absteigend',
            ],
            'canWrite' => Authorization::canWriteObject($object, $user),
            'canArchive' => Authorization::canArchiveObject($user),
            'canManageAccess' => Authorization::canManageObjectAccess($object, $user),
        ]);
    }

    public function printView(): void
    {
        $user = Auth::requireLogin();
        $object = $this->objectFromQuery($user);

        if ($object === null) {
            $this->notFound();
            return;
        }

        $rooms = [];

        foreach ($this->rooms->allForObject((int) $object['id']) as $room) {
            $room['assets'] = $this->assets->allForRoomWithNextMaintenance((int) $room['id']);
            $rooms[] = $room;
        }

        $today = date('Y-m-d');
        $upcomingUntil = date('Y-m-d', strtotime('+30 days'));

        $this->render('objects/print', [
            'title' => 'Objektakte - ' . $object['name'],
            'object' => $object,
            'rooms' => $rooms,
            'dueMaintenance' => $this->maintenance->dueForObject((int) $object['id'], $today),
            'upcomingMaintenance' => $this->maintenance->upcomingForObject((int) $object['id'], $today, $upcomingUntil),
            'statusLabels' => self::STATUS_LABELS,
            'generatedAt' => date('Y-m-d H:i'),
        ]);
    }

    public function exportZip(): void
    {
        $user = Auth::requireLogin();
        $object = $this->objectFromQuery($user);

        if ($object === null) {
            $this->notFound();
            return;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
            header('Content-Type: application/zip');
            header('X-Content-Type-Options: nosniff');
            header(
                'Content-Disposition: attachment; filename="' .
                $this->downloadFilename('openhausakte-objekt-' . (int) $object['id'] . '.zip') .
                '"'
            );
            return;
        }

        try {
            $export = $this->exportService->objectZip(
                $object,
                $this->exportRooms((int) $object['id']),
                date('Y-m-d H:i')
            );
        } catch (RuntimeException $exception) {
            $this->serverError();
            return;
        }

        $path = (string) $export['path'];

        if (!is_file($path)) {
            $this->serverError();
            return;
        }

        header('Content-Type: application/zip');
        header('Content-Length: ' . (string) filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="' . $this->downloadFilename((string) $export['filename']) . '"');

        register_shutdown_function(static function () use ($path): void {
            if (is_file($path)) {
                @unlink($path);
            }
        });

        try {
            readfile($path);
        } finally {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    public function exportBundle(): void
    {
        $user = Auth::requireLogin();
        $object = $this->objectFromQuery($user);

        if ($object === null) {
            $this->notFound();
            return;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
            header('Content-Type: application/zip');
            header('X-Content-Type-Options: nosniff');
            header(
                'Content-Disposition: attachment; filename="' .
                $this->downloadFilename('openhausakte-object-bundle-' . (int) $object['id'] . '.zip') .
                '"'
            );
            return;
        }

        try {
            $export = $this->objectBundleService->exportBundle(
                $object,
                $this->exportRooms((int) $object['id'])
            );
        } catch (RuntimeException) {
            $this->serverError();
            return;
        }

        $this->streamZipExport($export);
    }

    public function importForm(): void
    {
        $user = Auth::requireLogin();

        if (!Authorization::isAdmin($user)) {
            $this->forbidden();
            return;
        }

        $this->render('objects/import', [
            'title' => 'Objekt importieren',
        ]);
    }

    public function importBundle(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        if (!Authorization::isAdmin($user)) {
            $this->forbidden();
            return;
        }

        try {
            $objectId = $this->objectBundleService->importBundle($_FILES['bundle'] ?? [], (int) $user['id']);
        } catch (RuntimeException $exception) {
            Session::flash('danger', $exception->getMessage());
            $this->redirect('/objects/import');
            return;
        }

        Session::flash('success', 'Objekt-Bundle wurde importiert. Bitte QR-Codes und Benutzerrechte pruefen.');
        $this->redirect('/objects/show?id=' . $objectId);
    }

    public function permissionsForm(): void
    {
        $user = Auth::requireLogin();
        $object = $this->objectFromQuery($user);

        if ($object === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canManageObjectAccess($object, $user)) {
            $this->forbidden();
            return;
        }

        $roleLabels = $this->objectAccessRoleLabels($user);

        $this->render('objects/permissions', [
            'title' => 'Zugriff verwalten - ' . $object['name'],
            'object' => $object,
            'accessUsers' => $this->users->objectAccessUsers((int) $object['id']),
            'roleLabels' => $roleLabels,
            'globalRoleLabels' => Authorization::isAdmin($user)
                ? array_intersect_key(UserController::GLOBAL_ROLE_LABELS, ['manager' => true, 'editor' => true, 'readonly' => true])
                : array_intersect_key(UserController::GLOBAL_ROLE_LABELS, ['editor' => true, 'readonly' => true]),
            'isAdminAccessManager' => Authorization::isAdmin($user),
        ]);
    }

    public function updatePermissions(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $objectId = $this->positiveInt($_POST['id'] ?? null);
        $object = $this->objects->findForUser($objectId, $user);

        if ($object === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canManageObjectAccess($object, $user)) {
            $this->forbidden();
            return;
        }

        $action = (string) ($_POST['action_type'] ?? 'save_permissions');

        if ($action === 'add_existing') {
            $this->addExistingObjectUser($objectId, $user);
            return;
        }

        if ($action === 'create_user') {
            $this->createObjectUser($objectId, $user);
            return;
        }

        $permissions = $this->objectPermissionData($user);

        if (Authorization::isAdmin($user)) {
            $this->users->replaceObjectPermissionsForAdmin($objectId, $permissions);
        } else {
            $this->users->replaceObjectPermissionsForManager($objectId, $permissions);
        }

        Session::flash('success', 'Objektzugriffe wurden aktualisiert.');
        $this->redirect('/objects/permissions?id=' . $objectId);
    }

    public function createForm(): void
    {
        $user = Auth::requireLogin();

        if (!Authorization::canCreateObject($user)) {
            $this->forbidden();
            return;
        }

        $this->render('objects/form', [
            'title' => 'Objekt anlegen',
            'object' => null,
            'action' => '/objects',
            'submitLabel' => 'Objekt speichern',
        ]);
    }

    public function create(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        if (!Authorization::canCreateObject($user)) {
            $this->forbidden();
            return;
        }

        $data = $this->objectData();

        if ($data['name'] === '') {
            Session::flash('danger', 'Bitte einen Objektnamen eintragen.');
            $this->redirect('/objects/new');
            return;
        }

        $thumbnail = $this->thumbnailUpload('/objects/new');

        if ($thumbnail === false) {
            return;
        }

        $objectId = $this->objects->create($data, (int) $user['id']);

        if (is_array($thumbnail)) {
            $thumbnailData = null;

            try {
                $thumbnailData = $this->uploadManager->storeValidatedObjectThumbnail($thumbnail, $objectId);
                $this->objects->updateThumbnail(
                    $objectId,
                    $thumbnailData
                );
            } catch (RuntimeException $exception) {
                $this->removeStoredThumbnail($thumbnailData['storage_path'] ?? null);
                Session::flash('danger', 'Objekt wurde ohne Thumbnail angelegt: ' . $exception->getMessage());
                $this->redirect('/objects/edit?id=' . $objectId);
                return;
            }
        }

        Session::flash('success', 'Objekt wurde angelegt.');
        $this->redirect('/objects/show?id=' . $objectId);
    }

    public function editForm(): void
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

        $this->render('objects/form', [
            'title' => 'Objekt bearbeiten',
            'object' => $object,
            'action' => '/objects/update',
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

        $objectId = $this->positiveInt($_POST['id'] ?? null);
        $object = $this->objects->findForUser($objectId, $user);

        if ($object === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($object, $user)) {
            $this->forbidden();
            return;
        }

        $data = $this->objectData();

        if ($data['name'] === '') {
            Session::flash('danger', 'Bitte einen Objektnamen eintragen.');
            $this->redirect('/objects/edit?id=' . $objectId);
            return;
        }

        $thumbnail = $this->thumbnailUpload('/objects/edit?id=' . $objectId);

        if ($thumbnail === false) {
            return;
        }

        if (is_array($thumbnail)) {
            $thumbnailData = null;

            try {
                $thumbnailData = $this->uploadManager->storeValidatedObjectThumbnail($thumbnail, $objectId);
                $this->objects->updateWithThumbnail($objectId, $data, $thumbnailData);
                $this->removeStoredThumbnail($object['thumbnail_storage_path'] ?? null);
            } catch (Throwable $exception) {
                $this->removeStoredThumbnail($thumbnailData['storage_path'] ?? null);
                Session::flash('danger', $exception->getMessage());
                $this->redirect('/objects/edit?id=' . $objectId);
                return;
            }
        } else {
            $this->objects->update($objectId, $data);
        }

        Session::flash('success', 'Objekt wurde aktualisiert.');
        $this->redirect('/objects/show?id=' . $objectId);
    }

    public function thumbnail(): void
    {
        $user = Auth::requireLogin();
        $object = $this->objectFromQuery($user);

        if ($object === null || empty($object['thumbnail_storage_path'])) {
            $this->notFound();
            return;
        }

        try {
            $path = (($_GET['variant'] ?? '') === 'thumb')
                ? $this->imageThumbnails->thumbnailFor((string) $object['thumbnail_storage_path'], 'objects', (int) $object['id'])
                : $this->uploadManager->absolutePath((string) $object['thumbnail_storage_path']);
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

        $objectId = $this->positiveInt($_POST['id'] ?? null);
        $object = $this->objects->findForUser($objectId, $user);

        if ($object === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canArchiveObject($user)) {
            $this->forbidden();
            return;
        }

        $this->objects->deactivate($objectId);
        Session::flash('success', 'Objekt wurde archiviert.');
        $this->redirect('/objects');
    }

    private function objectFromQuery(array $user): ?array
    {
        return $this->objects->findForUser($this->positiveInt($_GET['id'] ?? null), $user);
    }

    private function objectAccessRoleLabels(array $actor): array
    {
        $labels = UserController::OBJECT_ROLE_LABELS;

        return array_filter(
            $labels,
            static fn (string $role): bool => Authorization::canGrantObjectRole($actor, $role),
            ARRAY_FILTER_USE_KEY
        );
    }

    private function objectPermissionData(array $actor): array
    {
        $rawPermissions = $_POST['access_permissions'] ?? [];

        if (!is_array($rawPermissions)) {
            return [];
        }

        $permissions = [];

        foreach ($rawPermissions as $userId => $role) {
            $userId = filter_var($userId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $role = (string) $role;

            if ($userId !== false && Authorization::canGrantObjectRole($actor, $role)) {
                $permissions[(int) $userId] = $role;
            }
        }

        return $permissions;
    }

    private function addExistingObjectUser(int $objectId, array $actor): void
    {
        $email = mb_strtolower(trim((string) ($_POST['existing_email'] ?? '')));
        $role = (string) ($_POST['existing_permission_role'] ?? '');
        $target = $this->users->findByEmail($email);

        if ($target === null || (int) ($target['is_active'] ?? 0) !== 1) {
            Session::flash('danger', 'Dieser aktive Benutzer wurde nicht gefunden.');
            $this->redirect('/objects/permissions?id=' . $objectId);
            return;
        }

        if (!Authorization::canGrantObjectRole($actor, $role)) {
            Session::flash('danger', 'Diese Objektrolle darf hier nicht vergeben werden.');
            $this->redirect('/objects/permissions?id=' . $objectId);
            return;
        }

        $allowedGlobalRoles = Authorization::isAdmin($actor) ? ['manager', 'editor', 'readonly'] : ['editor', 'readonly'];

        if (!$this->users->assignObjectPermission($objectId, (int) $target['id'], $role, $allowedGlobalRoles, array_keys($this->objectAccessRoleLabels($actor)))) {
            Session::flash('danger', 'Dieser Benutzer darf fuer dieses Objekt nicht zugewiesen werden.');
            $this->redirect('/objects/permissions?id=' . $objectId);
            return;
        }

        Session::flash('success', 'Benutzer wurde dem Objekt zugewiesen.');
        $this->redirect('/objects/permissions?id=' . $objectId);
    }

    private function createObjectUser(int $objectId, array $actor): void
    {
        $role = (string) ($_POST['new_role'] ?? 'readonly');
        $permissionRole = (string) ($_POST['new_permission_role'] ?? $role);
        $data = [
            'display_name' => trim((string) ($_POST['new_display_name'] ?? '')),
            'email' => mb_strtolower(trim((string) ($_POST['new_email'] ?? ''))),
            'role' => $role,
            'password' => (string) ($_POST['new_password'] ?? ''),
        ];
        $confirmation = (string) ($_POST['new_password_confirmation'] ?? '');

        if ($data['display_name'] === '' || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            Session::flash('danger', 'Bitte Anzeigenamen und gueltige E-Mail fuer den neuen Benutzer eintragen.');
            $this->redirect('/objects/permissions?id=' . $objectId);
            return;
        }

        if ($this->users->emailExists((string) $data['email'])) {
            Session::flash('danger', 'Diese E-Mail-Adresse wird bereits verwendet.');
            $this->redirect('/objects/permissions?id=' . $objectId);
            return;
        }

        if (mb_strlen((string) $data['password']) < 10 || $data['password'] !== $confirmation) {
            Session::flash('danger', 'Das Startpasswort muss mindestens 10 Zeichen lang sein und bestaetigt werden.');
            $this->redirect('/objects/permissions?id=' . $objectId);
            return;
        }

        if (
            !in_array($role, ['manager', 'editor', 'readonly'], true)
            || !Authorization::canGrantGlobalRole($actor, $role)
            || !Authorization::canGrantObjectRole($actor, $permissionRole)
        ) {
            Session::flash('danger', 'Diese Rollen duerfen hier nicht vergeben werden.');
            $this->redirect('/objects/permissions?id=' . $objectId);
            return;
        }

        $newUserId = $this->users->create($data, [$objectId => $permissionRole]);
        Session::flash('success', 'Benutzer wurde angelegt und dem Objekt zugewiesen.');
        $this->redirect('/objects/permissions?id=' . $objectId . '#user-' . $newUserId);
    }

    private function objectListSort(mixed $value): string
    {
        $sort = is_string($value) ? $value : 'updated';

        return in_array($sort, ['updated', 'name', 'rooms'], true) ? $sort : 'updated';
    }

    private function roomSortDirection(mixed $value): string
    {
        $sort = is_string($value) ? strtolower($value) : 'asc';

        return in_array($sort, ['asc', 'desc'], true) ? $sort : 'asc';
    }

    private function exportRooms(int $objectId): array
    {
        $rooms = [];

        foreach ($this->rooms->allForObject($objectId) as $room) {
            $room['documents'] = $this->documents->allForRoom((int) $room['id']);
            $assets = [];

            foreach ($this->assets->allForRoom((int) $room['id']) as $asset) {
                $asset['documents'] = $this->documents->allForAsset((int) $asset['id']);
                $asset['events'] = $this->events->allForAsset((int) $asset['id']);
                $asset['maintenance_rules'] = $this->maintenance->allForAsset((int) $asset['id']);
                $asset['maintenance_events'] = $this->maintenance->allEventsForAssetChronological((int) $asset['id']);
                $assets[] = $asset;
            }

            $room['assets'] = $assets;
            $rooms[] = $room;
        }

        return $rooms;
    }

    private function objectData(): array
    {
        return [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'address_line1' => $this->optionalString($_POST['address_line1'] ?? null),
            'address_line2' => $this->optionalString($_POST['address_line2'] ?? null),
            'postal_code' => $this->optionalString($_POST['postal_code'] ?? null),
            'city' => $this->optionalString($_POST['city'] ?? null),
            'country' => $this->optionalString($_POST['country'] ?? null),
            'description' => $this->optionalString($_POST['description'] ?? null),
        ];
    }

    private function thumbnailUpload(string $redirectTo): array|false|null
    {
        $file = $_FILES['thumbnail'] ?? [];

        if (!$this->uploadManager->hasUploadedFile($file)) {
            return null;
        }

        try {
            return $this->uploadManager->validateObjectThumbnail($file);
        } catch (RuntimeException $exception) {
            Session::flash('danger', $exception->getMessage());
            $this->redirect($redirectTo);
            return false;
        }
    }

    private function removeStoredThumbnail(mixed $storagePath): void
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

    private function downloadFilename(string $filename): string
    {
        $filename = preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename) ?? 'openhausakte-export.zip';
        $filename = trim($filename, '.-');

        return $filename === '' ? 'openhausakte-export.zip' : $filename;
    }

    private function streamZipExport(array $export): void
    {
        $path = (string) $export['path'];

        if (!is_file($path)) {
            $this->serverError();
            return;
        }

        header('Content-Type: application/zip');
        header('Content-Length: ' . (string) filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="' . $this->downloadFilename((string) $export['filename']) . '"');

        register_shutdown_function(static function () use ($path): void {
            if (is_file($path)) {
                @unlink($path);
            }
        });

        try {
            readfile($path);
        } finally {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    private function serverError(): void
    {
        http_response_code(500);
        $this->render('errors/500', ['title' => 'Fehler']);
    }

    private function positiveInt(mixed $value): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $int === false ? 0 : (int) $int;
    }
}
