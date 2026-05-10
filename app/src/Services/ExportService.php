<?php

declare(strict_types=1);

namespace OpenHausakte\Services;

use OpenHausakte\Core\UploadManager;
use RuntimeException;
use Throwable;
use ZipArchive;

final class ExportService
{
    private const STATUS_LABELS = [
        'active' => 'Aktiv',
        'defective' => 'Defekt',
        'repaired' => 'Repariert',
        'replaced' => 'Ersetzt',
        'disposed' => 'Entsorgt',
        'archived' => 'Archiviert',
    ];

    private const DOCUMENT_TYPE_LABELS = [
        'receipt' => 'Kaufbeleg',
        'invoice' => 'Rechnung',
        'manual' => 'Anleitung',
        'warranty' => 'Garantie',
        'service_report' => 'Servicebericht',
        'photo' => 'Foto',
        'other' => 'Sonstiges',
    ];

    private const EVENT_TYPE_LABELS = [
        'created' => 'Angelegt',
        'updated' => 'Geaendert',
        'document' => 'Dokument',
        'purchased' => 'Gekauft',
        'installed' => 'Installiert',
        'maintenance' => 'Wartung',
        'defect' => 'Defekt',
        'repair' => 'Reparatur',
        'replaced' => 'Ersetzt',
        'note' => 'Notiz',
    ];

    private const INTERVAL_UNIT_LABELS = [
        'days' => 'Tage',
        'weeks' => 'Wochen',
        'months' => 'Monate',
        'years' => 'Jahre',
    ];

    public function __construct(private readonly UploadManager $uploadManager = new UploadManager())
    {
    }

    public function objectZip(array $object, array $rooms, string $generatedAt): array
    {
        $directory = dirname(__DIR__, 2) . '/storage/exports';

        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Das Export-Verzeichnis konnte nicht erstellt werden.');
        }

