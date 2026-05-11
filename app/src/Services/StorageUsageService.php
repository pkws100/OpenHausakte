<?php

declare(strict_types=1);

namespace OpenHausakte\Services;

use OpenHausakte\Core\Database;
use PDO;

final class StorageUsageService
{
    private string $storageRoot;

    public function __construct(?string $storageRoot = null)
    {
        $root = rtrim($storageRoot ?? dirname(__DIR__, 2) . '/storage', '/');
        $resolvedRoot = realpath($root);
        $this->storageRoot = rtrim($resolvedRoot === false ? $root : $resolvedRoot, '/');
    }

    /**
     * @return array{file_count: int, total_bytes: int}
     */
    public function statsForUser(array $user): array
    {
        $totalBytes = 0;
        $files = $this->filesForUser($user);

        foreach ($files as $file) {
            $totalBytes += (int) $file['size_bytes'];
        }

        return [
            'file_count' => count($files),
            'total_bytes' => $totalBytes,
        ];
    }

    /**
     * @return array{
     *     summary: array{file_count: int, total_bytes: int, total_label: string},
     *     volume: array{free_bytes: int, total_bytes: int, free_label: string, total_label: string, used_percent: int},
     *     type_groups: array<int, array{type_label: string, file_count: int, total_bytes: int, total_label: string, percent: int}>,
     *     files: array<int, array{display_name: string, source_label: string, context_label: string, context_url: string, download_url: ?string, type_label: string, size_bytes: int, size_label: string, updated_at: string}>
     * }
     */
    public function overviewForUser(array $user): array
    {
        $files = $this->filesForUser($user);
        $totalBytes = array_sum(array_map(static fn (array $file): int => (int) $file['size_bytes'], $files));
        $typeGroups = [];

        foreach ($files as $file) {
            $type = (string) $file['type_label'];
            $typeGroups[$type] ??= [
                'type_label' => $type,
                'file_count' => 0,
                'total_bytes' => 0,
            ];
            $typeGroups[$type]['file_count']++;
            $typeGroups[$type]['total_bytes'] += (int) $file['size_bytes'];
        }

        $typeGroups = array_values(array_map(
            fn (array $group): array => [
                'type_label' => (string) $group['type_label'],
                'file_count' => (int) $group['file_count'],
                'total_bytes' => (int) $group['total_bytes'],
                'total_label' => $this->formatBytes((int) $group['total_bytes']),
                'percent' => $totalBytes > 0 ? (int) round(((int) $group['total_bytes'] / $totalBytes) * 100) : 0,
            ],
            $typeGroups
        ));

        usort($typeGroups, static function (array $left, array $right): int {
            return ((int) $right['total_bytes'] <=> (int) $left['total_bytes'])
                ?: strcmp((string) $left['type_label'], (string) $right['type_label']);
        });

        usort($files, static function (array $left, array $right): int {
            return ((int) $right['size_bytes'] <=> (int) $left['size_bytes'])
                ?: strcmp((string) $left['display_name'], (string) $right['display_name']);
        });

        $volumeTotal = $this->diskTotalBytes();
        $volumeFree = $this->diskFreeBytes();
        $volumeUsed = max(0, $volumeTotal - $volumeFree);

        return [
            'summary' => [
                'file_count' => count($files),
                'total_bytes' => $totalBytes,
                'total_label' => $this->formatBytes($totalBytes),
            ],
            'volume' => [
                'free_bytes' => $volumeFree,
                'total_bytes' => $volumeTotal,
                'free_label' => $this->formatBytes($volumeFree),
                'total_label' => $this->formatBytes($volumeTotal),
                'used_percent' => $volumeTotal > 0 ? (int) round(($volumeUsed / $volumeTotal) * 100) : 0,
            ],
            'type_groups' => $typeGroups,
            'files' => $files,
        ];
    }

    public function formatBytes(int $bytes): string
    {
        $bytes = max(0, $bytes);
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $value = (float) $bytes;
        $unitIndex = 0;

        while ($value >= 1024.0 && $unitIndex < count($units) - 1) {
            $value /= 1024.0;
            $unitIndex++;
        }

        if ($unitIndex === 0) {
            return (string) $bytes . ' B';
        }

        $precision = $value >= 10 ? 1 : 2;

        return rtrim(rtrim(number_format($value, $precision, ',', '.'), '0'), ',') . ' ' . $units[$unitIndex];
    }

