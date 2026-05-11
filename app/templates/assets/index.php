<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$relativeDueText = static function (?string $date): string {
    if ($date === null || $date === '') {
        return '';
    }

    $dueAt = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    if (!$dueAt instanceof DateTimeImmutable) {
        return '';
    }

    $today = new DateTimeImmutable('today');
    $days = (int) $today->diff($dueAt)->format('%r%a');

    if ($days === 0) {
        return 'heute faellig';
    }

    if ($days === 1) {
        return 'in 1 Tag';
    }

    if ($days > 1) {
        return 'in ' . $days . ' Tagen';
    }

    return abs($days) === 1 ? 'seit 1 Tag ueberfaellig' : 'seit ' . abs($days) . ' Tagen ueberfaellig';
};
$assetCompleteness = static function (array $asset): int {
    $checks = [
        trim((string) ($asset['name'] ?? '')) !== '',
        !empty($asset['category_id']) || !empty($asset['category_name']),
        trim((string) ($asset['manufacturer'] ?? '')) !== '',
        trim((string) ($asset['model'] ?? '')) !== '',
        trim((string) ($asset['serial_number'] ?? '')) !== '' || trim((string) ($asset['inventory_number'] ?? '')) !== '',
        trim((string) ($asset['purchase_date'] ?? '')) !== '',
        trim((string) ($asset['warranty_until'] ?? '')) !== '',
        trim((string) ($asset['main_photo_path'] ?? '')) !== '',
        trim((string) ($asset['nameplate_photo_path'] ?? '')) !== '',
        trim((string) ($asset['next_maintenance_due_at'] ?? '')) !== '',
    ];

    return (int) round((array_sum(array_map(static fn (bool $filled): int => $filled ? 1 : 0, $checks)) / count($checks)) * 100);
};
?>
<section class="page-section page-section-wide" aria-labelledby="assets-title">
    <div class="page-heading">
        <div>
            <nav class="context-breadcrumb" aria-label="Aktueller Pfad">
                <a href="/objects/show?id=<?= (int) $room['object_id'] ?>"><?= $e($room['object_name']) ?></a>
                <span aria-hidden="true">/</span>
                <a href="/rooms?object_id=<?= (int) $room['object_id'] ?>">Raeume</a>
                <span aria-hidden="true">/</span>
                <a href="/assets?room_id=<?= (int) $room['id'] ?>" aria-current="page"><?= $e($room['name']) ?></a>
            </nav>
            <h1 id="assets-title">Geraete</h1>
            <p class="lead">Geraete und Anlagen in diesem Raum.</p>
        </div>
        <div class="inline-actions">
            <?php if ($canWrite): ?>
                <a class="primary-button" href="/assets/new?room_id=<?= (int) $room['id'] ?>">Geraet anlegen</a>
            <?php endif; ?>
            <a class="print-button" href="/rooms/print?id=<?= (int) $room['id'] ?>">Raumakte drucken</a>
        </div>
    </div>

    <div class="content-block">
        <div class="section-heading">
            <h2>Geraete im Raum</h2>
            <?php if ($canWrite): ?>
                <a class="primary-button" href="/assets/new?room_id=<?= (int) $room['id'] ?>">Geraet anlegen</a>
            <?php endif; ?>
        </div>

        <?php if ($assets === []): ?>
            <div class="empty-state">
                <strong>Noch keine Geraete</strong>
                <p><?= $canWrite ? 'Lege das erste Geraet fuer diesen Raum an. Nur Name und Raum sind Pflicht.' : 'In diesem Raum sind noch keine aktiven Geraete sichtbar.' ?></p>
            </div>
        <?php else: ?>
            <div class="card-list">
                <?php foreach ($assets as $asset): ?>
                    <?php
                    $maintenanceLabel = !empty($asset['next_maintenance_due_at']) ? 'Wartung geplant' : 'Keine Wartung';
                    $maintenanceRelativeText = $relativeDueText($asset['next_maintenance_due_at'] ?? null);
                    $maintenanceText = !empty($asset['next_maintenance_due_at'])
                        ? (($asset['next_maintenance_title'] ?? 'Wartung') . ' am ' . $asset['next_maintenance_due_at'] . ($maintenanceRelativeText === '' ? '' : ' · ' . $maintenanceRelativeText))
                        : 'Keine Wartung hinterlegt';
                    $completenessPercent = $assetCompleteness($asset);
                    ?>
                    <article class="entity-card entity-list-card">
                        <details class="entity-card-details">
                            <summary class="entity-card-summary">
                                <span class="sr-only">Details und Aktionen fuer <?= $e($asset['name']) ?> anzeigen</span>
                                <span class="entity-card-summary-content">
                                    <span class="entity-card-main">
                                        <?php if (!empty($asset['main_photo_path'])): ?>
                                            <img class="entity-thumbnail" src="/assets/photo?id=<?= (int) $asset['id'] ?>&amp;type=main&amp;variant=thumb" width="72" height="72" decoding="async" loading="eager" alt="">
                                        <?php else: ?>
                                            <span class="entity-thumbnail placeholder" aria-hidden="true"><?= $e(mb_strtoupper(mb_substr($asset['name'], 0, 1))) ?></span>
                                        <?php endif; ?>
                                        <span>
                                            <span class="entity-title-row">
                                                <span class="entity-card-title"><?= $e($asset['name']) ?></span>
                                                <span class="entity-summary-badges">
                                                    <span class="entity-count-badge<?= !empty($asset['next_maintenance_due_at']) ? '' : ' is-muted' ?>"><?= $e($maintenanceLabel) ?></span>
                                                    <span class="entity-count-badge is-info" aria-label="Datenvollstaendigkeit <?= $completenessPercent ?> Prozent">Daten <?= $completenessPercent ?>%</span>
                                                </span>
                                            </span>
                                            <span class="entity-card-subtext"><?= $e(trim(implode(' / ', array_filter([$asset['manufacturer'] ?? null, $asset['model'] ?? null])))) ?: 'Keine Herstellerdaten hinterlegt' ?></span>
                                        </span>
                                    </span>
                                    <span class="entity-card-summary-meta">
                                        <span><?= $e($statusLabels[$asset['status']] ?? $asset['status']) ?></span>
                                        <span><?= $e($maintenanceText) ?></span>
                                        <span class="entity-card-chevron" aria-hidden="true"></span>
                                    </span>
                                </span>
                            </summary>
                            <div class="entity-card-actions">
                                <dl class="compact-meta">
                                    <div>
                                        <dt>Status</dt>
                                        <dd><?= $e($statusLabels[$asset['status']] ?? $asset['status']) ?></dd>
                                    </div>
                                    <div>
                                        <dt>Kategorie</dt>
                                        <dd><?= $e($asset['category_name'] ?? 'Keine') ?></dd>
                                    </div>
                                    <div>
                                        <dt>Seriennummer</dt>
                                        <dd><?= $e($asset['serial_number'] ?? 'Keine') ?></dd>
                                    </div>
                                    <div>
                                        <dt>Naechste Wartung</dt>
                                        <dd>
                                            <?php if (!empty($asset['next_maintenance_due_at'])): ?>
                                                <?= $e($asset['next_maintenance_title'] ?? 'Wartung') ?> am <?= $e($asset['next_maintenance_due_at']) ?><?= $maintenanceRelativeText === '' ? '' : ' · ' . $e($maintenanceRelativeText) ?>
                                            <?php else: ?>
                                                Keine
                                            <?php endif; ?>
                                        </dd>
                                    </div>
                                </dl>
                                <div class="inline-actions">
                                    <a class="secondary-button" href="/assets/show?id=<?= (int) $asset['id'] ?>">Details</a>
                                    <?php if ($canWrite): ?>
                                        <a class="edit-button" href="/assets/edit?id=<?= (int) $asset['id'] ?>">Bearbeiten</a>
                                        <form method="post" action="/assets/delete">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $asset['id'] ?>">
                                            <button class="danger-button" type="submit">Archivieren</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </details>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($room['photo_path'])): ?>
        <div class="content-block">
            <h2>Raumfoto</h2>
            <div class="asset-photo-grid">
                <figure>
                    <img src="/rooms/photo?id=<?= (int) $room['id'] ?>" alt="Raumfoto von <?= $e($room['name']) ?>">
                    <figcaption><?= $e($room['name']) ?></figcaption>
                </figure>
            </div>
        </div>
    <?php endif; ?>

    <div class="content-block qr-section">
        <div class="section-heading">
            <h2>Raum-QR-Code</h2>
            <a class="qr-button" href="<?= $e($roomQr['printLink']) ?>">QR-Code drucken</a>
        </div>
        <div class="qr-panel">
            <div class="qr-code-frame" aria-label="QR-Code fuer diesen Raum">
                <?= $roomQr['svg'] ?>
            </div>
            <div>
                <p><strong><?= $e($room['object_name']) ?> / <?= $e($room['name']) ?></strong></p>
                <p class="meta-line">Geschuetzter interner Link zur Geraeteliste dieses Raums.</p>
                <p class="qr-link-text"><?= $e($roomQr['relativeLink']) ?></p>
            </div>
        </div>
    </div>

    <div class="content-block">
        <div class="section-heading">
            <h2>Raumdokumente</h2>
            <?php if ($canWrite): ?>
                <a class="primary-button" href="/documents/new?room_id=<?= (int) $room['id'] ?>">Dokument hochladen</a>
            <?php endif; ?>
        </div>

        <?php if ($documents === []): ?>
            <div class="empty-state">
                <strong>Noch keine Raumdokumente</strong>
                <p><?= $canWrite ? 'Lade Plaene, Fotos, Zertifikate oder andere Unterlagen zu diesem Raum hoch.' : 'Zu diesem Raum sind noch keine aktiven Dokumente sichtbar.' ?></p>
            </div>
        <?php else: ?>
            <div class="card-list">
                <?php foreach ($documents as $document): ?>
                    <?php
                    $originalFilename = (string) $document['original_filename'];
                    $originalExtension = strtolower(pathinfo($originalFilename, PATHINFO_EXTENSION));
                    $isOptimizedImage = ($document['mime_type'] ?? '') === 'image/jpeg' && in_array($originalExtension, ['jpg', 'jpeg', 'png', 'webp', 'avif'], true);
                    $displayFilename = $isOptimizedImage
                        ? ((pathinfo($originalFilename, PATHINFO_FILENAME) ?: 'bild') . '.jpg')
                        : $originalFilename;
                    ?>
                    <article class="entity-card">
                        <div>
                            <p class="eyebrow"><?= $e($documentTypeLabels[$document['document_type']] ?? $document['document_type']) ?></p>
                            <h3><?= $e($document['title'] ?: $document['original_filename']) ?></h3>
                            <p class="document-meta">
                                <?= $e($displayFilename) ?> · <?= number_format(((int) $document['file_size']) / 1024, 1, ',', '.') ?> KB
                                <?php if ($isOptimizedImage): ?>
                                    · als JPG optimiert
                                <?php endif; ?>
                            </p>
                            <?php if ($isOptimizedImage && $displayFilename !== $originalFilename): ?>
                                <p class="document-meta">Original: <?= $e($originalFilename) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="inline-actions">
                            <a class="download-button" href="/documents/download?id=<?= (int) $document['id'] ?>">Anzeigen</a>
                            <?php if ($canWrite): ?>
                                <form method="post" action="/documents/delete">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $document['id'] ?>">
                                    <button class="danger-button" type="submit">Archivieren</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="action-row">
        <a class="secondary-button" href="/rooms?object_id=<?= (int) $room['object_id'] ?>">Zurueck zu den Raeumen</a>
        <a class="secondary-button" href="/objects/show?id=<?= (int) $room['object_id'] ?>">Zurueck zum Objekt</a>
    </div>
</section>
