<?php

declare(strict_types=1);

namespace OpenHausakte\Core;

use RuntimeException;

final class UploadManager
{
    private const MAX_BYTES = 10 * 1024 * 1024;
    private const OBJECT_THUMBNAIL_MAX_BYTES = 5 * 1024 * 1024;

    private const ALLOWED_MIME_EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const ALLOWED_ORIGINAL_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];

    private const ALLOWED_IMAGE_MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const ALLOWED_IMAGE_ORIGINAL_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public function storeAssetDocument(array $file, int $assetId): array
    {
        return $this->storeUploadedFile(
            $file,
            'uploads/documents/assets/' . $assetId,
            self::MAX_BYTES,
            self::ALLOWED_ORIGINAL_EXTENSIONS,
            self::ALLOWED_MIME_EXTENSIONS,
            'Die Datei darf maximal 10 MB gross sein.'
        );
    }

    public function storeObjectThumbnail(array $file, int $objectId): array
    {
        return $this->storeValidatedObjectThumbnail($this->validateObjectThumbnail($file), $objectId);
    }

    public function validateObjectThumbnail(array $file): array
    {
        return $this->validateUpload(
            $file,
            self::OBJECT_THUMBNAIL_MAX_BYTES,
            self::ALLOWED_IMAGE_ORIGINAL_EXTENSIONS,
            self::ALLOWED_IMAGE_MIME_EXTENSIONS,
            'Das Thumbnail darf maximal 5 MB gross sein.'
        );
    }

    public function storeValidatedObjectThumbnail(array $metadata, int $objectId): array
    {
        return $this->storeValidatedUpload($metadata, 'uploads/thumbnails/objects/' . $objectId);
    }

    public function hasUploadedFile(array $file): bool
    {
        return (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    public function absolutePath(string $storagePath): string
    {
        return dirname(__DIR__, 2) . '/storage/' . ltrim($storagePath, '/');
    }

    private function storeUploadedFile(
        array $file,
        string $relativeDirectory,
        int $maxBytes,
        array $allowedOriginalExtensions,
        array $allowedMimeExtensions,
        string $maxSizeMessage
    ): array {
        $metadata = $this->validateUpload($file, $maxBytes, $allowedOriginalExtensions, $allowedMimeExtensions, $maxSizeMessage);
        return $this->storeValidatedUpload($metadata, $relativeDirectory);
    }

    private function storeValidatedUpload(array $metadata, string $relativeDirectory): array
    {
        $storedFilename = bin2hex(random_bytes(20)) . '.' . $metadata['extension'];
        $storageDirectory = dirname(__DIR__, 2) . '/storage/' . $relativeDirectory;

        if (!is_dir($storageDirectory) && !@mkdir($storageDirectory, 0775, true) && !is_dir($storageDirectory)) {
            throw new RuntimeException('Das Upload-Verzeichnis konnte nicht erstellt werden.');
        }

        $storagePath = $relativeDirectory . '/' . $storedFilename;
        $targetPath = dirname(__DIR__, 2) . '/storage/' . $storagePath;

        if (!@move_uploaded_file($metadata['tmp_path'], $targetPath)) {
            throw new RuntimeException('Die Datei konnte nicht gespeichert werden.');
        }

        return [
            'original_filename' => $metadata['original_filename'],
            'stored_filename' => $storedFilename,
            'storage_path' => $storagePath,
            'mime_type' => $metadata['mime_type'],
            'file_size' => $metadata['file_size'],
            'checksum_sha256' => hash_file('sha256', $targetPath),
        ];
    }

    private function validateUpload(
        array $file,
        int $maxBytes,
        array $allowedOriginalExtensions,
        array $allowedMimeExtensions,
        string $maxSizeMessage
    ): array {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException($this->uploadErrorMessage((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)));
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');

        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Die hochgeladene Datei konnte nicht verifiziert werden.');
        }

        $size = (int) ($file['size'] ?? 0);

        if ($size <= 0 || $size > $maxBytes) {
            throw new RuntimeException($maxSizeMessage);
        }

        $originalName = basename((string) ($file['name'] ?? 'upload'));
        $originalExtension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($originalExtension, $allowedOriginalExtensions, true)) {
            throw new RuntimeException('Dieser Dateityp ist nicht erlaubt.');
        }

        $mimeType = $this->mimeType($tmpPath);
        $extension = $allowedMimeExtensions[$mimeType] ?? null;

        if ($extension === null) {
            throw new RuntimeException('Dieser MIME-Typ ist nicht erlaubt.');
        }

        return [
            'tmp_path' => $tmpPath,
            'original_filename' => $originalName,
            'mime_type' => $mimeType,
            'file_size' => $size,
            'extension' => $extension,
        ];
    }

    private function mimeType(string $path): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($path);

        if (!is_string($mimeType) || $mimeType === '') {
            throw new RuntimeException('Der MIME-Typ konnte nicht ermittelt werden.');
        }

        return $mimeType;
    }

    private function uploadErrorMessage(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Die Datei ist zu gross.',
            UPLOAD_ERR_PARTIAL => 'Die Datei wurde nur teilweise hochgeladen.',
            UPLOAD_ERR_NO_FILE => 'Bitte eine Datei auswaehlen.',
            default => 'Der Upload ist fehlgeschlagen.',
        };
    }
}