    /**
     * @return array<int, array{display_name: string, source_label: string, context_label: string, context_url: string, download_url: ?string, type_label: string, size_bytes: int, size_label: string, updated_at: string}>
     */
    private function filesForUser(array $user): array
    {
        $seen = [];
        $files = [];

        foreach ($this->storageRowsForUser($user) as $row) {
            $storagePath = (string) ($row['storage_path'] ?? '');

            if ($storagePath === '') {
                continue;
            }

            $absolutePath = $this->absoluteStoragePath($storagePath);

            if ($absolutePath === null || !is_file($absolutePath)) {
                continue;
            }

            if (isset($seen[$absolutePath])) {
                continue;
            }

            $fileSize = filesize($absolutePath);
            $sizeBytes = $fileSize === false ? 0 : max(0, (int) $fileSize);
            $seen[$absolutePath] = true;
            $displayName = trim((string) ($row['display_name'] ?? ''));
            $contextLabel = trim((string) ($row['context_label'] ?? ''));

            $files[] = [
                'display_name' => $displayName !== '' ? $displayName : basename($absolutePath),
                'source_label' => trim((string) ($row['source_label'] ?? 'Datei')) ?: 'Datei',
                'context_label' => $contextLabel !== '' ? $contextLabel : 'OpenHausakte',
                'context_url' => $this->safeInternalUrl((string) ($row['context_url'] ?? '')),
                'download_url' => $this->nullableInternalUrl((string) ($row['download_url'] ?? '')),
                'type_label' => $this->typeLabel($absolutePath, (string) ($row['declared_mime'] ?? '')),
                'size_bytes' => $sizeBytes,
                'size_label' => $this->formatBytes($sizeBytes),
                'updated_at' => (string) ($row['updated_at'] ?? ''),
            ];
        }

        return $files;
    }

