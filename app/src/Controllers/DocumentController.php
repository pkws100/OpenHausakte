<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Authorization;
use OpenHausakte\Core\Controller;
use OpenHausakte\Core\Csrf;
use OpenHausakte\Core\Logger;
use OpenHausakte\Core\Session;
use OpenHausakte\Core\UploadManager;
use OpenHausakte\Repositories\AssetRepository;
use OpenHausakte\Repositories\DocumentRepository;
use OpenHausakte\Repositories\EventRepository;
use OpenHausakte\Repositories\RoomRepository;
use OpenHausakte\Services\DocumentScanService;
use RuntimeException;
use Throwable;

final class DocumentController extends Controller
{
    public const DOCUMENT_TYPE_LABELS = [
        'receipt' => 'Kaufbeleg',
        'invoice' => 'Rechnung',
        'manual' => 'Anleitung',
        'warranty' => 'Garantie',
        'service_report' => 'Servicebericht',
        'photo' => 'Foto',
        'other' => 'Sonstiges',
    ];

    public function __construct(
        private readonly DocumentRepository $documents = new DocumentRepository(),
        private readonly AssetRepository $assets = new AssetRepository(),
        private readonly RoomRepository $rooms = new RoomRepository(),
        private readonly EventRepository $events = new EventRepository(),
        private readonly UploadManager $uploadManager = new UploadManager(),
        private readonly DocumentScanService $scanService = new DocumentScanService()
    ) {
    }

    public function createForm(): void
    {
        $user = Auth::requireLogin();
        $target = $this->targetFromQuery($user);

        if ($target === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($target, $user)) {
            $this->forbidden();
            return;
        }

        $this->render('documents/form', [
            'title' => 'Dokument hochladen',
            'target' => $target,
            'documentTypeLabels' => self::DOCUMENT_TYPE_LABELS,
        ]);
    }

    public function create(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $targetType = (string) ($_POST['target_type'] ?? '');
        $targetId = $this->positiveInt($_POST['target_id'] ?? null);
        $target = $this->targetFromPost($targetType, $targetId, $user);

        if ($target === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($target, $user)) {
            $this->forbidden();
            return;
        }

        $isScanUpload = $this->uploadMode($_POST['upload_mode'] ?? null) === 'scan';

        try {
            $fileData = $this->storeDocumentFile($targetType, $targetId, $isScanUpload);
        } catch (RuntimeException $exception) {
            Session::flash('danger', $exception->getMessage());
            $this->redirect($this->documentFormUrl($targetType, $targetId));
            return;
        }

        try {
            $documentData = [
                ...$fileData,
                'document_type' => $this->documentType($_POST['document_type'] ?? null),
                'title' => $isScanUpload
                    ? $this->scanTitle($_POST['title'] ?? null, (string) ($fileData['original_filename'] ?? 'scan'))
                    : $this->optionalString($_POST['title'] ?? null),
            ];

            if ($targetType === 'room') {
                $this->documents->createForRoom($targetId, (int) $user['id'], $documentData);
            } else {
                $this->documents->create($targetId, (int) $user['id'], $documentData);
            }
        } catch (Throwable) {
            $this->removeStoredFile($fileData['storage_path'] ?? null);
            Session::flash('danger', 'Dokument konnte nicht gespeichert werden.');
            $this->redirect($this->documentFormUrl($targetType, $targetId));
            return;
        }

        if ($targetType === 'asset') {
            try {
                $this->events->createAutomatic(
                    $targetId,
                    (int) $user['id'],
                    'document',
                    $isScanUpload ? 'Scan-Dokument hochgeladen' : 'Dokument hochgeladen',
                    $documentData['title'] ?? $documentData['original_filename']
                );
            } catch (Throwable $throwable) {
                Logger::exception($throwable);
            }
        }

        Session::flash('success', 'Dokument wurde hochgeladen.');
        $this->redirect($this->targetRedirectUrl($targetType, $targetId));
    }

