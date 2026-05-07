<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Controller;
use OpenHausakte\Core\Csrf;
use OpenHausakte\Core\Session;
use OpenHausakte\Core\UploadManager;
use OpenHausakte\Repositories\AssetRepository;
use OpenHausakte\Repositories\DocumentRepository;
use RuntimeException;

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
        private readonly UploadManager $uploadManager = new UploadManager()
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

        $this->render('documents/form', [
            'title' => 'Dokument hochladen',
            'asset' => $asset,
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

        $assetId = $this->positiveInt($_POST['asset_id'] ?? null);
        $asset = $this->assets->findForUser($assetId, $user);

        if ($asset === null) {
            $this->notFound();
            return;
        }

        try {
            $fileData = $this->uploadManager->storeAssetDocument($_FILES['document'] ?? [], $assetId);
        } catch (RuntimeException $exception) {
            Session::flash('danger', $exception->getMessage());
            $this->redirect('/documents/new?asset_id=' . $assetId);
            return;
        }

        $this->documents->create($assetId, (int) $user['id'], [
            ...$fileData,
            'document_type' => $this->documentType($_POST['document_type'] ?? null),
            'title' => $this->optionalString($_POST['title'] ?? null),
        ]);

        Session::flash('success', 'Dokument wurde hochgeladen.');
        $this->redirect('/assets/show?id=' . $assetId);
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
        header('Content-Disposition: inline; filename="' . $this->safeHeaderFilename((string) $document['original_filename']) . '"');
        readfile($path);
        exit;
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

        $this->documents->deactivate($documentId);
        Session::flash('success', 'Dokument wurde archiviert.');
        $this->redirect('/assets/show?id=' . (int) $document['asset_id']);
    }

    private function assetFromQuery(array $user): ?array
    {
        return $this->assets->findForUser($this->positiveInt($_GET['asset_id'] ?? null), $user);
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

    private function optionalString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function safeHeaderFilename(string $filename): string
    {
        return str_replace(['"', "\r", "\n"], '', basename($filename));
    }

    private function positiveInt(mixed $value): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $int === false ? 0 : (int) $int;
    }
}