    /**
     * @return array<int, array{storage_path: string}>
     */
    private function storageRowsForUser(array $user): array
    {
        $isAdmin = ($user['role'] ?? 'user') === 'admin';
        $params = [];

        $permissionJoin = static function (int $index) use ($isAdmin, $user, &$params): string {
            if ($isAdmin) {
                return '';
            }

            $alias = 'uop' . $index;
            $placeholder = 'permission_user_id_' . $index;
            $params[$placeholder] = (int) $user['id'];

            return sprintf(
                'INNER JOIN user_object_permissions %s ON %s.object_id = o.id AND %s.user_id = :%s',
                $alias,
                $alias,
                $alias,
                $placeholder
            );
        };

        $sql = '
            SELECT
                d.storage_path,
                COALESCE(NULLIF(d.title, ""), NULLIF(d.original_filename, ""), d.stored_filename, "Dokument") AS display_name,
                "Dokument" AS source_label,
                TRIM(BOTH " / " FROM CONCAT_WS(" / ", o.name, COALESCE(asset_room.name, room_doc.name), a.name)) AS context_label,
                CASE
                    WHEN d.related_type = "asset" THEN CONCAT("/assets/show?id=", a.id)
                    WHEN d.related_type = "room" THEN CONCAT("/assets?room_id=", room_doc.id)
                    WHEN d.related_type = "object" THEN CONCAT("/objects/show?id=", object_doc.id)
                    ELSE "/dashboard"
                END AS context_url,
                CASE
                    WHEN d.related_type IN ("asset", "room") THEN CONCAT("/documents/download?id=", d.id)
                    ELSE NULL
                END AS download_url,
                d.mime_type AS declared_mime,
                d.updated_at
            FROM documents d
            LEFT JOIN assets a ON d.related_type = "asset" AND a.id = d.related_id
            LEFT JOIN rooms asset_room ON asset_room.id = a.room_id
            LEFT JOIN rooms room_doc ON d.related_type = "room" AND room_doc.id = d.related_id
            LEFT JOIN objects object_doc ON d.related_type = "object" AND object_doc.id = d.related_id
            INNER JOIN objects o ON o.id = COALESCE(asset_room.object_id, room_doc.object_id, object_doc.id)
            ' . $permissionJoin(1) . '
            WHERE d.is_active = 1
                AND o.is_active = 1
                AND (d.related_type <> "asset" OR (a.is_active = 1 AND asset_room.is_active = 1))
                AND (d.related_type <> "room" OR room_doc.is_active = 1)
                AND (d.related_type <> "object" OR object_doc.is_active = 1)
                AND d.storage_path IS NOT NULL
                AND d.storage_path <> ""

            UNION ALL

            SELECT
                o.thumbnail_storage_path AS storage_path,
                CONCAT("Objekt-Thumbnail: ", o.name) AS display_name,
                "Objekt-Thumbnail" AS source_label,
                o.name AS context_label,
                CONCAT("/objects/show?id=", o.id) AS context_url,
                NULL AS download_url,
                o.thumbnail_mime_type AS declared_mime,
                o.updated_at
            FROM objects o
            ' . $permissionJoin(2) . '
            WHERE o.is_active = 1
                AND o.thumbnail_storage_path IS NOT NULL
                AND o.thumbnail_storage_path <> ""

            UNION ALL

            SELECT
                r.photo_path AS storage_path,
                CONCAT("Raumfoto: ", r.name) AS display_name,
                "Raumfoto" AS source_label,
                CONCAT_WS(" / ", o.name, r.name) AS context_label,
                CONCAT("/assets?room_id=", r.id) AS context_url,
                NULL AS download_url,
                "image/jpeg" AS declared_mime,
                r.updated_at
            FROM rooms r
            INNER JOIN objects o ON o.id = r.object_id
            ' . $permissionJoin(3) . '
            WHERE r.is_active = 1
                AND o.is_active = 1
                AND r.photo_path IS NOT NULL
                AND r.photo_path <> ""

            UNION ALL

            SELECT
                a.main_photo_path AS storage_path,
                CONCAT("Geraetefoto: ", a.name) AS display_name,
                "Geraete-Hauptfoto" AS source_label,
                CONCAT_WS(" / ", o.name, r.name, a.name) AS context_label,
                CONCAT("/assets/show?id=", a.id) AS context_url,
                NULL AS download_url,
                "image/jpeg" AS declared_mime,
                a.updated_at
            FROM assets a
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            ' . $permissionJoin(4) . '
            WHERE a.is_active = 1
                AND r.is_active = 1
                AND o.is_active = 1
                AND a.main_photo_path IS NOT NULL
                AND a.main_photo_path <> ""

            UNION ALL

            SELECT
                a.nameplate_photo_path AS storage_path,
                CONCAT("Typenschildfoto: ", a.name) AS display_name,
                "Typenschildfoto" AS source_label,
                CONCAT_WS(" / ", o.name, r.name, a.name) AS context_label,
                CONCAT("/assets/show?id=", a.id) AS context_url,
                NULL AS download_url,
                "image/jpeg" AS declared_mime,
                a.updated_at
            FROM assets a
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            ' . $permissionJoin(5) . '
            WHERE a.is_active = 1
                AND r.is_active = 1
                AND o.is_active = 1
                AND a.nameplate_photo_path IS NOT NULL
                AND a.nameplate_photo_path <> ""';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function absoluteStoragePath(string $storagePath): ?string
    {
        $storagePath = ltrim($storagePath, '/');

        if ($storagePath === '' || str_contains($storagePath, "\0")) {
            return null;
        }

        $path = $this->storageRoot . '/' . $storagePath;
        $realPath = realpath($path);

        if ($realPath === false || !str_starts_with($realPath, $this->storageRoot . '/')) {
            return null;
        }

        return $realPath;
    }

    private function typeLabel(string $absolutePath, string $declaredMime): string
    {
        $extension = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));

        return match ($extension) {
            'jpg', 'jpeg' => 'JPG',
            'png' => 'PNG',
            'pdf' => 'PDF',
            'webp' => 'WEBP',
            'avif' => 'AVIF',
            'txt' => 'TXT',
            default => match (strtolower($declaredMime)) {
                'image/jpeg' => 'JPG',
                'image/png' => 'PNG',
                'application/pdf' => 'PDF',
                'image/webp' => 'WEBP',
                'image/avif' => 'AVIF',
                'text/plain' => 'TXT',
                default => 'Sonstige',
            },
        };
    }

    private function safeInternalUrl(string $url): string
    {
        $url = trim($url);

        return str_starts_with($url, '/') && !str_starts_with($url, '//') ? $url : '/dashboard';
    }

    private function nullableInternalUrl(string $url): ?string
    {
        $url = trim($url);

        return str_starts_with($url, '/') && !str_starts_with($url, '//') ? $url : null;
    }

    private function diskFreeBytes(): int
    {
        if (!is_dir($this->storageRoot)) {
            return 0;
        }

        $bytes = disk_free_space($this->storageRoot);

        return $bytes === false ? 0 : max(0, (int) $bytes);
    }

    private function diskTotalBytes(): int
    {
        if (!is_dir($this->storageRoot)) {
            return 0;
        }

        $bytes = disk_total_space($this->storageRoot);

        return $bytes === false ? 0 : max(0, (int) $bytes);
    }
}