    public function download(): void
    {
        $user = Auth::requireLogin();
        $document = $this->documentFromQuery($user);

        if ($document === null) {
            $this->notFound();
            return;
        }

        $path = $this->uploadManager->absolutePath((string) $document['storage_path']);

        if (!is_file($path)) {
            $this->notFound();
            return;
        }

        header('Content-Type: ' . $document['mime_type']);
        header('Content-Length: ' . (string) filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: inline; filename="' . $this->safeHeaderFilename($this->downloadFilename($document)) . '"');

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

        $documentId = $this->positiveInt($_POST['id'] ?? null);
        $document = $this->documents->findForUser($documentId, $user);

        if ($document === null) {
            $this->notFound();
            return;
        }

        if (!Authorization::canWriteObject($document, $user)) {
            $this->forbidden();
            return;
        }

        $this->documents->deactivate($documentId);
        Session::flash('success', 'Dokument wurde archiviert.');
        $this->redirect($this->targetRedirectUrl((string) $document['related_type'], (int) $document['related_id']));
    }

    private function targetFromQuery(array $user): ?array
    {
        $assetId = $this->positiveInt($_GET['asset_id'] ?? null);

        if ($assetId > 0) {
            $asset = $this->assets->findForUser($assetId, $user);
            return $asset === null ? null : $asset + ['target_type' => 'asset'];
        }

        $roomId = $this->positiveInt($_GET['room_id'] ?? null);

        if ($roomId > 0) {
            $room = $this->rooms->findForUser($roomId, $user);
            return $room === null ? null : $room + ['target_type' => 'room'];
        }

        return null;
    }

    private function targetFromPost(string $targetType, int $targetId, array $user): ?array
    {
        return match ($targetType) {
            'asset' => $this->assets->findForUser($targetId, $user),
            'room' => $this->rooms->findForUser($targetId, $user),
            default => null,
        };
    }

    private function documentFromQuery(array $user): ?array
    {
        return $this->documents->findForUser($this->positiveInt($_GET['id'] ?? null), $user);
    }

    private function documentType(mixed $value): string
    {
        $value = (string) $value;

        return array_key_exists($value, self::DOCUMENT_TYPE_LABELS) ? $value : 'other';
    }

    private function uploadMode(mixed $value): string
    {
        return (string) $value === 'scan' ? 'scan' : 'upload';
    }

    private function storeDocumentFile(string $targetType, int $targetId, bool $isScanUpload): array
    {
        if ($isScanUpload) {
            return $targetType === 'room'
                ? $this->scanService->storeRoomScan($_FILES['document'] ?? [], $targetId)
                : $this->scanService->storeAssetScan($_FILES['document'] ?? [], $targetId);
        }

        return $targetType === 'room'
            ? $this->uploadManager->storeRoomDocument($_FILES['document'] ?? [], $targetId)
            : $this->uploadManager->storeAssetDocument($_FILES['document'] ?? [], $targetId);
    }

    private function scanTitle(mixed $title, string $originalFilename): string
    {
        $title = $this->optionalString($title);

        if ($title === null) {
            $baseName = pathinfo($originalFilename, PATHINFO_FILENAME);
            $title = $baseName === '' ? 'Scan' : $baseName;
        }

        return str_starts_with($title, 'Scan: ') ? $title : 'Scan: ' . $title;
    }

    private function documentFormUrl(string $targetType, int $targetId): string
    {
        return $targetType === 'room'
            ? '/documents/new?room_id=' . $targetId
            : '/documents/new?asset_id=' . $targetId;
    }

    private function targetRedirectUrl(string $targetType, int $targetId): string
    {
        return $targetType === 'room'
            ? '/assets?room_id=' . $targetId
            : '/assets/show?id=' . $targetId;
    }

    private function optionalString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function safeHeaderFilename(string $filename): string
    {
        return str_replace(['"', "\r", "\n"], '', basename($filename));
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

    private function downloadFilename(array $document): string
    {
        $originalFilename = (string) ($document['original_filename'] ?? 'document');

        if (($document['mime_type'] ?? '') !== 'image/jpeg') {
            return $originalFilename;
        }

        $baseName = pathinfo($originalFilename, PATHINFO_FILENAME);
        $baseName = $baseName === '' ? 'image' : $baseName;

        return $baseName . '.jpg';
    }

    private function positiveInt(mixed $value): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $int === false ? 0 : (int) $int;
    }
}
