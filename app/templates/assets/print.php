<?php

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$display = static fn (?string $value): string => $value === null || $value === '' ? 'Nicht hinterlegt' : $e($value);
$date = static fn (?string $value): string => $value === null || $value === '' ? 'Nicht hinterlegt' : $e($value);
?>
<section class="page-section page-section-wide asset-print-page" aria-labelledby="asset-print-title">
    <div class="print-actions inline-actions">
        <button class="primary-button" type="button" onclick="window.print()">Drucken</button>
        <a class="secondary-button" href="/assets/show?id=<?= (int) $asset['id'] ?>">Zurueck zum Geraet</a>
    </div>

    <header class="asset-print-header">
        <div>
            <p class="eyebrow">OpenHausakte Geraeteakte</p>
            <h1 id="asset-print-title"><?= $e($asset['name']) ?></h1>
            <p class="lead"><?= $e($asset['object_name']) ?> / <?= $e($asset['room_name']) ?></p>
            <p class="meta-line">Erstellt am <?= $e($generatedAt) ?></p>
        </div>
        <div class="asset-print-qr">
            <div class="qr-code-frame" aria-label="QR-Code zur Geraeteseite">
                <?= $assetQr['svg'] ?>
            </div>
            <p class="qr-link-text"><?= $e($assetQr['relativeLink']) ?></p>
        </div>
    </header>

    <div class="content-block print-section">
        <h2>Stammdaten</h2>
        <dl class="print-dl">
            <div>
                <dt>Objekt</dt>
                <dd><?= $display($asset['object_name'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Raum</dt>
                <dd><?= $display($asset['room_name'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Geraet</dt>
                <dd><?= $display($asset['name'] ?? null) ?></dd>
            </div>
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
                <dt>Kaufdatum</dt>
                <dd><?= $date($asset['purchase_date'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Installation</dt>
                <dd><?= $date($asset['install_date'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Garantie bis</dt>
                <dd><?= $date($asset['warranty_until'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Status</dt>
                <dd><?= $e($statusLabels[$asset['status']] ?? $asset['status']) ?></dd>
            </div>
        </dl>
    </div>

    <?php if (!empty($asset['main_photo_path']) || !empty($asset['nameplate_photo_path'])): ?>
        <div class="content-block print-section">
            <h2>Fotos</h2>
            <div class="asset-photo-grid">
                <?php if (!empty($asset['main_photo_path'])): ?>
                    <figure>
                        <img src="/assets/photo?id=<?= (int) $asset['id'] ?>&type=main" alt="Hauptfoto von <?= $e($asset['name']) ?>">
                        <figcaption>Hauptfoto</figcaption>
                    </figure>
                <?php endif; ?>
                <?php if (!empty($asset['nameplate_photo_path'])): ?>
                    <figure>
                        <img src="/assets/photo?id=<?= (int) $asset['id'] ?>&type=nameplate" alt="Typenschildfoto von <?= $e($asset['name']) ?>">
                        <figcaption>Typenschild</figcaption>
                    </figure>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="content-block print-section">
        <h2>Notizen</h2>
        <?php if (empty($asset['condition_note']) && empty($asset['notes'])): ?>
            <p>Nicht hinterlegt</p>
        <?php else: ?>
            <?php if (!empty($asset['condition_note'])): ?>
                <p><strong>Zustand:</strong> <?= nl2br($e($asset['condition_note'])) ?></p>
            <?php endif; ?>
            <?php if (!empty($asset['notes'])): ?>
                <p><?= nl2br($e($asset['notes'])) ?></p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="content-block print-section">
        <h2>Dokumente</h2>
        <?php if ($documents === []): ?>
            <p>Keine aktiven Dokumente hinterlegt.</p>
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
        <h2>Wartungsregeln</h2>
        <?php if ($maintenanceRules === []): ?>
            <p>Keine aktiven Wartungsregeln hinterlegt.</p>
        <?php else: ?>
            <div class="print-list">
                <?php foreach ($maintenanceRules as $rule): ?>
                    <article>
                        <p class="eyebrow">Naechste Faelligkeit: <?= $date($rule['next_due_at'] ?? null) ?></p>
                        <h3><?= $e($rule['title']) ?></h3>
                        <p>Intervall: alle <?= (int) $rule['interval_value'] ?> <?= $e($intervalUnitLabels[$rule['interval_unit']] ?? $rule['interval_unit']) ?></p>
                        <p>Letzte Erledigung: <?= $date($rule['last_done_at'] ?? null) ?></p>
                        <?php if (!empty($rule['description'])): ?>
                            <p><?= nl2br($e($rule['description'])) ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="content-block print-section">
        <h2>Erledigte Wartungen</h2>
        <?php if ($maintenanceEvents === []): ?>
            <p>Keine erledigten Wartungen hinterlegt.</p>
        <?php else: ?>
            <div class="print-list">
                <?php foreach ($maintenanceEvents as $maintenanceEvent): ?>
                    <article>
                        <p class="eyebrow">Erledigt am <?= $date($maintenanceEvent['done_at'] ?? null) ?></p>
                        <h3><?= $e($maintenanceEvent['title'] ?: ($maintenanceEvent['rule_title'] ?? 'Wartung')) ?></h3>
                        <?php if (!empty($maintenanceEvent['rule_title'])): ?>
                            <p>Regel: <?= $e($maintenanceEvent['rule_title']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($maintenanceEvent['note'])): ?>
                            <p><?= nl2br($e($maintenanceEvent['note'])) ?></p>
                        <?php endif; ?>
                        <?php if ($maintenanceEvent['cost_amount'] !== null): ?>
                            <p>Kosten: <?= $e((string) $maintenanceEvent['cost_amount']) ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="content-block print-section">
        <h2>Timeline</h2>
        <?php if ($events === []): ?>
            <p>Keine aktiven Ereignisse hinterlegt.</p>
        <?php else: ?>
            <div class="print-list">
                <?php foreach ($events as $event): ?>
                    <article>
                        <p class="eyebrow"><?= $e($event['event_date']) ?> · <?= $e($eventTypeLabels[$event['event_type']] ?? $event['event_type']) ?></p>
                        <h3><?= $e($event['title']) ?></h3>
                        <?php if (!empty($event['description'])): ?>
                            <p><?= nl2br($e($event['description'])) ?></p>
                        <?php endif; ?>
                        <?php if ($event['cost_amount'] !== null): ?>
                            <p>Kosten: <?= $e((string) $event['cost_amount']) ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
