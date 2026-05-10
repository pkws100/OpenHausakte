<?php

declare(strict_types=1);

namespace OpenHausakte\Repositories;

use OpenHausakte\Core\Database;
use PDO;

final class DocumentRepository
{
    public function allForAsset(int $assetId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT *
            FROM documents
            WHERE asset_id = :asset_id AND related_type = :related_type AND is_active = 1
            ORDER BY created_at DESC, original_filename ASC'
        );
        $statement->execute([
            'asset_id' => $assetId,
            'related_type' => 'asset',
        ]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function allForRoom(int $roomId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT *
            FROM documents
            WHERE related_type = :related_type AND related_id = :related_id AND is_active = 1
            ORDER BY created_at DESC, original_filename ASC'
        );
        $statement->execute([
            'related_type' => 'room',
            'related_id' => $roomId,
        ]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findForUser(int $id, array $user): ?array
    {
        $selectPermission = ($user['role'] ?? 'readonly') === 'admin' ? 'NULL AS permission_role' : 'uop.permission_role AS permission_role';
        $sql = 'SELECT d.*,
                a.name AS asset_name,
                a.room_id AS asset_room_id,
                COALESCE(asset_room.id, room_doc.id) AS room_id,
                COALESCE(asset_room.name, room_doc.name) AS room_name,
                COALESCE(asset_room.object_id, room_doc.object_id) AS object_id,
                o.name AS object_name, o.owner_user_id, ' . $selectPermission . '
            FROM documents d
            LEFT JOIN assets a ON d.related_type = "asset" AND a.id = d.related_id
            LEFT JOIN rooms asset_room ON asset_room.id = a.room_id
            LEFT JOIN rooms room_doc ON d.related_type = "room" AND room_doc.id = d.related_id
            INNER JOIN objects o ON o.id = COALESCE(asset_room.object_id, room_doc.object_id)
            ' . (($user['role'] ?? 'user') !== 'admin' ? 'INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id' : '') . '
            WHERE d.id = :id
                AND d.is_active = 1
                AND (d.related_type <> "asset" OR a.is_active = 1)
                AND COALESCE(asset_room.is_active, room_doc.is_active) = 1
                AND o.is_active = 1';
        $params = ['id' => $id];

        if (($user['role'] ?? 'user') !== 'admin') {
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' LIMIT 1';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        $document = $statement->fetch(PDO::FETCH_ASSOC);

        return $document ?: null;
    }

    public function create(int $assetId, int $userId, array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO documents (
                asset_id, related_type, related_id, document_type, original_filename,
                stored_filename, storage_path, mime_type, file_size, checksum_sha256,
                title, description, uploaded_by_user_id
            ) VALUES (
                :asset_id, :related_type, :related_id, :document_type, :original_filename,
                :stored_filename, :storage_path, :mime_type, :file_size, :checksum_sha256,
                :title, NULL, :uploaded_by_user_id
            )'
        );
        $statement->execute([
            'asset_id' => $assetId,
            'related_type' => 'asset',
            'related_id' => $assetId,
            'document_type' => $data['document_type'],
            'original_filename' => $data['original_filename'],
            'stored_filename' => $data['stored_filename'],
            'storage_path' => $data['storage_path'],
            'mime_type' => $data['mime_type'],
            'file_size' => $data['file_size'],
            'checksum_sha256' => $data['checksum_sha256'],
            'title' => $data['title'],
            'uploaded_by_user_id' => $userId,
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    public function createForRoom(int $roomId, int $userId, array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO documents (
                asset_id, related_type, related_id, document_type, original_filename,
                stored_filename, storage_path, mime_type, file_size, checksum_sha256,
                title, description, uploaded_by_user_id
            ) VALUES (
                NULL, :related_type, :related_id, :document_type, :original_filename,
                :stored_filename, :storage_path, :mime_type, :file_size, :checksum_sha256,
                :title, NULL, :uploaded_by_user_id
            )'
        );
        $statement->execute([
            'related_type' => 'room',
            'related_id' => $roomId,
            'document_type' => $data['document_type'],
            'original_filename' => $data['original_filename'],
            'stored_filename' => $data['stored_filename'],
            'storage_path' => $data['storage_path'],
            'mime_type' => $data['mime_type'],
            'file_size' => $data['file_size'],
            'checksum_sha256' => $data['checksum_sha256'],
            'title' => $data['title'],
            'uploaded_by_user_id' => $userId,
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    public function deactivate(int $id): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE documents SET is_active = 0, updated_at = NOW() WHERE id = :id AND is_active = 1'
        );
        $statement->execute(['id' => $id]);
    }
}
