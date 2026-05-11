<?php

declare(strict_types=1);

namespace OpenHausakte\Services;

use RuntimeException;

final class DocumentScanService
{
    private const UPLOAD_MAX_BYTES = 20 * 1024 * 1024;
    private const OUTPUT_MAX_BYTES = 10 * 1024 * 1024;
    private const OUTPUT_MAX_EDGE = 2000;
    private const IMAGE_MAX_WIDTH = 8000;
    private const IMAGE_MAX_HEIGHT = 8000;
    private const IMAGE_MAX_PIXELS = 36000000;
    private const JPEG_QUALITY = 78;
    private const JPEG_FALLBACK_QUALITY = 70;

    private const ALLOWED_IMAGE_MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/avif' => 'avif',
    ];

    private const ALLOWED_IMAGE_ORIGINAL_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'avif'];

    public function storeAssetScan(array $file, int $assetId): array
    {
        return $this->storeScan($file, 'uploads/documents/assets/' . $assetId);
    }

    public function storeRoomScan(array $file, int $roomId): array
    {
        return $this->storeScan($file, 'uploads/documents/rooms/' . $roomId);
    }

    private function storeScan(array $file, string $relativeDirectory): array
    {
        $metadata = $this->validateUpload($file);
        $this->assertSafeImageDimensions((string) $metadata['tmp_path']);

        $image = $this->createImage((string) $metadata['tmp_path'], (string) $metadata['mime_type']);
        $image = $this->applyJpegOrientation($image, (string) $metadata['tmp_path'], (string) $metadata['mime_type']);
        $scan = $this->optimizedScanImage($image);
        imagedestroy($image);

        $storedFilename = bin2hex(random_bytes(20)) . '.jpg';
        $storageDirectory = dirname(__DIR__, 2) . '/storage/' . $relativeDirectory;

        if (!is_dir($storageDirectory) && !@mkdir($storageDirectory, 0775, true) && !is_dir($storageDirectory)) {
            imagedestroy($scan);
            throw new RuntimeException('Das Upload-Verzeichnis konnte nicht erstellt werden.');
        }

        $storagePath = $relativeDirectory . '/' . $storedFilename;
        $targetPath = dirname(__DIR__, 2) . '/storage/' . $storagePath;

        try {
            $this->writeJpeg($scan, $targetPath);
        } finally {
            imagedestroy($scan);
        }

        $fileSize = filesize($targetPath);

        if ($fileSize === false || $fileSize <= 0) {
            @unlink($targetPath);
            throw new RuntimeException('Der Scan konnte nicht gespeichert werden.');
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

    private function optimizedScanImage(\GdImage $image): \GdImage
    {
        $sourceWidth = imagesx($image);
        $sourceHeight = imagesy($image);

        if ($sourceWidth < 1 || $sourceHeight < 1) {
            throw new RuntimeException('Das Bild konnte nicht verarbeitet werden.');
        }

        $scale = min(1.0, self::OUTPUT_MAX_EDGE / max($sourceWidth, $sourceHeight));
        $targetWidth = max(1, (int) round($sourceWidth * $scale));
        $targetHeight = max(1, (int) round($sourceHeight * $scale));
        $scan = imagecreatetruecolor($targetWidth, $targetHeight);

        if (!$scan instanceof \GdImage) {
            throw new RuntimeException('Der Scan konnte nicht vorbereitet werden.');
        }

        $white = imagecolorallocate($scan, 255, 255, 255);

        if ($white === false) {
            imagedestroy($scan);
            throw new RuntimeException('Der Scan konnte nicht vorbereitet werden.');
        }

        imagefilledrectangle($scan, 0, 0, $targetWidth, $targetHeight, $white);

        if (!imagecopyresampled($scan, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight)) {
            imagedestroy($scan);
            throw new RuntimeException('Das Bild konnte nicht verkleinert werden.');
        }

        @imagefilter($scan, IMG_FILTER_BRIGHTNESS, 5);
        @imagefilter($scan, IMG_FILTER_CONTRAST, -10);
        @imageconvolution($scan, [
            [-1, -1, -1],
            [-1, 16, -1],
            [-1, -1, -1],
        ], 8, 0);

        return $scan;
    }

    private function writeJpeg(\GdImage $image, string $targetPath): void
    {
        if (!imagejpeg($image, $targetPath, self::JPEG_QUALITY)) {
            throw new RuntimeException('Der Scan konnte nicht gespeichert werden.');
        }

        $fileSize = filesize($targetPath);

        if ($fileSize !== false && $fileSize > 0 && $fileSize <= self::OUTPUT_MAX_BYTES) {
            return;
        }

        @unlink($targetPath);

        if (!imagejpeg($image, $targetPath, self::JPEG_FALLBACK_QUALITY)) {
            throw new RuntimeException('Der Scan konnte nicht gespeichert werden.');
        }

        $fileSize = filesize($targetPath);

        if ($fileSize === false || $fileSize <= 0 || $fileSize > self::OUTPUT_MAX_BYTES) {
            @unlink($targetPath);
            throw new RuntimeException('Der optimierte Scan ist weiterhin groesser als 10 MB.');
        }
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
            throw new RuntimeException('Der Scan konnte nicht ausgerichtet werden.');
        }

        return $rotated;
    }

    private function flippedImage(\GdImage $image, int $mode): \GdImage
    {
        if (!imageflip($image, $mode)) {
            imagedestroy($image);
            throw new RuntimeException('Der Scan konnte nicht ausgerichtet werden.');
        }

        return $image;
    }

    private function validateUpload(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException($this->uploadErrorMessage((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)));
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');

        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Die hochgeladene Datei konnte nicht verifiziert werden.');
        }

        $size = (int) ($file['size'] ?? 0);

        if ($size <= 0 || $size > self::UPLOAD_MAX_BYTES) {
            throw new RuntimeException('Das Scan-Foto darf maximal 20 MB gross sein.');
        }

        $originalName = basename((string) ($file['name'] ?? 'scan'));
        $originalExtension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($originalExtension, self::ALLOWED_IMAGE_ORIGINAL_EXTENSIONS, true)) {
            throw new RuntimeException('Dieser Dateityp ist fuer den Scan nicht erlaubt.');
        }

        $mimeType = $this->mimeType($tmpPath);

        if (!array_key_exists($mimeType, self::ALLOWED_IMAGE_MIME_EXTENSIONS)) {
            throw new RuntimeException('Dieser MIME-Typ ist fuer den Scan nicht erlaubt.');
        }

        return [
            'tmp_path' => $tmpPath,
            'original_filename' => $originalName,
            'mime_type' => $mimeType,
            'file_size' => $size,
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
            UPLOAD_ERR_NO_FILE => 'Bitte ein Scan-Foto auswaehlen.',
            default => 'Der Scan-Upload ist fehlgeschlagen.',
        };
    }
}