        $filename = 'openhausakte-objekt-' . (int) $object['id'] . '-' . date('Ymd-His') . '.zip';
        $path = $directory . '/' . bin2hex(random_bytes(12)) . '-' . $filename;
        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Das ZIP-Archiv konnte nicht erstellt werden.');
        }

        $skippedDocuments = [];
        $closed = false;

        try {
            $this->addText($zip, 'README.txt', $this->readme($object, $rooms, $generatedAt, $skippedDocuments));
            $this->addText($zip, 'objektakte.txt', $this->objectText($object, $generatedAt));

            foreach ($rooms as $roomIndex => $room) {
                $roomDirectory = 'raeume/' . $this->numberedSlug($roomIndex + 1, 'raum', (int) $room['id'], (string) $room['name']);
                $this->addText($zip, $roomDirectory . '/raum.txt', $this->roomText($room));
                $this->addAssetPhoto($zip, $roomDirectory . '/fotos/raumfoto.jpg', $room['photo_path'] ?? null, (string) ($room['name'] ?? 'Raum') . ' Raumfoto', $skippedDocuments);
                $this->addDocuments($zip, $roomDirectory . '/dokumente', $room['documents'] ?? [], $skippedDocuments);

                foreach (($room['assets'] ?? []) as $assetIndex => $asset) {
                    $assetDirectory = $roomDirectory . '/geraete/' . $this->numberedSlug($assetIndex + 1, 'geraet', (int) $asset['id'], (string) $asset['name']);
                    $this->addText($zip, $assetDirectory . '/geraet.txt', $this->assetText($asset));
                    $this->addText($zip, $assetDirectory . '/timeline.txt', $this->timelineText($asset['events'] ?? []));
                    $this->addText($zip, $assetDirectory . '/wartungen.txt', $this->maintenanceText($asset['maintenance_rules'] ?? [], $asset['maintenance_events'] ?? []));
                    $assetName = (string) ($asset['name'] ?? 'Geraet');
                    $this->addAssetPhoto($zip, $assetDirectory . '/fotos/hauptfoto.jpg', $asset['main_photo_path'] ?? null, $assetName . ' Hauptfoto', $skippedDocuments);
                    $this->addAssetPhoto($zip, $assetDirectory . '/fotos/typenschild.jpg', $asset['nameplate_photo_path'] ?? null, $assetName . ' Typenschildfoto', $skippedDocuments);
                    $this->addDocuments($zip, $assetDirectory . '/dokumente', $asset['documents'] ?? [], $skippedDocuments);
                }
            }

            if (!$zip->deleteName('README.txt')) {
                throw new RuntimeException('Die Export-README konnte nicht aktualisiert werden.');
            }

            $this->addText($zip, 'README.txt', $this->readme($object, $rooms, $generatedAt, $skippedDocuments));
            $closed = $zip->close();
        } catch (Throwable $throwable) {
            if (!$closed) {
                $zip->close();
            }

            @unlink($path);

            if ($throwable instanceof RuntimeException) {
                throw $throwable;
            }

            throw new RuntimeException('Das ZIP-Archiv konnte nicht erstellt werden.', 0, $throwable);
        }

        if ($closed !== true) {
            @unlink($path);
            throw new RuntimeException('Das ZIP-Archiv konnte nicht abgeschlossen werden.');
        }

        return [
            'path' => $path,
            'filename' => $filename,
        ];
    }

    private function addText(ZipArchive $zip, string $path, string $content): void
    {
        if (!$zip->addFromString($path, $content)) {
            throw new RuntimeException('Die Exportdatei konnte nicht in das ZIP geschrieben werden.');
        }
    }

    private function readme(array $object, array $rooms, string $generatedAt, array $skippedDocuments): string
    {
        $assetCount = 0;
        $documentCount = 0;

        foreach ($rooms as $room) {
            $documentCount += count($room['documents'] ?? []);

            foreach (($room['assets'] ?? []) as $asset) {
                $assetCount++;
                $documentCount += count($asset['documents'] ?? []);
            }
        }

        $lines = [
            'OpenHausakte ZIP-Export',
            '========================',
            '',
            'Objekt: ' . $this->display($object['name'] ?? null),
            'Erstellt am: ' . $generatedAt,
            '',
            'Struktur:',
            '- objektakte.txt enthaelt die Objekt-Stammdaten.',
            '- raeume/ enthaelt je Raum einen Ordner.',
            '- dokumente/ enthaelt Raum- und Geraetedokumente.',
            '- geraete/ enthaelt je Geraet Stammdaten, Fotos, Timeline, Wartungen und Dokumente.',
            '',
            'Umfang:',
            '- Raeume: ' . count($rooms),
            '- Geraete: ' . $assetCount,
            '- Dokument-Metadaten: ' . $documentCount,
        ];

        if ($skippedDocuments !== []) {
            $lines[] = '';
            $lines[] = 'Nicht exportierte Dokumentdateien:';

            foreach ($skippedDocuments as $skippedDocument) {
                $lines[] = '- ' . $skippedDocument;
            }
        }

        return $this->join($lines);
    }

    private function objectText(array $object, string $generatedAt): string
    {
        return $this->join([
            'Objektakte',
            '==========',
            '',
            'Objekt: ' . $this->display($object['name'] ?? null),
            'Adresse 1: ' . $this->display($object['address_line1'] ?? null),
            'Adresse 2: ' . $this->display($object['address_line2'] ?? null),
            'PLZ: ' . $this->display($object['postal_code'] ?? null),
            'Ort: ' . $this->display($object['city'] ?? null),
            'Land: ' . $this->display($object['country'] ?? null),
            'Beschreibung: ' . $this->display($object['description'] ?? null),
            'Exportiert am: ' . $generatedAt,
        ]);
    }

    private function roomText(array $room): string
    {
        return $this->join([
            'Raum',
            '====',
            '',
            'Name: ' . $this->display($room['name'] ?? null),
            'Beschreibung: ' . $this->display($room['description'] ?? null),
            'Sortierung: ' . (int) ($room['sort_order'] ?? 0),
        ]);
    }

    private function assetText(array $asset): string
    {
        return $this->join([
            'Geraet',
            '======',
            '',
            'Name: ' . $this->display($asset['name'] ?? null),
            'Kategorie: ' . $this->display($asset['category_name'] ?? null),
            'Status: ' . $this->label(self::STATUS_LABELS, $asset['status'] ?? null),
            'Hersteller: ' . $this->display($asset['manufacturer'] ?? null),
            'Modell: ' . $this->display($asset['model'] ?? null),
            'Seriennummer: ' . $this->display($asset['serial_number'] ?? null),
            'Inventarnummer: ' . $this->display($asset['inventory_number'] ?? null),
            'Kaufdatum: ' . $this->display($asset['purchase_date'] ?? null),
            'Installationsdatum: ' . $this->display($asset['install_date'] ?? null),
            'Garantie bis: ' . $this->display($asset['warranty_until'] ?? null),
            'Zustandsnotiz: ' . $this->display($asset['condition_note'] ?? null),
            'Notizen: ' . $this->display($asset['notes'] ?? null),
        ]);
    }

    private function timelineText(array $events): string
    {
        $lines = [
            'Timeline',
            '========',
            '',
        ];

        if ($events === []) {
            $lines[] = 'Keine aktiven Ereignisse hinterlegt.';
            return $this->join($lines);
        }

        foreach ($events as $event) {
            $lines[] = $this->display($event['event_date'] ?? null) . ' - ' . $this->label(self::EVENT_TYPE_LABELS, $event['event_type'] ?? null);
            $lines[] = 'Titel: ' . $this->display($event['title'] ?? null);
            $lines[] = 'Beschreibung: ' . $this->display($event['description'] ?? null);
            $lines[] = 'Kosten: ' . $this->display($event['cost_amount'] ?? null);
            $lines[] = '';
        }

        return $this->join($lines);
    }

    private function maintenanceText(array $rules, array $events): string
    {
        $lines = [
            'Wartungen',
            '=========',
            '',
            'Aktive Wartungsregeln',
            '---------------------',
        ];

        if ($rules === []) {
            $lines[] = 'Keine aktiven Wartungsregeln hinterlegt.';
        } else {
            foreach ($rules as $rule) {
                $lines[] = 'Titel: ' . $this->display($rule['title'] ?? null);
                $lines[] = 'Intervall: alle ' . (int) ($rule['interval_value'] ?? 0) . ' ' . $this->label(self::INTERVAL_UNIT_LABELS, $rule['interval_unit'] ?? null);
                $lines[] = 'Zuletzt erledigt: ' . $this->display($rule['last_done_at'] ?? null);
                $lines[] = 'Naechste Faelligkeit: ' . $this->display($rule['next_due_at'] ?? null);
                $lines[] = 'Beschreibung: ' . $this->display($rule['description'] ?? null);
                $lines[] = '';
            }
        }

        $lines[] = '';
        $lines[] = 'Wartungshistorie';
        $lines[] = '----------------';

        if ($events === []) {
            $lines[] = 'Keine erledigten Wartungen hinterlegt.';
        } else {
            foreach ($events as $event) {
                $lines[] = 'Erledigt am: ' . $this->display($event['done_at'] ?? null);
                $lines[] = 'Titel: ' . $this->display($event['title'] ?: ($event['rule_title'] ?? null));
                $lines[] = 'Regel: ' . $this->display($event['rule_title'] ?? null);
                $lines[] = 'Notiz: ' . $this->display($event['note'] ?? null);
                $lines[] = 'Kosten: ' . $this->display($event['cost_amount'] ?? null);
                $lines[] = '';
            }
        }

        return $this->join($lines);
    }

    private function documentFilename(array $document): string
    {
        $title = (string) (($document['title'] ?? '') ?: ($document['original_filename'] ?? 'dokument'));
        $extension = $this->extension($document);

        return 'dokument-' . (int) $document['id'] . '-' . $this->slug($title, 'datei') . '.' . $extension;
    }

    private function addDocuments(ZipArchive $zip, string $directory, array $documents, array &$skippedDocuments): void
    {
        foreach ($documents as $document) {
            $storagePath = (string) ($document['storage_path'] ?? '');
            $absolutePath = $this->safeStorageFile($storagePath);

            if ($absolutePath === null) {
                $skippedDocuments[] = $this->documentLabel($document) . ' (Datei fehlt)';
                continue;
            }

            $zipPath = $directory . '/' . $this->documentFilename($document);

            if (!$zip->addFile($absolutePath, $zipPath)) {
                $skippedDocuments[] = $this->documentLabel($document) . ' (konnte nicht hinzugefuegt werden)';
            }
        }
    }

    private function addAssetPhoto(
        ZipArchive $zip,
        string $zipPath,
        mixed $storagePath,
        string $label,
        array &$skippedDocuments
    ): void {
        if (!is_string($storagePath) || $storagePath === '') {
            return;
        }

        $absolutePath = $this->safeStorageFile($storagePath);

        if ($absolutePath === null) {
            $skippedDocuments[] = $label . ' (Datei fehlt)';
            return;
        }

        if (!$zip->addFile($absolutePath, $zipPath)) {
            $skippedDocuments[] = $label . ' (konnte nicht hinzugefuegt werden)';
        }
    }

    private function extension(array $document): string
    {
        $storedExtension = strtolower((string) pathinfo((string) ($document['stored_filename'] ?? ''), PATHINFO_EXTENSION));

        if (preg_match('/^[a-z0-9]{1,8}$/', $storedExtension) === 1) {
            return $storedExtension;
        }

        return match ((string) ($document['mime_type'] ?? '')) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'bin',
        };
    }

    private function documentLabel(array $document): string
    {
        return 'Dokument #' . (int) ($document['id'] ?? 0) . ' ' . $this->display($document['original_filename'] ?? null);
    }

    private function safeStorageFile(string $storagePath): ?string
    {
        if ($storagePath === '') {
            return null;
        }

        $absolutePath = $this->uploadManager->absolutePath($storagePath);
        $storageRoot = realpath(dirname(__DIR__, 2) . '/storage');
        $realPath = realpath($absolutePath);

        if ($storageRoot === false || $realPath === false) {
            return null;
        }

        if (!str_starts_with($realPath, $storageRoot . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return is_file($realPath) ? $realPath : null;
    }

    private function numberedSlug(int $position, string $prefix, int $id, string $name): string
    {
        return sprintf('%02d-%s-%d-%s', $position, $prefix, $id, $this->slug($name, $prefix));
    }

    private function slug(string $value, string $fallback): string
    {
        $value = mb_strtolower($value);
        $value = str_replace(['ä', 'ö', 'ü', 'ß'], ['ae', 'oe', 'ue', 'ss'], $value);
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        $value = trim($value, '-');

        return $value === '' ? $fallback : mb_substr($value, 0, 80);
    }

    private function display(mixed $value): string
    {
        $value = trim((string) $value);

        return $value === '' ? 'Nicht hinterlegt' : str_replace(["\r\n", "\r"], "\n", $value);
    }

    private function label(array $labels, mixed $value): string
    {
        $value = (string) $value;

        return $labels[$value] ?? $this->display($value);
    }

    private function join(array $lines): string
    {
        return implode("\n", $lines) . "\n";
    }
}
