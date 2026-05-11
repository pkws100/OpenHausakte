<?php

declare(strict_types=1);

namespace OpenHausakte\Services;

use RuntimeException;

final class ImageThumbnailService
{
    private const THUMBNAIL_MAX_EDGE = 320;
    private const JPEG_QUALITY = 78;
    private const IMAGE_MAX_WIDTH = 8000;
    private const IMAGE_MAX_HEIGHT = 8000;
    private const IMAGE_MAX_PIXELS = 36000000;

    public function thumbnailFor(string $storagePath, string $namespace, int $ownerId): string
    {
        $sourcePath = $this->sourcePath($storagePath);
        $sourceMtime = filemtime($sourcePath);

        if ($sourceMtime === false) {
            throw new RuntimeException('Das Bild konnte nicht gelesen werden.');
        }

        $cacheDirectory = $this->cacheDirectory($namespace, $ownerId);
        $cachePath = $cacheDirectory . '/' . sha1($storagePath . '|' . $sourceMtime . '|' . self::THUMBNAIL_MAX_EDGE) . '.jpg';

        if (is_file($cachePath) && filesize($cachePath) !== false && (int) filesize($cachePath) > 0) {
            $cachedSize = @getimagesize($cachePath);

            if (is_array($cachedSize) && ($cachedSize['mime'] ?? '') === 'image/jpeg') {
                return $cachePath;
            }

            @unlink($cachePath);
        }

        if (!is_dir($cacheDirectory) && !@mkdir($cacheDirectory, 0775, true) && !is_dir($cacheDirectory)) {
            throw new RuntimeException('Das Thumbnail-Verzeichnis konnte nicht erstellt werden.');
        }

        $this->assertSafeImageDimensions($sourcePath);

        $image = $this->createImage($sourcePath);
        $thumbnail = $this->resampledImage($image);
        imagedestroy($image);
        $temporaryPath = $cacheDirectory . '/.' . bin2hex(random_bytes(12)) . '.tmp';

        try {
            if (!imagejpeg($thumbnail, $temporaryPath, self::JPEG_QUALITY)) {
                throw new RuntimeException('Das Thumbnail konnte nicht gespeichert werden.');
            }
        } catch (RuntimeException $exception) {
            @unlink($temporaryPath);
            throw $exception;
        } finally {
            imagedestroy($thumbnail);
        }

        $fileSize = filesize($temporaryPath);

        if ($fileSize === false || $fileSize <= 0) {
            @unlink($temporaryPath);
            throw new RuntimeException('Das Thumbnail konnte nicht gespeichert werden.');
        }

        if (!@rename($temporaryPath, $cachePath)) {
            @unlink($temporaryPath);
            throw new RuntimeException('Das Thumbnail konnte nicht gespeichert werden.');
        }

        return $cachePath;
    }

    private function sourcePath(string $storagePath): string
    {
        if ($storagePath === '' || str_contains($storagePath, "\0") || str_starts_with($storagePath, '/') || str_contains($storagePath, '..')) {
            throw new RuntimeException('Ungueltiger Speicherpfad.');
        }

        $storageRoot = $this->storageRoot();
        $sourcePath = $storageRoot . '/' . ltrim($storagePath, '/');
        $realSourcePath = realpath($sourcePath);
        $realStorageRoot = realpath($storageRoot);

        if ($realSourcePath === false || $realStorageRoot === false || !str_starts_with($realSourcePath, $realStorageRoot . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Ungueltiger Speicherpfad.');
        }

        if (!is_file($realSourcePath)) {
            throw new RuntimeException('Das Bild wurde nicht gefunden.');
        }

        return $realSourcePath;
    }

    private function cacheDirectory(string $namespace, int $ownerId): string
    {
        if (!preg_match('/^[a-z0-9_-]+$/', $namespace)) {
            throw new RuntimeException('Ungueltiger Thumbnail-Namespace.');
        }

        return $this->storageRoot() . '/cache/thumbnails/' . $namespace . '/' . max(1, $ownerId);
    }

    private function createImage(string $path): \GdImage
    {
        $mimeType = $this->mimeType($path);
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
            throw new RuntimeException('Das Bild ist zu gross.');
        }
    }

    private function resampledImage(\GdImage $image): \GdImage
    {
        $sourceWidth = imagesx($image);
        $sourceHeight = imagesy($image);

        if ($sourceWidth < 1 || $sourceHeight < 1) {
            throw new RuntimeException('Das Bild konnte nicht verarbeitet werden.');
        }

        $scale = min(1.0, self::THUMBNAIL_MAX_EDGE / max($sourceWidth, $sourceHeight));
        $targetWidth = max(1, (int) round($sourceWidth * $scale));
        $targetHeight = max(1, (int) round($sourceHeight * $scale));
        $thumbnail = imagecreatetruecolor($targetWidth, $targetHeight);

        if (!$thumbnail instanceof \GdImage) {
            throw new RuntimeException('Das Thumbnail konnte nicht vorbereitet werden.');
        }

        $white = imagecolorallocate($thumbnail, 255, 255, 255);

        if ($white === false) {
            imagedestroy($thumbnail);
            throw new RuntimeException('Das Thumbnail konnte nicht vorbereitet werden.');
        }

        imagefilledrectangle($thumbnail, 0, 0, $targetWidth, $targetHeight, $white);

        if (!imagecopyresampled($thumbnail, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight)) {
            imagedestroy($thumbnail);
            throw new RuntimeException('Das Thumbnail konnte nicht verkleinert werden.');
        }

        return $thumbnail;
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

    private function storageRoot(): string
    {
        return dirname(__DIR__, 2) . '/storage';
    }
}
