<?php

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$display = static fn (?string $value): string => $value === null || $value === '' ? 'Nicht hinterlegt' : $e($value);
$date = static fn (?string $value): string => $value === null || $value === '' ? 'Nicht hinterlegt' : $e($value);
$address = array_filter([
    $object['address_line1'] ?? null,
    $object['address_line2'] ?? null,
    trim(implode(' ', array_filter([$object['postal_code'] ?? null, $object['city'] ?? null]))),
    $object['country'] ?? null,
]);
$objectLink = '/objects/show?id=' . (int) $object['id'];
?>
<section class="page-section page-section-wide asset-print-page" aria-labelledby="object-print-title">
    <div class="print-actions inline-actions">
        <button class="primary-button" type="button" onclick="window.print()">Drucken</button>
        <a class="secondary-button" href="<?= $e($objectLink) ?>">Zurueck zum Objekt</a>
    </div>

    <header class="asset-print-header object-print-header">
        <div>
            <p class="eyebrow">OpenHausakte Objektakte</p>
            <h1 id="object-print-title"><?= $e($object['name']) ?></h1>
            <p class="lead"><?= $address === [] ? 'Keine Adresse hinterlegt.' : $e(implode(', ', $address)) ?></p>
            <p class="meta-line">Erstellt am <?= $e($generatedAt) ?></p>
        </div>
        <div class="object-print-media">
            <?php if (!empty($object['thumbnail_storage_path'])): ?>
                <img class="object-print-thumbnail" src="/objects/thumbnail?id=<?= (int) $object['id'] ?>" alt="">
            <?php endif; ?>
            <p class="qr-link-text"><?= $e($objectLink) ?></p>
        </div>
    </header>

    <div class="content-block print-section">
        <h2>Objektdaten</h2>
        <dl class="print-dl">
            <div>
                <dt>Objekt</dt>
                <dd><?= $display($object['name'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Adresse</dt>
                <dd><?= $address === [] ? 'Nicht hinterlegt' : $e(implode(', ', $address)) ?></dd>
            </div>
            <div>
                <dt>Beschreibung</dt>
                <dd><?= nl2br($display($object['description'] ?? null)) ?></dd>
            </div>
            <div>
                <dt>Objektuebersicht</dt>
                <dd><a href="<?= $e($objectLink) ?>"><?= $e($objectLink) ?></a></dd>
            </div>
        </dl>
    </div>

    <div class="content-block print-section">
        <h2>Raeume und Geraete</h2>
        <?php if ($rooms === []): ?>
            <p>Keine aktiven Raeume in diesem Objekt hinterlegt.</p>
        <?php else: ?>
            <div class="print-list">
                <?php foreach ($rooms as $room): ?>
                    <article>
                        <p class="eyebrow">Raum</p>
                        <h3><?= $e($room['name']) ?></h3>
                        <?php if (!empty($room['description'])): ?>
                            <p><?= nl2br($e($room['description'])) ?></p>
                        <?php endif; ?>
                        <p><a href="/rooms/print?id=<?= (int) $room['id'] ?>">Raumakte drucken</a></p>

                        <?php if (($room['assets'] ?? []) === []): ?>
                            <p>Keine aktiven Geraete in diesem Raum hinterlegt.</p>
                        <?php else: ?>
                            <div class="print-asset-list">
                                <?php foreach ($room['assets'] as $asset): ?>
                                    <section class="print-asset-item">
                                        <h4><?= $e($asset['name']) ?></h4>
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
                                                <dt>Status</dt>
                                                <dd><?= $e($statusLabels[$asset['status']] ?? $asset['status']) ?></dd>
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
                                    </section>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="content-block print-section">
        <h2>Faellige Wartungen im Objekt</h2>
        <?php if ($dueMaintenance === []): ?>
            <p>Keine faelligen Wartungen in diesem Objekt.</p>
        <?php else: ?>
            <div class="print-list">
                <?php foreach ($dueMaintenance as $rule): ?>
                    <article>
                        <p class="eyebrow">Faellig am <?= $date($rule['next_due_at'] ?? null) ?></p>
                        <h3><?= $e($rule['title']) ?></h3>
                        <p><?= $e($rule['room_name']) ?> / <?= $e($rule['asset_name']) ?></p>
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
                        <p><?= $e($rule['room_name']) ?> / <?= $e($rule['asset_name']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
