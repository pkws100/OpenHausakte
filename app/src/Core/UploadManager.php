<?php

declare(strict_types=1);

namespace OpenHausakte\Core;

use RuntimeException;

final class UploadManager
{
    private const MAX_BYTES = 10 * 1024 * 1024;
    private const DOCUMENT_IMAGE_UPLOAD_MAX_BYTES = 20 * 1024 * 1024;
    private const DOCUMENT_IMAGE_MAX_BYTES = 10 * 1024 * 1024;
    private const DOCUMENT_IMAGE_MAX_EDGE = 2400;
    private const IMAGE_MAX_WIDTH = 8000;
    private const IMAGE_MAX_HEIGHT = 8000;
    private const IMAGE_MAX_PIXELS = 36000000;
    private const JPEG_QUALITY = 85;
    private const OBJECT_THUMBNAIL_UPLOAD_MAX_BYTES = 20 * 1024 * 1024;
    private const OBJECT_THUMBNAIL_MAX_BYTES = 5 * 1024 * 1024;
    private const OBJECT_THUMBNAIL_MAX_EDGE = 1600;

    private const ALLOWED_MIME_EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/avif' => 'avif',
    ];

    private const ALLOWED_ORIGINAL_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'avif'];

    private const ALLOWED_IMAGE_MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/avif' => 'avif',
    ];

    private const ALLOWED_IMAGE_ORIGINAL_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'avif'];

    public function storeAssetDocument(array $file, int $assetId): array
    {
        $metadata = $this->validateUpload(
            $file,
            self::DOCUMENT_IMAGE_UPLOAD_MAX_BYTES,
            self::ALLOWED_ORIGINAL_EXTENSIONS,
            self::ALLOWED_MIME_EXTENSIONS,
            'Die Datei darf maximal 20 MB gross sein.'
        );

        if ($metadata['mime_type'] === 'application/pdf') {
            if ((int) $metadata['file_size'] > self::MAX_BYTES) {
                throw new RuntimeException('Die PDF-Datei darf maximal 10 MB gross sein.');
            }

            return $this->storeValidatedUpload($metadata, 'uploads/documents/assets/' . $assetId);
        }

        $this->assertSafeImageDimensions((string) $metadata['tmp_path']);
        $this->assertImageDecodable((string) $metadata['tmp_path'], (string) $metadata['mime_type']);

        return $this->storeNormalizedImage(
            $metadata,
            'uploads/documents/assets/' . $assetId,
            self::DOCUMENT_IMAGE_MAX_EDGE,
            self::DOCUMENT_IMAGE_MAX_BYTES,
            'Das normalisierte Bild ist weiterhin groesser als 10 MB.',
            'Das Bild konnte nicht gespeichert werden.'
        );
    }

    public function storeRoomDocument(array $file, int $roomId): array
    {
        $metadata = $this->validateUpload(
            $file,
            self::DOCUMENT_IMAGE_UPLOAD_MAX_BYTES,
            self::ALLOWED_ORIGINAL_EXTENSIONS,
            self::ALLOWED_MIME_EXTENSIONS,
            'Die Datei darf maximal 20 MB gross sein.'
        );

        if ($metadata['mime_type'] === 'application/pdf') {
            if ((int) $metadata['file_size'] > self::MAX_BYTES) {
                throw new RuntimeException('Die PDF-Datei darf maximal 10 MB gross sein.');
            }

            return $this->storeValidatedUpload($metadata, 'uploads/documents/rooms/' . $roomId);
        }

        $this->assertSafeImageDimensions((string) $metadata['tmp_path']);
        $this->assertImageDecodable((string) $metadata['tmp_path'], (string) $metadata['mime_type']);

        return $this->storeNormalizedImage(
            $metadata,
            'uploads/documents/rooms/' . $roomId,
            self::DOCUMENT_IMAGE_MAX_EDGE,
            self::DOCUMENT_IMAGE_MAX_BYTES,
            'Das normalisierte Bild ist weiterhin groesser als 10 MB.',
            'Das Bild konnte nicht gespeichert werden.'
        );
    }

    public function validateAssetPhoto(array $file): array
    {
        $metadata = $this->validateUpload(
            $file,
            self::DOCUMENT_IMAGE_UPLOAD_MAX_BYTES,
            self::ALLOWED_IMAGE_ORIGINAL_EXTENSIONS,
            self::ALLOWED_IMAGE_MIME_EXTENSIONS,
            'Das Foto darf maximal 20 MB gross sein.'
        );

        $this->assertSafeImageDimensions((string) $metadata['tmp_path']);
        $this->assertImageDecodable((string) $metadata['tmp_path'], (string) $metadata['mime_type']);

        return $metadata;
    }

    public function storeValidatedAssetPhoto(array $metadata, int $assetId, string $photoType): array
    {
        $directory = $photoType === 'nameplate'
            ? 'uploads/assets/' . $assetId . '/nameplate'
            : 'uploads/assets/' . $assetId . '/main';

        return $this->storeNormalizedImage(
            $metadata,
            $directory,
            self::DOCUMENT_IMAGE_MAX_EDGE,
            self::DOCUMENT_IMAGE_MAX_BYTES,
            'Das normalisierte Foto ist weiterhin groesser als 10 MB.',
            'Das Foto konnte nicht gespeichert werden.'
        );
    }

    public function storeValidatedRoomPhoto(array $metadata, int $roomId): array
    {
        return $this->storeNormalizedImage(
            $metadata,
            'uploads/rooms/' . $roomId . '/photo',
            self::DOCUMENT_IMAGE_MAX_EDGE,
            self::DOCUMENT_IMAGE_MAX_BYTES,
            'Das normalisierte Raumfoto ist weiterhin groesser als 10 MB.',
            'Das Raumfoto konnte nicht gespeichert werden.'
        );
    }

    public function storeObjectThumbnail(array $file, int $objectId): array
    {
        return $this->storeValidatedObjectThumbnail($this->validateObjectThumbnail($file), $objectId);
    }

    public function validateObjectThumbnail(array $file): array
    {
        $metadata = $this->validateUpload(
            $file,
            self::OBJECT_THUMBNAIL_UPLOAD_MAX_BYTES,
            self::ALLOWED_IMAGE_ORIGINAL_EXTENSIONS,
            self::ALLOWED_IMAGE_MIME_EXTENSIONS,
            'Das Thumbnail darf maximal 20 MB gross sein.'
        );

        $this->assertSafeImageDimensions((string) $metadata['tmp_path']);
        $this->assertImageDecodable((string) $metadata['tmp_path'], (string) $metadata['mime_type']);

        return $metadata;
    }

    public function storeValidatedObjectThumbnail(array $metadata, int $objectId): array
    {
        return $this->storeNormalizedImage(
            $metadata,
            'uploads/thumbnails/objects/' . $objectId,
            self::OBJECT_THUMBNAIL_MAX_EDGE,
            self::OBJECT_THUMBNAIL_MAX_BYTES,
            'Das verkleinerte Thumbnail ist weiterhin groesser als 5 MB.',
            'Das Thumbnail konnte nicht gespeichert werden.'
        );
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

    private function storeNormalizedImage(
        array $metadata,
        string $relativeDirectory,
        int $maxEdge,
        int $maxBytes,
        string $tooLargeMessage,
        string $saveErrorMessage
    ): array
    {
        $image = $this->createImage((string) $metadata['tmp_path'], (string) $metadata['mime_type']);
        $image = $this->applyJpegOrientation($image, (string) $metadata['tmp_path'], (string) $metadata['mime_type']);
        $sourceWidth = imagesx($image);
        $sourceHeight = imagesy($image);

        if ($sourceWidth < 1 || $sourceHeight < 1) {
            imagedestroy($image);
            throw new RuntimeException('Das Bild konnte nicht verarbeitet werden.');
        }

        $scale = min(1.0, $maxEdge / max($sourceWidth, $sourceHeight));
        $targetWidth = max(1, (int) round($sourceWidth * $scale));
        $targetHeight = max(1, (int) round($sourceHeight * $scale));
        $normalized = imagecreatetruecolor($targetWidth, $targetHeight);

        if ($normalized === false) {
            imagedestroy($image);
            throw new RuntimeException('Das Bild konnte nicht vorbereitet werden.');
        }

        $white = imagecolorallocate($normalized, 255, 255, 255);

        if ($white === false) {
            imagedestroy($image);
            imagedestroy($normalized);
            throw new RuntimeException('Das Bild konnte nicht vorbereitet werden.');
        }

        imagefilledrectangle($normalized, 0, 0, $targetWidth, $targetHeight, $white);

        if (!imagecopyresampled($normalized, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight)) {
            imagedestroy($image);
            imagedestroy($normalized);
            throw new RuntimeException('Das Bild konnte nicht verkleinert werden.');
        }

        $storedFilename = bin2hex(random_bytes(20)) . '.jpg';
        $storageDirectory = dirname(__DIR__, 2) . '/storage/' . $relativeDirectory;

        if (!is_dir($storageDirectory) && !@mkdir($storageDirectory, 0775, true) && !is_dir($storageDirectory)) {
            imagedestroy($image);
            imagedestroy($normalized);
            throw new RuntimeException('Das Upload-Verzeichnis konnte nicht erstellt werden.');
        }

        $storagePath = $relativeDirectory . '/' . $storedFilename;
        $targetPath = dirname(__DIR__, 2) . '/storage/' . $storagePath;

        if (!imagejpeg($normalized, $targetPath, self::JPEG_QUALITY)) {
            imagedestroy($image);
            imagedestroy($normalized);
            throw new RuntimeException($saveErrorMessage);
        }

        imagedestroy($image);
        imagedestroy($normalized);

        $fileSize = filesize($targetPath);

        if ($fileSize === false || $fileSize <= 0) {
            @unlink($targetPath);
            throw new RuntimeException($saveErrorMessage);
        }

        if ($fileSize > $maxBytes) {
            @unlink($targetPath);
            throw new RuntimeException($tooLargeMessage);
        }

        return [
            'original_filename' => $metadata['original_filename'],
            'stored_filename' => $storedFilename,
            'storage_path' => $storagePath,
            'mime_type' => 'image/jpeg',
            'file_size' => $fileSize,
            'checksum_sha256' => hash_file('sha256', $targetPath),
        ];
    }

    private function createImage(string $path, string $mimeType): \GdImage
    {
        $image = match ($mimeType) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            'image/avif' => function_exists('imagecreatefromavif') ? @imagecreatefromavif($path) : false,
            default => false,
        };

        if (!$image instanceof \GdImage) {
            throw new RuntimeException('Das Bild konnte nicht gelesen werden.');
        }

        return $image;
    }

    private function assertSafeImageDimensions(string $path): void
    {
        $size = @getimagesize($path);

        if (!is_array($size)) {
            throw new RuntimeException('Das Bild konnte nicht gelesen werden.');
        }

        $width = (int) ($size[0] ?? 0);
        $height = (int) ($size[1] ?? 0);

        if ($width < 1 || $height < 1) {
            throw new RuntimeException('Das Bild konnte nicht verarbeitet werden.');
        }

        if ($width > self::IMAGE_MAX_WIDTH || $height > self::IMAGE_MAX_HEIGHT || ($width * $height) > self::IMAGE_MAX_PIXELS) {
            throw new RuntimeException('Das Bild ist zu gross. Bitte ein Bild mit maximal 36 Megapixeln hochladen.');
        }
    }

    private function assertImageDecodable(string $path, string $mimeType): void
    {
        $image = $this->createImage($path, $mimeType);
        $sourceWidth = imagesx($image);
        $sourceHeight = imagesy($image);
        imagedestroy($image);

        if ($sourceWidth < 1 || $sourceHeight < 1) {
            throw new RuntimeException('Das Bild konnte nicht verarbeitet werden.');
        }
    }

    private function applyJpegOrientation(\GdImage $image, string $path, string $mimeType): \GdImage
    {
        if ($mimeType !== 'image/jpeg' || !function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = $this->jpegOrientation($path);

        return match ($orientation) {
            2 => $this->flippedImage($image, IMG_FLIP_HORIZONTAL),
            3 => $this->rotatedImage($image, 180),
            4 => $this->flippedImage($image, IMG_FLIP_VERTICAL),
            5 => $this->flippedImage($this->rotatedImage($image, -90), IMG_FLIP_HORIZONTAL),
            6 => $this->rotatedImage($image, -90),
            7 => $this->flippedImage($this->rotatedImage($image, 90), IMG_FLIP_HORIZONTAL),
            8 => $this->rotatedImage($image, 90),
            default => $image,
        };
    }

    private function jpegOrientation(string $path): int
    {
        $exif = @exif_read_data($path);

        if (!is_array($exif)) {
            return 1;
        }

        $orientation = $exif['Orientation'] ?? null;

        if (!is_int($orientation) && !(is_string($orientation) && ctype_digit($orientation))) {
            return 1;
        }

        $orientation = (int) $orientation;

        return $orientation >= 1 && $orientation <= 8 ? $orientation : 1;
    }

    private function rotatedImage(\GdImage $image, int $angle): \GdImage
    {
        $rotated = imagerotate($image, $angle, 0);
        imagedestroy($image);

        if (!$rotated instanceof \GdImage) {
            throw new RuntimeException('Das Thumbnail konnte nicht ausgerichtet werden.');
        }

        return $rotated;
    }

    private function flippedImage(\GdImage $image, int $mode): \GdImage
    {
        if (!imageflip($image, $mode)) {
            imagedestroy($image);
            throw new RuntimeException('Das Thumbnail konnte nicht ausgerichtet werden.');
        }

        return $image;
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
