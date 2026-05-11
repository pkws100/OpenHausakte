<?php

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$summary = $storageOverview['summary'] ?? [];
$volume = $storageOverview['volume'] ?? [];
$typeGroups = $storageOverview['type_groups'] ?? [];
$files = $storageOverview['files'] ?? [];
$fileLabel = ((int) ($summary['file_count'] ?? 0)) === 1 ? '1 Datei' : (int) ($summary['file_count'] ?? 0) . ' Dateien';
$volumeUsedPercent = max(0, min(100, (int) ($volume['used_percent'] ?? 0)));
?>
<section class="page-section page-section-wide" aria-labelledby="storage-overview-title">
    <div class="page-heading">
        <div>
            <p class="eyebrow">Dashboard / Dateien</p>
            <h1 id="storage-overview-title">Upload-Speicher</h1>
            <p class="lead">Uebersicht ueber aktive Upload-Dateien, Dateitypen und belegten Speicher fuer deine freigegebenen Objekte.</p>
        </div>
        <div class="action-row compact-actions">
            <a class="secondary-button" href="/dashboard">Zum Dashboard</a>
            <a class="secondary-button" href="/objects">Objekte</a>
        </div>
    </div>

    <div class="status-grid storage-status-grid">
        <article class="status-card status-card-static">
            <span>Dateien</span>
            <strong><?= $e($fileLabel) ?></strong>
        </article>
        <article class="status-card status-card-static">
            <span>Belegt</span>
            <strong><?= $e($summary['total_label'] ?? '0 B') ?></strong>
        </article>
        <article class="status-card status-card-static">
            <span>Frei</span>
            <strong><?= $e($volume['free_label'] ?? '0 B') ?></strong>
        </article>
        <article class="status-card status-card-static">
            <span>Storage gesamt</span>
            <strong><?= $e($volume['total_label'] ?? '0 B') ?></strong>
        </article>
    </div>

    <div class="content-block">
        <div class="section-heading">
            <h2>Storage-Volume</h2>
            <p class="meta-line"><?= $volumeUsedPercent ?>% des Upload-Storage-Volumes belegt.</p>
        </div>
        <div class="storage-meter" aria-label="Storage belegt <?= $volumeUsedPercent ?> Prozent">
            <span style="width: <?= $volumeUsedPercent ?>%"></span>
        </div>
    </div>

    <div class="content-block">
        <div class="section-heading">
            <h2>Dateitypen</h2>
            <p class="meta-line">Gezählt werden echte gespeicherte Dateien. AVIF-Uploads erscheinen nach der Normalisierung als JPG.</p>
        </div>

        <?php if ($typeGroups === []): ?>
            <div class="empty-state">
                <strong>Noch keine Upload-Dateien</strong>
                <p>Aktive Dokumente und Fotos erscheinen hier, sobald sie in berechtigten Objekten gespeichert sind.</p>
            </div>
        <?php else: ?>
            <div class="storage-type-grid">
                <?php foreach ($typeGroups as $group): ?>
                    <?php $groupPercent = max(0, min(100, (int) ($group['percent'] ?? 0))); ?>
                    <article class="storage-type-card">
                        <div>
                            <h3><?= $e($group['type_label'] ?? 'Sonstige') ?></h3>
                            <p class="meta-line"><?= (int) ($group['file_count'] ?? 0) ?> <?= (int) ($group['file_count'] ?? 0) === 1 ? 'Datei' : 'Dateien' ?></p>
                        </div>
                        <strong><?= $e($group['total_label'] ?? '0 B') ?></strong>
                        <div class="storage-meter is-small" aria-label="<?= $groupPercent ?> Prozent der Upload-Dateien">
                            <span style="width: <?= $groupPercent ?>%"></span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="content-block">
        <div class="section-heading">
            <h2>Dateien</h2>
            <p class="meta-line">Nach Speicherbedarf sortiert. Interne Storage-Pfade werden nicht angezeigt.</p>
        </div>

        <?php if ($files === []): ?>
            <div class="empty-state">
                <strong>Keine Dateien gefunden</strong>
                <p>Es gibt aktuell keine aktiven Upload-Dateien in deinen sichtbaren Objekten.</p>
            </div>
        <?php else: ?>
            <div class="storage-file-list">
                <?php foreach ($files as $file): ?>
                    <article class="storage-file-card">
                        <div class="storage-file-main">
                            <span class="entity-count-badge is-info"><?= $e($file['type_label'] ?? 'Datei') ?></span>
                            <div>
                                <h3><?= $e($file['display_name'] ?? 'Datei') ?></h3>
                                <p><?= $e($file['context_label'] ?? 'OpenHausakte') ?></p>
                                <p class="meta-line">
                                    <?= $e($file['source_label'] ?? 'Datei') ?> · <?= $e($file['size_label'] ?? '0 B') ?>
                                    <?php if (!empty($file['updated_at'])): ?>
                                        · aktualisiert <?= $e($file['updated_at']) ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                        <div class="inline-actions compact-actions">
                            <a class="secondary-button" href="<?= $e($file['context_url'] ?? '/dashboard') ?>">Kontext</a>
                            <?php if (!empty($file['download_url'])): ?>
                                <a class="download-button" href="<?= $e($file['download_url']) ?>">Download</a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
