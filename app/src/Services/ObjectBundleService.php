<?php

declare(strict_types=1);

namespace OpenHausakte\Services;

use OpenHausakte\Core\AppVersion;
use OpenHausakte\Core\Database;
use OpenHausakte\Core\Env;
use OpenHausakte\Core\UploadManager;
use RuntimeException;
use Throwable;
use ZipArchive;

final class ObjectBundleService
{
    private const FORMAT_NAME = 'openhausakte_object_bundle';
    private const FORMAT_VERSION = 1;
    private const MAX_IMPORT_BYTES = 100 * 1024 * 1024;
    private const MAX_ZIP_ENTRIES = 2000;
    private const MAX_UNCOMPRESSED_BYTES = 256 * 1024 * 1024;

    private const ALLOWED_DOCUMENT_MIME_EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const ALLOWED_STATUSES = [
        'active',
        'defective',
        'repaired',
        'replaced',
        'disposed',
    ];

    public function __construct(private readonly UploadManager $uploadManager = new UploadManager())
    {
    }

    public function exportBundle(array $object, array $rooms): array
    {
        $directory = dirname(__DIR__, 2) . '/storage/exports';

        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Das Export-Verzeichnis konnte nicht erstellt werden.');
        }

        $filename = 'openhausakte-object-bundle-' . (int) $object['id'] . '-' . date('Ymd-His') . '.zip';
        $path = $directory . '/' . bin2hex(random_bytes(12)) . '-' . $filename;
        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Das Bundle-ZIP konnte nicht erstellt werden.');
        }

        $closed = false;

        try {
            $bundle = $this->bundlePayload($object, $rooms);

            $this->addJson($zip, 'manifest.json', $bundle['manifest']);
            $this->addJson($zip, 'data/object.json', $bundle['object']);
            $this->addJson($zip, 'data/rooms.json', $bundle['rooms']);
            $this->addJson($zip, 'data/assets.json', $bundle['assets']);
            $this->addJson($zip, 'data/documents.json', $bundle['documents']);
            $this->addJson($zip, 'data/asset_events.json', $bundle['asset_events']);
            $this->addJson($zip, 'data/maintenance_rules.json', $bundle['maintenance_rules']);
            $this->addJson($zip, 'data/maintenance_events.json', $bundle['maintenance_events']);
            $this->addText($zip, 'README.txt', $this->bundleReadme($object));

            foreach ($bundle['files'] as $zipPath => $absolutePath) {
                if (!$zip->addFile($absolutePath, $zipPath)) {
                    throw new RuntimeException('Eine Bundle-Datei konnte nicht hinzugefuegt werden.');
                }
            }

            $closed = $zip->close();
        } catch (Throwable $throwable) {
            if (!$closed) {
                $zip->close();
            }

            @unlink($path);

            if ($throwable instanceof RuntimeException) {
                throw $throwable;
            }

            throw new RuntimeException('Das Bundle-ZIP konnte nicht erstellt werden.', 0, $throwable);
        }

        if ($closed !== true) {
            @unlink($path);
            throw new RuntimeException('Das Bundle-ZIP konnte nicht abgeschlossen werden.');
        }

        return [
            'path' => $path,
            'filename' => $filename,
        ];
    }

    public function importBundle(array $file, int $adminUserId): int
    {
        $this->validateUploadedBundle($file);

        $tempDirectory = $this->temporaryImportDirectory();
        $copiedFiles = [];

        try {
            $this->extractZip((string) $file['tmp_name'], $tempDirectory);

            $manifest = $this->readJsonFile($tempDirectory, 'manifest.json');
            $this->assertManifest($manifest);

            $object = $this->readJsonFile($tempDirectory, 'data/object.json');
            $rooms = $this->readJsonFile($tempDirectory, 'data/rooms.json');
            $assets = $this->readJsonFile($tempDirectory, 'data/assets.json');
            $documents = $this->readJsonFile($tempDirectory, 'data/documents.json');
            $assetEvents = $this->readJsonFile($tempDirectory, 'data/asset_events.json');
            $maintenanceRules = $this->readJsonFile($tempDirectory, 'data/maintenance_rules.json');
            $maintenanceEvents = $this->readJsonFile($tempDirectory, 'data/maintenance_events.json');

            $validated = $this->validateImportData(
                $tempDirectory,
                $object,
                $rooms,
                $assets,
                $documents,
                $assetEvents,
                $maintenanceRules,
                $maintenanceEvents
            );

            $newObjectId = $this->insertBundleData($validated, $adminUserId, $tempDirectory, $copiedFiles);
        } catch (Throwable $throwable) {
            $this->removeFiles($copiedFiles);

            if ($throwable instanceof RuntimeException) {
                throw $throwable;
            }

            throw new RuntimeException('Das Bundle konnte nicht importiert werden.', 0, $throwable);
        } finally {
            $this->removeDirectory($tempDirectory);
        }

        return $newObjectId;
    }

    private function bundlePayload(array $object, array $rooms): array
    {
        $files = [];
        $objectData = $this->objectData($object);

        if (!empty($object['thumbnail_storage_path'])) {
            $thumbnailZipPath = 'files/thumbnails/object-' . (int) $object['id'] . '.jpg';
            $files[$thumbnailZipPath] = $this->requiredStorageFile((string) $object['thumbnail_storage_path']);
            $objectData['thumbnail'] = [
                'original_filename' => $object['thumbnail_original_filename'] ?? null,
                'stored_filename' => $object['thumbnail_stored_filename'] ?? null,
                'mime_type' => $object['thumbnail_mime_type'] ?? 'image/jpeg',
                'file_size' => $object['thumbnail_file_size'] ?? null,
                'bundle_path' => $thumbnailZipPath,
            ];
        }

        $roomData = [];
        $assetData = [];
        $documentData = [];
        $assetEventData = [];
        $maintenanceRuleData = [];
        $maintenanceEventData = [];
        $includedMaintenanceRuleIds = [];

        foreach ($rooms as $room) {
            $roomData[] = [
                'old_id' => (int) $room['id'],
                'name' => (string) $room['name'],
                'description' => $room['description'] ?? null,
                'sort_order' => (int) ($room['sort_order'] ?? 0),
            ];

            foreach (($room['documents'] ?? []) as $document) {
                $documentData[] = $this->documentData($document, 'room', (int) $room['id'], $files);
            }

            foreach (($room['assets'] ?? []) as $asset) {
                $assetData[] = [
                    'old_id' => (int) $asset['id'],
                    'old_room_id' => (int) $room['id'],
                    'category_name' => $asset['category_name'] ?? null,
                    'name' => (string) $asset['name'],
                    'manufacturer' => $asset['manufacturer'] ?? null,
                    'model' => $asset['model'] ?? null,
                    'serial_number' => $asset['serial_number'] ?? null,
                    'inventory_number' => $asset['inventory_number'] ?? null,
                    'purchase_date' => $asset['purchase_date'] ?? null,
                    'install_date' => $asset['install_date'] ?? null,
                    'warranty_until' => $asset['warranty_until'] ?? null,
                    'status' => $asset['status'] ?? 'active',
                    'condition_note' => $asset['condition_note'] ?? null,
                    'notes' => $asset['notes'] ?? null,
                ];

                foreach (($asset['documents'] ?? []) as $document) {
                    $documentData[] = $this->documentData($document, 'asset', (int) $asset['id'], $files);
                }

                foreach (($asset['events'] ?? []) as $event) {
                    $assetEventData[] = [
                        'old_id' => (int) $event['id'],
                        'old_asset_id' => (int) $asset['id'],
                        'event_type' => (string) $event['event_type'],
                        'event_date' => (string) $event['event_date'],
                        'title' => (string) $event['title'],
                        'description' => $event['description'] ?? null,
                        'cost_amount' => $event['cost_amount'] ?? null,
                        'cost_currency' => $event['cost_currency'] ?? null,
                    ];
                }

                foreach (($asset['maintenance_rules'] ?? []) as $rule) {
                    $includedMaintenanceRuleIds[(int) $rule['id']] = true;
                    $maintenanceRuleData[] = [
                        'old_id' => (int) $rule['id'],
                        'old_asset_id' => (int) $asset['id'],
                        'title' => (string) $rule['title'],
                        'description' => $rule['description'] ?? null,
                        'interval_value' => (int) $rule['interval_value'],
                        'interval_unit' => (string) $rule['interval_unit'],
                        'last_done_at' => $rule['last_done_at'] ?? null,
                        'next_due_at' => $rule['next_due_at'] ?? null,
                    ];
                }

                foreach (($asset['maintenance_events'] ?? []) as $event) {
                    $oldRuleId = isset($event['maintenance_rule_id']) ? (int) $event['maintenance_rule_id'] : null;

                    $maintenanceEventData[] = [
                        'old_id' => (int) $event['id'],
                        'old_maintenance_rule_id' => $oldRuleId !== null && isset($includedMaintenanceRuleIds[$oldRuleId]) ? $oldRuleId : null,
                        'old_asset_id' => (int) $asset['id'],
                        'done_at' => (string) $event['done_at'],
                        'title' => $event['title'] ?? null,
                        'done_by' => $event['done_by'] ?? null,
                        'cost_amount' => $event['cost_amount'] ?? null,
                        'cost_currency' => $event['cost_currency'] ?? null,
                        'note' => $event['note'] ?? null,
                    ];
                }
            }
        }

        $manifest = [
            'format_name' => self::FORMAT_NAME,
            'format_version' => self::FORMAT_VERSION,
            'app_version' => AppVersion::version(),
            'export_created_at' => date('c'),
            'source_object_name' => (string) $object['name'],
        ];

        $appUrl = trim((string) Env::get('APP_URL', ''));

        if ($appUrl !== '') {
            $manifest['source_app_url'] = $appUrl;
        }

        return [
            'manifest' => $manifest,
            'object' => $objectData,
            'rooms' => $roomData,
            'assets' => $assetData,
            'documents' => $documentData,
            'asset_events' => $assetEventData,
            'maintenance_rules' => $maintenanceRuleData,
            'maintenance_events' => $maintenanceEventData,
            'files' => $files,
        ];
    }

    private function objectData(array $object): array
    {
        return [
            'old_id' => (int) $object['id'],
            'name' => (string) $object['name'],
            'address_line1' => $object['address_line1'] ?? null,
            'address_line2' => $object['address_line2'] ?? null,
            'postal_code' => $object['postal_code'] ?? null,
            'city' => $object['city'] ?? null,
            'country' => $object['country'] ?? null,
            'description' => $object['description'] ?? null,
            'thumbnail' => null,
        ];
    }

    private function documentData(array $document, string $relatedType, int $relatedId, array &$files): array
    {
        $extension = $this->extensionForDocument($document);
        $zipPath = 'files/documents/' . $relatedType . '-' . (int) $relatedId . '-document-' . (int) $document['id'] . '.' . $extension;
        $files[$zipPath] = $this->requiredStorageFile((string) $document['storage_path']);

        return [
            'old_id' => (int) $document['id'],
            'related_type' => $relatedType,
            'old_related_id' => $relatedId,
            'document_type' => (string) ($document['document_type'] ?? 'other'),
            'original_filename' => (string) $document['original_filename'],
            'stored_filename' => (string) $document['stored_filename'],
            'bundle_path' => $zipPath,
            'mime_type' => (string) $document['mime_type'],
            'file_size' => (int) $document['file_size'],
            'checksum_sha256' => (string) $document['checksum_sha256'],
            'title' => $document['title'] ?? null,
            'description' => $document['description'] ?? null,
        ];
    }

    private function insertBundleData(array $data, int $adminUserId, string $tempDirectory, array &$copiedFiles): int
    {
        $pdo = Database::connection();
        $roomMap = [];
        $assetMap = [];
        $ruleMap = [];

        try {
            $pdo->beginTransaction();

            $object = $data['object'];
            $objectName = $this->importObjectName((string) $object['name']);
            $objectStatement = $pdo->prepare(
                'INSERT INTO objects (
                    owner_user_id, name, address_line1, address_line2,
                    postal_code, city, country, description
                ) VALUES (
                    :owner_user_id, :name, :address_line1, :address_line2,
                    :postal_code, :city, :country, :description
                )'
            );
            $objectStatement->execute([
                'owner_user_id' => $adminUserId,
                'name' => $objectName,
                'address_line1' => $object['address_line1'],
                'address_line2' => $object['address_line2'],
                'postal_code' => $object['postal_code'],
                'city' => $object['city'],
                'country' => $object['country'],
                'description' => $object['description'],
            ]);
            $newObjectId = (int) $pdo->lastInsertId();

            $permission = $pdo->prepare(
                'INSERT INTO user_object_permissions (user_id, object_id, permission_role, created_at, updated_at)
                VALUES (:user_id, :object_id, :permission_role, NOW(), NOW())
                ON DUPLICATE KEY UPDATE permission_role = VALUES(permission_role), updated_at = NOW()'
            );
            $permission->execute([
                'user_id' => $adminUserId,
                'object_id' => $newObjectId,
                'permission_role' => 'manager',
            ]);

            if (is_array($object['thumbnail'])) {
                $thumbnail = $this->copyBundleFile(
                    $tempDirectory,
                    (string) $object['thumbnail']['bundle_path'],
                    'uploads/thumbnails/objects/' . $newObjectId,
                    'jpg',
                    $copiedFiles
                );
                $thumbnailUpdate = $pdo->prepare(
                    'UPDATE objects
                    SET thumbnail_original_filename = :original_filename,
                        thumbnail_stored_filename = :stored_filename,
                        thumbnail_mime_type = :mime_type,
                        thumbnail_file_size = :file_size,
                        thumbnail_storage_path = :storage_path,
                        updated_at = NOW()
                    WHERE id = :id'
                );
                $thumbnailUpdate->execute([
                    'id' => $newObjectId,
                    'original_filename' => $object['thumbnail']['original_filename'],
                    'stored_filename' => $thumbnail['stored_filename'],
                    'mime_type' => 'image/jpeg',
                    'file_size' => $thumbnail['file_size'],
                    'storage_path' => $thumbnail['storage_path'],
                ]);
            }

            $roomStatement = $pdo->prepare(
                'INSERT INTO rooms (object_id, name, description, sort_order, qr_token)
                VALUES (:object_id, :name, :description, :sort_order, :qr_token)'
            );

            foreach ($data['rooms'] as $room) {
                $roomStatement->execute([
                    'object_id' => $newObjectId,
                    'name' => $room['name'],
                    'description' => $room['description'],
                    'sort_order' => $room['sort_order'],
                    'qr_token' => $this->qrToken(),
                ]);
                $roomMap[(int) $room['old_id']] = (int) $pdo->lastInsertId();
            }

            $assetStatement = $pdo->prepare(
                'INSERT INTO assets (
                    room_id, category_id, name, manufacturer, model, serial_number,
                    inventory_number, purchase_date, install_date, warranty_until,
                    status, condition_note, notes, qr_token
                ) VALUES (
                    :room_id, :category_id, :name, :manufacturer, :model, :serial_number,
                    :inventory_number, :purchase_date, :install_date, :warranty_until,
                    :status, :condition_note, :notes, :qr_token
                )'
            );

            foreach ($data['assets'] as $asset) {
                $assetStatement->execute([
                    'room_id' => $roomMap[(int) $asset['old_room_id']],
                    'category_id' => $this->categoryIdByName($asset['category_name']),
                    'name' => $asset['name'],
                    'manufacturer' => $asset['manufacturer'],
                    'model' => $asset['model'],
                    'serial_number' => $asset['serial_number'],
                    'inventory_number' => $asset['inventory_number'],
                    'purchase_date' => $asset['purchase_date'],
                    'install_date' => $asset['install_date'],
                    'warranty_until' => $asset['warranty_until'],
                    'status' => $asset['status'],
                    'condition_note' => $asset['condition_note'],
                    'notes' => $asset['notes'],
                    'qr_token' => $this->qrToken(),
                ]);
                $assetMap[(int) $asset['old_id']] = (int) $pdo->lastInsertId();
            }

            $documentStatement = $pdo->prepare(
                'INSERT INTO documents (
                    asset_id, related_type, related_id, document_type, original_filename,
                    stored_filename, storage_path, mime_type, file_size, checksum_sha256,
                    title, description, uploaded_by_user_id
                ) VALUES (
                    :asset_id, :related_type, :related_id, :document_type, :original_filename,
                    :stored_filename, :storage_path, :mime_type, :file_size, :checksum_sha256,
                    :title, :description, :uploaded_by_user_id
                )'
            );

            foreach ($data['documents'] as $document) {
                $relatedType = (string) $document['related_type'];
                $newRelatedId = $relatedType === 'room'
                    ? $roomMap[(int) $document['old_related_id']]
                    : $assetMap[(int) $document['old_related_id']];
                $relativeDirectory = $relatedType === 'room'
                    ? 'uploads/documents/rooms/' . $newRelatedId
                    : 'uploads/documents/assets/' . $newRelatedId;
                $stored = $this->copyBundleFile(
                    $tempDirectory,
                    (string) $document['bundle_path'],
                    $relativeDirectory,
                    self::ALLOWED_DOCUMENT_MIME_EXTENSIONS[(string) $document['mime_type']],
                    $copiedFiles
                );

                $documentStatement->execute([
                    'asset_id' => $relatedType === 'asset' ? $newRelatedId : null,
                    'related_type' => $relatedType,
                    'related_id' => $newRelatedId,
                    'document_type' => $document['document_type'],
                    'original_filename' => $document['original_filename'],
                    'stored_filename' => $stored['stored_filename'],
                    'storage_path' => $stored['storage_path'],
                    'mime_type' => $document['mime_type'],
                    'file_size' => $stored['file_size'],
                    'checksum_sha256' => hash_file('sha256', $this->uploadManager->absolutePath($stored['storage_path'])),
                    'title' => $document['title'],
                    'description' => $document['description'],
                    'uploaded_by_user_id' => $adminUserId,
                ]);
            }

            $eventStatement = $pdo->prepare(
                'INSERT INTO asset_events (
                    asset_id, event_type, event_date, title, description,
                    cost_amount, cost_currency, created_by_user_id
                ) VALUES (
                    :asset_id, :event_type, :event_date, :title, :description,
                    :cost_amount, :cost_currency, :created_by_user_id
                )'
            );

            foreach ($data['asset_events'] as $event) {
                $eventStatement->execute([
                    'asset_id' => $assetMap[(int) $event['old_asset_id']],
                    'event_type' => $event['event_type'],
                    'event_date' => $event['event_date'],
                    'title' => $event['title'],
                    'description' => $event['description'],
                    'cost_amount' => $event['cost_amount'],
                    'cost_currency' => $event['cost_currency'],
                    'created_by_user_id' => $adminUserId,
                ]);
            }

            $ruleStatement = $pdo->prepare(
                'INSERT INTO maintenance_rules (
                    asset_id, title, description, interval_value, interval_unit,
                    last_done_at, next_due_at
                ) VALUES (
                    :asset_id, :title, :description, :interval_value, :interval_unit,
                    :last_done_at, :next_due_at
                )'
            );

            foreach ($data['maintenance_rules'] as $rule) {
                $ruleStatement->execute([
                    'asset_id' => $assetMap[(int) $rule['old_asset_id']],
                    'title' => $rule['title'],
                    'description' => $rule['description'],
                    'interval_value' => $rule['interval_value'],
                    'interval_unit' => $rule['interval_unit'],
                    'last_done_at' => $rule['last_done_at'],
                    'next_due_at' => $rule['next_due_at'],
                ]);
                $ruleMap[(int) $rule['old_id']] = (int) $pdo->lastInsertId();
            }

            $maintenanceEventStatement = $pdo->prepare(
                'INSERT INTO maintenance_events (
                    maintenance_rule_id, asset_id, done_at, title, done_by,
                    cost_amount, cost_currency, note, created_by_user_id
                ) VALUES (
                    :maintenance_rule_id, :asset_id, :done_at, :title, :done_by,
                    :cost_amount, :cost_currency, :note, :created_by_user_id
                )'
            );

            foreach ($data['maintenance_events'] as $event) {
                $oldRuleId = $event['old_maintenance_rule_id'];
                $maintenanceEventStatement->execute([
                    'maintenance_rule_id' => $oldRuleId === null ? null : $ruleMap[(int) $oldRuleId],
                    'asset_id' => $assetMap[(int) $event['old_asset_id']],
                    'done_at' => $event['done_at'],
                    'title' => $event['title'],
                    'done_by' => $event['done_by'],
                    'cost_amount' => $event['cost_amount'],
                    'cost_currency' => $event['cost_currency'],
                    'note' => $event['note'],
                    'created_by_user_id' => $adminUserId,
                ]);
            }

            $pdo->commit();
        } catch (Throwable $throwable) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $throwable;
        }

        return $newObjectId;
    }

    private function validateImportData(
        string $tempDirectory,
        mixed $object,
        mixed $rooms,
        mixed $assets,
        mixed $documents,
        mixed $assetEvents,
        mixed $maintenanceRules,
        mixed $maintenanceEvents
    ): array {
        if (!is_array($object) || !is_array($rooms) || !is_array($assets) || !is_array($documents)
            || !is_array($assetEvents) || !is_array($maintenanceRules) || !is_array($maintenanceEvents)) {
            throw new RuntimeException('Bundle-Daten sind unvollstaendig oder ungueltig.');
        }

        $object = [
            'old_id' => $this->positiveId($object['old_id'] ?? null, 'Objekt-ID fehlt.'),
            'name' => $this->requiredString($object['name'] ?? null, 'Objektname fehlt.'),
            'address_line1' => $this->optionalString($object['address_line1'] ?? null, 190),
            'address_line2' => $this->optionalString($object['address_line2'] ?? null, 190),
            'postal_code' => $this->optionalString($object['postal_code'] ?? null, 40),
            'city' => $this->optionalString($object['city'] ?? null, 120),
            'country' => $this->optionalString($object['country'] ?? null, 120),
            'description' => $this->optionalString($object['description'] ?? null, 65000),
            'thumbnail' => $this->validatedThumbnail($tempDirectory, $object['thumbnail'] ?? null),
        ];

        $roomIds = [];
        $validatedRooms = [];

        foreach ($rooms as $room) {
            if (!is_array($room)) {
                throw new RuntimeException('Eine Raum-Datei enthaelt ungueltige Daten.');
            }

            $oldId = $this->positiveId($room['old_id'] ?? null, 'Raum-ID fehlt.');
            $this->assertUnique($roomIds, $oldId, 'Raum-ID ist doppelt im Bundle.');
            $validatedRooms[] = [
                'old_id' => $oldId,
                'name' => $this->requiredString($room['name'] ?? null, 'Raumname fehlt.'),
                'description' => $this->optionalString($room['description'] ?? null, 65000),
                'sort_order' => $this->intValue($room['sort_order'] ?? 0),
            ];
        }

        $assetIds = [];
        $validatedAssets = [];

        foreach ($assets as $asset) {
            if (!is_array($asset)) {
                throw new RuntimeException('Eine Geraete-Datei enthaelt ungueltige Daten.');
            }

            $oldId = $this->positiveId($asset['old_id'] ?? null, 'Geraete-ID fehlt.');
            $oldRoomId = $this->positiveId($asset['old_room_id'] ?? null, 'Geraete-Raumbezug fehlt.');

            if (!isset($roomIds[$oldRoomId])) {
                throw new RuntimeException('Ein Geraet verweist auf einen fehlenden Raum.');
            }

            $this->assertUnique($assetIds, $oldId, 'Geraete-ID ist doppelt im Bundle.');

            $status = (string) ($asset['status'] ?? 'active');
            $validatedAssets[] = [
                'old_id' => $oldId,
                'old_room_id' => $oldRoomId,
                'category_name' => $this->optionalString($asset['category_name'] ?? null, 120),
                'name' => $this->requiredString($asset['name'] ?? null, 'Geraetename fehlt.'),
                'manufacturer' => $this->optionalString($asset['manufacturer'] ?? null, 190),
                'model' => $this->optionalString($asset['model'] ?? null, 190),
                'serial_number' => $this->optionalString($asset['serial_number'] ?? null, 190),
                'inventory_number' => $this->optionalString($asset['inventory_number'] ?? null, 190),
                'purchase_date' => $this->dateOrNull($asset['purchase_date'] ?? null),
                'install_date' => $this->dateOrNull($asset['install_date'] ?? null),
                'warranty_until' => $this->dateOrNull($asset['warranty_until'] ?? null),
                'status' => in_array($status, self::ALLOWED_STATUSES, true) ? $status : 'active',
                'condition_note' => $this->optionalString($asset['condition_note'] ?? null, 65000),
                'notes' => $this->optionalString($asset['notes'] ?? null, 65000),
            ];
        }

        $validatedDocuments = [];

        foreach ($documents as $document) {
            if (!is_array($document)) {
                throw new RuntimeException('Eine Dokument-Datei enthaelt ungueltige Daten.');
            }

            $relatedType = (string) ($document['related_type'] ?? '');
            $oldRelatedId = $this->positiveId($document['old_related_id'] ?? null, 'Dokumentbezug fehlt.');

            if (!in_array($relatedType, ['room', 'asset'], true)) {
                throw new RuntimeException('Ein Dokument nutzt einen nicht unterstuetzten Bezug.');
            }

            if ($relatedType === 'room' && !isset($roomIds[$oldRelatedId])) {
                throw new RuntimeException('Ein Dokument verweist auf einen fehlenden Raum.');
            }

            if ($relatedType === 'asset' && !isset($assetIds[$oldRelatedId])) {
                throw new RuntimeException('Ein Dokument verweist auf ein fehlendes Geraet.');
            }

            $mimeType = (string) ($document['mime_type'] ?? '');

            if (!isset(self::ALLOWED_DOCUMENT_MIME_EXTENSIONS[$mimeType])) {
                throw new RuntimeException('Ein Dokument nutzt einen nicht erlaubten MIME-Typ.');
            }

            $bundlePath = $this->safeBundlePath((string) ($document['bundle_path'] ?? ''), 'files/documents/');
            $this->assertBundleFile($tempDirectory, $bundlePath, $mimeType, (string) ($document['checksum_sha256'] ?? ''));

            $validatedDocuments[] = [
                'old_id' => $this->positiveId($document['old_id'] ?? null, 'Dokument-ID fehlt.'),
                'related_type' => $relatedType,
                'old_related_id' => $oldRelatedId,
                'document_type' => $this->optionalString($document['document_type'] ?? null, 80) ?? 'other',
                'original_filename' => basename($this->requiredString($document['original_filename'] ?? null, 'Dokumentname fehlt.')),
                'bundle_path' => $bundlePath,
                'mime_type' => $mimeType,
                'title' => $this->optionalString($document['title'] ?? null, 190),
                'description' => $this->optionalString($document['description'] ?? null, 65000),
            ];
        }

        $validatedAssetEvents = [];

        foreach ($assetEvents as $event) {
            if (!is_array($event)) {
                throw new RuntimeException('Eine Timeline-Datei enthaelt ungueltige Daten.');
            }

            $oldAssetId = $this->positiveId($event['old_asset_id'] ?? null, 'Timeline-Geraetebezug fehlt.');

            if (!isset($assetIds[$oldAssetId])) {
                throw new RuntimeException('Ein Timeline-Ereignis verweist auf ein fehlendes Geraet.');
            }

            $validatedAssetEvents[] = [
                'old_asset_id' => $oldAssetId,
                'event_type' => $this->requiredString($event['event_type'] ?? null, 'Timeline-Typ fehlt.', 60),
                'event_date' => $this->requiredDate($event['event_date'] ?? null, 'Timeline-Datum fehlt.'),
                'title' => $this->requiredString($event['title'] ?? null, 'Timeline-Titel fehlt.'),
                'description' => $this->optionalString($event['description'] ?? null, 65000),
                'cost_amount' => $this->decimalOrNull($event['cost_amount'] ?? null),
                'cost_currency' => $this->optionalString($event['cost_currency'] ?? null, 3),
            ];
        }

        $ruleIds = [];
        $validatedRules = [];

        foreach ($maintenanceRules as $rule) {
            if (!is_array($rule)) {
                throw new RuntimeException('Eine Wartungsregel-Datei enthaelt ungueltige Daten.');
            }

            $oldId = $this->positiveId($rule['old_id'] ?? null, 'Wartungsregel-ID fehlt.');
            $oldAssetId = $this->positiveId($rule['old_asset_id'] ?? null, 'Wartungsregel-Geraetebezug fehlt.');

            if (!isset($assetIds[$oldAssetId])) {
                throw new RuntimeException('Eine Wartungsregel verweist auf ein fehlendes Geraet.');
            }

            $this->assertUnique($ruleIds, $oldId, 'Wartungsregel-ID ist doppelt im Bundle.');
            $intervalUnit = (string) ($rule['interval_unit'] ?? '');

            if (!in_array($intervalUnit, ['days', 'weeks', 'months', 'years'], true)) {
                throw new RuntimeException('Eine Wartungsregel nutzt eine ungueltige Intervalleinheit.');
            }

            $validatedRules[] = [
                'old_id' => $oldId,
                'old_asset_id' => $oldAssetId,
                'title' => $this->requiredString($rule['title'] ?? null, 'Wartungsregel-Titel fehlt.'),
                'description' => $this->optionalString($rule['description'] ?? null, 65000),
                'interval_value' => max(1, $this->intValue($rule['interval_value'] ?? 1)),
                'interval_unit' => $intervalUnit,
                'last_done_at' => $this->dateOrNull($rule['last_done_at'] ?? null),
                'next_due_at' => $this->dateOrNull($rule['next_due_at'] ?? null),
            ];
        }

        $validatedMaintenanceEvents = [];

        foreach ($maintenanceEvents as $event) {
            if (!is_array($event)) {
                throw new RuntimeException('Eine Wartungshistorie-Datei enthaelt ungueltige Daten.');
            }

            $oldAssetId = $this->positiveId($event['old_asset_id'] ?? null, 'Wartungshistorie-Geraetebezug fehlt.');
            $oldRuleId = isset($event['old_maintenance_rule_id']) && $event['old_maintenance_rule_id'] !== null
                ? $this->positiveId($event['old_maintenance_rule_id'], 'Wartungshistorie-Regelbezug ist ungueltig.')
                : null;

            if (!isset($assetIds[$oldAssetId])) {
                throw new RuntimeException('Ein Wartungsereignis verweist auf ein fehlendes Geraet.');
            }

            if ($oldRuleId !== null && !isset($ruleIds[$oldRuleId])) {
                throw new RuntimeException('Ein Wartungsereignis verweist auf eine fehlende Wartungsregel.');
            }

            $validatedMaintenanceEvents[] = [
                'old_maintenance_rule_id' => $oldRuleId,
                'old_asset_id' => $oldAssetId,
                'done_at' => $this->requiredDate($event['done_at'] ?? null, 'Wartungsdatum fehlt.'),
                'title' => $this->optionalString($event['title'] ?? null, 190),
                'done_by' => $this->optionalString($event['done_by'] ?? null, 190),
                'cost_amount' => $this->decimalOrNull($event['cost_amount'] ?? null),
                'cost_currency' => $this->optionalString($event['cost_currency'] ?? null, 3),
                'note' => $this->optionalString($event['note'] ?? null, 65000),
            ];
        }

        return [
            'object' => $object,
            'rooms' => $validatedRooms,
            'assets' => $validatedAssets,
            'documents' => $validatedDocuments,
            'asset_events' => $validatedAssetEvents,
            'maintenance_rules' => $validatedRules,
            'maintenance_events' => $validatedMaintenanceEvents,
        ];
    }

    private function validatedThumbnail(string $tempDirectory, mixed $thumbnail): ?array
    {
        if ($thumbnail === null) {
            return null;
        }

        if (!is_array($thumbnail)) {
            throw new RuntimeException('Thumbnail-Metadaten sind ungueltig.');
        }

        $bundlePath = $this->safeBundlePath((string) ($thumbnail['bundle_path'] ?? ''), 'files/thumbnails/');
        $this->assertBundleFile($tempDirectory, $bundlePath, 'image/jpeg', '');

        return [
            'original_filename' => isset($thumbnail['original_filename']) ? basename((string) $thumbnail['original_filename']) : null,
            'bundle_path' => $bundlePath,
        ];
    }

    private function validateUploadedBundle(array $file): void
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Bitte ein gueltiges ZIP-Bundle auswaehlen.');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');

        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Das hochgeladene Bundle konnte nicht verifiziert werden.');
        }

        $size = (int) ($file['size'] ?? 0);

        if ($size <= 0 || $size > self::MAX_IMPORT_BYTES) {
            throw new RuntimeException('Das Bundle darf maximal 100 MB gross sein.');
        }

        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));

        if ($extension !== 'zip') {
            throw new RuntimeException('Bitte ein ZIP-Bundle hochladen.');
        }
    }

    private function extractZip(string $path, string $targetDirectory): void
    {
        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            throw new RuntimeException('Das ZIP-Bundle konnte nicht geoeffnet werden.');
        }

        if ($zip->numFiles < 1 || $zip->numFiles > self::MAX_ZIP_ENTRIES) {
            $zip->close();
            throw new RuntimeException('Das ZIP-Bundle enthaelt zu viele Dateien.');
        }

        $totalSize = 0;

        try {
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $stat = $zip->statIndex($index);

                if (!is_array($stat) || !isset($stat['name'])) {
                    throw new RuntimeException('Das ZIP-Bundle enthaelt einen ungueltigen Eintrag.');
                }

                $name = (string) $stat['name'];
                $this->assertSafeZipPath($name);
                $this->assertAllowedZipEntry($name);

                if (str_ends_with($name, '/')) {
                    continue;
                }

                $expectedSize = (int) ($stat['size'] ?? 0);
                $totalSize += $expectedSize;

                if ($totalSize > self::MAX_UNCOMPRESSED_BYTES) {
                    throw new RuntimeException('Das ZIP-Bundle ist entpackt zu gross.');
                }

                $targetPath = $targetDirectory . '/' . $name;
                $targetParent = dirname($targetPath);

                if (!is_dir($targetParent) && !@mkdir($targetParent, 0775, true) && !is_dir($targetParent)) {
                    throw new RuntimeException('Das temporaere Importverzeichnis konnte nicht vorbereitet werden.');
                }

                $source = $zip->getStream($name);

                if (!is_resource($source)) {
                    throw new RuntimeException('Eine Bundle-Datei konnte nicht gelesen werden.');
                }

                $target = @fopen($targetPath, 'wb');

                if (!is_resource($target)) {
                    fclose($source);
                    throw new RuntimeException('Eine Bundle-Datei konnte nicht entpackt werden.');
                }

                $writtenSize = 0;

                try {
                    while (!feof($source)) {
                        $chunk = fread($source, 8192);

                        if ($chunk === false) {
                            throw new RuntimeException('Eine Bundle-Datei konnte nicht gelesen werden.');
                        }

                        if ($chunk === '') {
                            continue;
                        }

                        $chunkSize = strlen($chunk);
                        $writtenSize += $chunkSize;

                        if ($writtenSize > $expectedSize || ($totalSize - $expectedSize + $writtenSize) > self::MAX_UNCOMPRESSED_BYTES) {
                            throw new RuntimeException('Das ZIP-Bundle ist entpackt zu gross.');
                        }

                        if (fwrite($target, $chunk) !== $chunkSize) {
                            throw new RuntimeException('Eine Bundle-Datei konnte nicht entpackt werden.');
                        }
                    }

                    if ($writtenSize !== $expectedSize) {
                        throw new RuntimeException('Eine Bundle-Datei konnte nicht vollstaendig entpackt werden.');
                    }
                } finally {
                    fclose($source);
                    fclose($target);
                }
            }
        } finally {
            $zip->close();
        }
    }

    private function assertAllowedZipEntry(string $path): void
    {
        $allowedDirectories = [
            'data/',
            'files/',
            'files/documents/',
            'files/thumbnails/',
        ];

        if (str_ends_with($path, '/')) {
            if (!in_array($path, $allowedDirectories, true)) {
                throw new RuntimeException('Das ZIP-Bundle enthaelt einen unerwarteten Eintrag.');
            }

            return;
        }

        $allowedFiles = [
            'manifest.json',
            'README.txt',
            'data/object.json',
            'data/rooms.json',
            'data/assets.json',
            'data/documents.json',
            'data/asset_events.json',
            'data/maintenance_rules.json',
            'data/maintenance_events.json',
        ];

        if (in_array($path, $allowedFiles, true)
            || str_starts_with($path, 'files/documents/')
            || str_starts_with($path, 'files/thumbnails/')
        ) {
            return;
        }

        throw new RuntimeException('Das ZIP-Bundle enthaelt einen unerwarteten Eintrag.');
    }

    private function assertManifest(array $manifest): void
    {
        if (($manifest['format_name'] ?? null) !== self::FORMAT_NAME) {
            throw new RuntimeException('Das ZIP ist kein OpenHausakte-Objekt-Bundle.');
        }

        if ((int) ($manifest['format_version'] ?? 0) !== self::FORMAT_VERSION) {
            throw new RuntimeException('Diese Bundle-Version wird nicht unterstuetzt.');
        }
    }

    private function readJsonFile(string $directory, string $relativePath): array
    {
        $path = $directory . '/' . $relativePath;

        if (!is_file($path)) {
            throw new RuntimeException($relativePath === 'manifest.json'
                ? 'manifest.json fehlt im Bundle.'
                : 'Eine JSON-Datendatei fehlt im Bundle.');
        }

        $content = file_get_contents($path);

        if (!is_string($content)) {
            throw new RuntimeException('Eine JSON-Datendatei konnte nicht gelesen werden.');
        }

        try {
            $json = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new RuntimeException('Eine JSON-Datendatei ist ungueltig.', 0, $exception);
        }

        if (!is_array($json)) {
            throw new RuntimeException('Eine JSON-Datendatei enthaelt keine gueltige Struktur.');
        }

        return $json;
    }

    private function addJson(ZipArchive $zip, string $path, mixed $data): void
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $this->addText($zip, $path, $json . "\n");
    }

    private function addText(ZipArchive $zip, string $path, string $content): void
    {
        if (!$zip->addFromString($path, $content)) {
            throw new RuntimeException('Eine Bundle-Datei konnte nicht in das ZIP geschrieben werden.');
        }
    }

    private function bundleReadme(array $object): string
    {
        return implode("\n", [
            'OpenHausakte Import-Bundle',
            '==========================',
            '',
            'Dieses ZIP ist fuer den strukturierten Re-Import in eine andere OpenHausakte-Installation gedacht.',
            'Es enthaelt keine Benutzer, Rollen, Berechtigungen oder Passwortdaten.',
            'Beim Import werden neue Datenbank-IDs und neue QR-Codes erzeugt.',
            '',
            'Objekt: ' . (string) $object['name'],
            '',
        ]);
    }

    private function requiredStorageFile(string $storagePath): string
    {
        $absolutePath = $this->uploadManager->absolutePath($storagePath);
        $storageRoot = realpath(dirname(__DIR__, 2) . '/storage');
        $realPath = realpath($absolutePath);

        if ($storageRoot === false || $realPath === false || !str_starts_with($realPath, $storageRoot . DIRECTORY_SEPARATOR) || !is_file($realPath)) {
            throw new RuntimeException('Eine referenzierte Datei fehlt und das Import-Bundle wurde nicht erstellt.');
        }

        return $realPath;
    }

    private function assertBundleFile(string $tempDirectory, string $bundlePath, string $expectedMimeType, string $expectedChecksum): void
    {
        $path = $tempDirectory . '/' . $bundlePath;
        $realTemp = realpath($tempDirectory);
        $realPath = realpath($path);

        if ($realTemp === false || $realPath === false || !str_starts_with($realPath, $realTemp . DIRECTORY_SEPARATOR) || !is_file($realPath)) {
            throw new RuntimeException('Eine referenzierte Bundle-Datei fehlt.');
        }

        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($realPath);

        if ($mimeType !== $expectedMimeType) {
            throw new RuntimeException('Eine referenzierte Bundle-Datei hat einen unerwarteten MIME-Typ.');
        }

        if ($expectedChecksum !== '' && !hash_equals($expectedChecksum, hash_file('sha256', $realPath))) {
            throw new RuntimeException('Eine referenzierte Bundle-Datei passt nicht zur gespeicherten Pruefsumme.');
        }
    }

    private function copyBundleFile(
        string $tempDirectory,
        string $bundlePath,
        string $relativeDirectory,
        string $extension,
        array &$copiedFiles
    ): array {
        $sourcePath = $tempDirectory . '/' . $bundlePath;
        $targetDirectory = dirname(__DIR__, 2) . '/storage/' . trim($relativeDirectory, '/');

        if (!is_dir($targetDirectory) && !@mkdir($targetDirectory, 0775, true) && !is_dir($targetDirectory)) {
            throw new RuntimeException('Das Upload-Verzeichnis konnte nicht erstellt werden.');
        }

        $storedFilename = bin2hex(random_bytes(20)) . '.' . $extension;
        $storagePath = trim($relativeDirectory, '/') . '/' . $storedFilename;
        $targetPath = dirname(__DIR__, 2) . '/storage/' . $storagePath;

        if (!@copy($sourcePath, $targetPath)) {
            throw new RuntimeException('Eine Bundle-Datei konnte nicht in den Storage kopiert werden.');
        }

        $copiedFiles[] = $targetPath;
        $fileSize = filesize($targetPath);

        if ($fileSize === false || $fileSize <= 0) {
            throw new RuntimeException('Eine Bundle-Datei wurde unvollstaendig kopiert.');
        }

        return [
            'stored_filename' => $storedFilename,
            'storage_path' => $storagePath,
            'file_size' => $fileSize,
        ];
    }

    private function extensionForDocument(array $document): string
    {
        $mimeType = (string) ($document['mime_type'] ?? '');

        if (isset(self::ALLOWED_DOCUMENT_MIME_EXTENSIONS[$mimeType])) {
            return self::ALLOWED_DOCUMENT_MIME_EXTENSIONS[$mimeType];
        }

        throw new RuntimeException('Ein Dokument nutzt einen nicht erlaubten MIME-Typ.');
    }

    private function categoryIdByName(?string $name): ?int
    {
        if ($name === null || trim($name) === '') {
            return null;
        }

        $statement = Database::connection()->prepare('SELECT id FROM asset_categories WHERE name = :name LIMIT 1');
        $statement->execute(['name' => $name]);
        $id = $statement->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    private function importObjectName(string $name): string
    {
        if (!$this->activeObjectNameExists($name)) {
            return $name;
        }

        $base = mb_substr($name . ' (Import ' . date('Y-m-d') . ')', 0, 180);
        $candidate = $base;
        $suffix = 2;

        while ($this->activeObjectNameExists($candidate)) {
            $candidate = mb_substr($base . ' ' . $suffix, 0, 190);
            $suffix++;
        }

        return $candidate;
    }

    private function activeObjectNameExists(string $name): bool
    {
        $statement = Database::connection()->prepare('SELECT COUNT(*) FROM objects WHERE is_active = 1 AND name = :name');
        $statement->execute(['name' => $name]);

        return (int) $statement->fetchColumn() > 0;
    }

    private function safeBundlePath(string $path, string $requiredPrefix): string
    {
        $this->assertSafeZipPath($path);

        if (!str_starts_with($path, $requiredPrefix) || str_ends_with($path, '/')) {
            throw new RuntimeException('Ein Bundle-Dateipfad ist ungueltig.');
        }

        return $path;
    }

    private function assertSafeZipPath(string $path): void
    {
        if ($path === ''
            || str_starts_with($path, '/')
            || str_contains($path, '\\')
            || str_contains($path, "\0")
            || str_contains($path, '../')
            || str_contains($path, '/..')
            || $path === '..'
        ) {
            throw new RuntimeException('Das ZIP-Bundle enthaelt einen unsicheren Pfad.');
        }
    }

    private function temporaryImportDirectory(): string
    {
        $root = dirname(__DIR__, 2) . '/storage/cache/imports';

        if (!is_dir($root) && !@mkdir($root, 0775, true) && !is_dir($root)) {
            throw new RuntimeException('Das temporaere Importverzeichnis konnte nicht erstellt werden.');
        }

        $directory = $root . '/' . bin2hex(random_bytes(16));

        if (!@mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Das temporaere Importverzeichnis konnte nicht erstellt werden.');
        }

        return $directory;
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = scandir($directory);

        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory . '/' . $item;

            if (is_dir($path) && !is_link($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($directory);
    }

    private function removeFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if (is_string($path) && is_file($path)) {
                @unlink($path);
            }
        }
    }

    private function assertUnique(array &$seen, int $id, string $message): void
    {
        if (isset($seen[$id])) {
            throw new RuntimeException($message);
        }

        $seen[$id] = true;
    }

    private function positiveId(mixed $value, string $message): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($int === false) {
            throw new RuntimeException($message);
        }

        return (int) $int;
    }

    private function requiredString(mixed $value, string $message, int $maxLength = 190): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            throw new RuntimeException($message);
        }

        return mb_substr($value, 0, $maxLength);
    }

    private function optionalString(mixed $value, int $maxLength): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $maxLength);
    }

    private function intValue(mixed $value): int
    {
        return filter_var($value, FILTER_VALIDATE_INT) === false ? 0 : (int) $value;
    }

    private function dateOrNull(mixed $value): ?string
    {
        $value = trim((string) $value);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : null;
    }

    private function requiredDate(mixed $value, string $message): string
    {
        $date = $this->dateOrNull($value);

        if ($date === null) {
            throw new RuntimeException($message);
        }

        return $date;
    }

    private function decimalOrNull(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $value = (string) $value;

        return preg_match('/^-?\d{1,8}(\.\d{1,2})?$/', $value) === 1 ? $value : null;
    }

    private function qrToken(): string
    {
        return bin2hex(random_bytes(32));
    }
}
