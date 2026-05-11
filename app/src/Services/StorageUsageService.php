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
        $seen = [];
        $totalBytes = 0;

        foreach ($this->storageFilesForUser($user) as $file) {
            $storagePath = (string) ($file['storage_path'] ?? '');

            if ($storagePath === '' || isset($seen[$storagePath])) {
                continue;
            }

            $absolutePath = $this->absoluteStoragePath($storagePath);

            if ($absolutePath === null || !is_file($absolutePath)) {
                continue;
            }

            $seen[$storagePath] = true;
            $fileSize = filesize($absolutePath);
            $totalBytes += $fileSize === false ? 0 : max(0, (int) $fileSize);
        }

        return [
            'file_count' => count($seen),
            'total_bytes' => $totalBytes,
        ];
    }

    /**
     * @return array<int, array{storage_path: string}>
     */
    private function storageFilesForUser(array $user): array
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
            SELECT d.storage_path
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

            SELECT o.thumbnail_storage_path AS storage_path
            FROM objects o
            ' . $permissionJoin(2) . '
            WHERE o.is_active = 1
                AND o.thumbnail_storage_path IS NOT NULL
                AND o.thumbnail_storage_path <> ""

            UNION ALL

            SELECT r.photo_path AS storage_path
            FROM rooms r
            INNER JOIN objects o ON o.id = r.object_id
            ' . $permissionJoin(3) . '
            WHERE r.is_active = 1
                AND o.is_active = 1
                AND r.photo_path IS NOT NULL
                AND r.photo_path <> ""

            UNION ALL

            SELECT a.main_photo_path AS storage_path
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

            SELECT a.nameplate_photo_path AS storage_path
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
}
