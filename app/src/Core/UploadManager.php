<?php

declare(strict_types=1);

namespace OpenHausakte\Core;

use RuntimeException;

final class UploadManager
{
    private const MAX_BYTES = 10 * 1024 * 1024;

    private const ALLOWED_MIME_EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const ALLOWED_ORIGINAL_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];

    public function storeAssetDocument(array $file, int $assetId): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException($this->uploadErrorMessage((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)));
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');

        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Die hochgeladene Datei konnte nicht verifiziert werden.');
        }

        $size = (int) ($file['size'] ?? 0);

        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new RuntimeException('Die Datei darf maximal 10 MB gross sein.');
        }

        $originalName = basename((string) ($file['name'] ?? 'upload'));
        $originalExtension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($originalExtension, self::ALLOWED_ORIGINAL_EXTENSIONS, true)) {
            throw new RuntimeException('Dieser Dateityp ist nicht erlaubt.');
        }

        $mimeType = $this->mimeType($tmpPath);
        $extension = self::ALLOWED_MIME_EXTENSIONS[$mimeType] ?? null;

        if ($extension === null) {
            throw new RuntimeException('Dieser MIME-Typ ist nicht erlaubt.');
        }

        $storedFilename = bin2hex(random_bytes(20)) . '.' . $extension;
        $relativeDirectory = 'uploads/documents/assets/' . $assetId;
        $storageDirectory = dirname(__DIR__, 2) . '/storage/' . $relativeDirectory;

        if (!is_dir($storageDirectory) && !@mkdir($storageDirectory, 0775, true) && !is_dir($storageDirectory)) {
            throw new RuntimeException('Das Upload-Verzeichnis konnte nicht erstellt werden.');
        }

        $storagePath = $relativeDirectory . '/' . $storedFilename;
        $targetPath = dirname(__DIR__, 2) . '/storage/' . $storagePath;

        if (!@move_uploaded_file($tmpPath, $targetPath)) {
            throw new RuntimeException('Die Datei konnte nicht gespeichert werden.');
        }

        return [
            'original_filename' => $originalName,
            'stored_filename' => $storedFilename,
            'storage_path' => $storagePath,
            'mime_type' => $mimeType,
            'file_size' => $size,
            'checksum_sha256' => hash_file('sha256', $targetPath),
        ];
    }

    public function absolutePath(string $storagePath): string
    {
        return dirname(__DIR__, 2) . '/storage/' . ltrim($storagePath, '/');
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
