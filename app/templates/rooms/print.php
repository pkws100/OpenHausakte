<?php

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$display = static fn (?string $value): string => $value === null || $value === '' ? 'Nicht hinterlegt' : $e($value);
$date = static fn (?string $value): string => $value === null || $value === '' ? 'Nicht hinterlegt' : $e($value);
?>
<section class="page-section page-section-wide asset-print-page" aria-labelledby="room-print-title">
    <div class="print-actions inline-actions">
        <button class="primary-button" type="button" onclick="window.print()">Drucken</button>
        <a class="secondary-button" href="/assets?room_id=<?= (int) $room['id'] ?>">Zurueck zur Geraeteliste</a>
    </div>

    <header class="asset-print-header">
        <div>
            <p class="eyebrow">OpenHausakte Raumakte</p>
            <h1 id="room-print-title"><?= $e($room['name']) ?></h1>
            <p class="lead"><?= $e($room['object_name']) ?></p>
            <p class="meta-line">Erstellt am <?= $e($generatedAt) ?></p>
        </div>
        <div class="asset-print-qr">
            <div class="qr-code-frame" aria-label="QR-Code zur Raum-Geraeteliste">
                <?= $roomQr['svg'] ?>
            </div>
            <p class="qr-link-text"><?= $e($roomQr['relativeLink']) ?></p>
        </div>
    </header>

    <div class="content-block print-section">
        <h2>Raumdaten</h2>
        <dl class="print-dl">
            <div>
                <dt>Objekt</dt>
                <dd><?= $display($room['object_name'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Raum</dt>
                <dd><?= $display($room['name'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Beschreibung</dt>
                <dd><?= nl2br($display($room['description'] ?? null)) ?></dd>
            </div>
        </dl>
    </div>

    <?php if (!empty($room['photo_path'])): ?>
        <div class="content-block print-section">
            <h2>Raumfoto</h2>
            <div class="asset-photo-grid">
                <figure>
                    <img src="/rooms/photo?id=<?= (int) $room['id'] ?>" alt="Raumfoto von <?= $e($room['name']) ?>">
                    <figcaption><?= $e($room['name']) ?></figcaption>
                </figure>
            </div>
        </div>
    <?php endif; ?>

    <div class="content-block print-section">
        <h2>Raumdokumente</h2>
        <?php if ($documents === []): ?>
            <p>Keine aktiven Raumdokumente hinterlegt.</p>
        <?php else: ?>
            <div class="print-list">
                <?php foreach ($documents as $document): ?>
                    <article>
                        <p class="eyebrow"><?= $e($documentTypeLabels[$document['document_type']] ?? $document['document_type']) ?> · <?= $e($document['created_at'] ?? '') ?></p>
                        <h3><?= $e($document['title'] ?: $document['original_filename']) ?></h3>
                        <p><?= $e($document['original_filename']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="content-block print-section">
        <h2>Geraete im Raum</h2>
        <?php if ($assets === []): ?>
            <p>Keine aktiven Geraete in diesem Raum hinterlegt.</p>
        <?php else: ?>
            <div class="print-list">
                <?php foreach ($assets as $asset): ?>
                    <article>
                        <p class="eyebrow"><?= $e($statusLabels[$asset['status']] ?? $asset['status']) ?></p>
                        <h3><?= $e($asset['name']) ?></h3>
                        <dl class="compact-meta">
                            <div>
                                <dt>Kategorie</dt>
                                <dd><?= $display($asset['category_name'] ?? null) ?></dd>
                            </div>
                            <div>
                                <dt>Hersteller</dt>
                                <dd><?= $display($asset['manufacturer'] ?? null) ?></dd>
                            </div>
                            <div>
                                <dt>Modell</dt>
                                <dd><?= $display($asset['model'] ?? null) ?></dd>
                            </div>
                            <div>
                                <dt>Seriennummer</dt>
                                <dd><?= $display($asset['serial_number'] ?? null) ?></dd>
                            </div>
                            <div>
                                <dt>Naechste Wartung</dt>
                                <dd>
                                    <?php if (!empty($asset['next_maintenance_due_at'])): ?>
                                        <?= $e($asset['next_maintenance_title'] ?? 'Wartung') ?> am <?= $e($asset['next_maintenance_due_at']) ?>
                                    <?php else: ?>
                                        Nicht hinterlegt
                                    <?php endif; ?>
                                </dd>
                            </div>
                        </dl>
                        <p><a href="/assets/print?id=<?= (int) $asset['id'] ?>">Geraeteakte drucken</a></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="content-block print-section">
        <h2>Faellige Wartungen im Raum</h2>
        <?php if ($dueMaintenance === []): ?>
            <p>Keine faelligen Wartungen in diesem Raum.</p>
        <?php else: ?>
            <div class="print-list">
                <?php foreach ($dueMaintenance as $rule): ?>
                    <article>
                        <p class="eyebrow">Faellig am <?= $date($rule['next_due_at'] ?? null) ?></p>
                        <h3><?= $e($rule['title']) ?></h3>
                        <p><?= $e($rule['asset_name']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="content-block print-section">
        <h2>Demnaechst faellige Wartungen</h2>
        <?php if ($upcomingMaintenance === []): ?>
            <p>Keine Wartungen in den naechsten 30 Tagen.</p>
        <?php else: ?>
            <div class="print-list">
                <?php foreach ($upcomingMaintenance as $rule): ?>
                    <article>
                        <p class="eyebrow">Faellig am <?= $date($rule['next_due_at'] ?? null) ?></p>
                        <h3><?= $e($rule['title']) ?></h3>
                        <p><?= $e($rule['asset_name']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
