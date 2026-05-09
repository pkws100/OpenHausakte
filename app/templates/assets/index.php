<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="page-section page-section-wide" aria-labelledby="assets-title">
    <div class="page-heading">
        <div>
            <p class="eyebrow"><?= $e($room['object_name']) ?> / <?= $e($room['name']) ?></p>
            <h1 id="assets-title">Geraete</h1>
            <p class="lead">Geraete und Anlagen in diesem Raum.</p>
        </div>
        <div class="inline-actions">
            <?php if ($canWrite): ?>
                <a class="primary-button" href="/assets/new?room_id=<?= (int) $room['id'] ?>">Geraet anlegen</a>
            <?php endif; ?>
            <a class="secondary-button" href="/rooms/print?id=<?= (int) $room['id'] ?>">Raumakte drucken</a>
        </div>
    </div>

    <div class="content-block qr-section">
        <div class="section-heading">
            <h2>Raum-QR-Code</h2>
            <a class="secondary-button" href="<?= $e($roomQr['printLink']) ?>">Druckansicht</a>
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

    <?php if ($assets === []): ?>
        <div class="empty-state">
            <strong>Noch keine Geraete</strong>
            <p><?= $canWrite ? 'Lege das erste Geraet fuer diesen Raum an. Nur Name und Raum sind Pflicht.' : 'In diesem Raum sind noch keine aktiven Geraete sichtbar.' ?></p>
        </div>
    <?php else: ?>
        <div class="card-list">
            <?php foreach ($assets as $asset): ?>
                <article class="entity-card">
                    <div>
                        <h2><?= $e($asset['name']) ?></h2>
                        <p><?= $e(trim(implode(' / ', array_filter([$asset['manufacturer'] ?? null, $asset['model'] ?? null])))) ?: 'Keine Herstellerdaten hinterlegt' ?></p>
                    </div>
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
                    </dl>
                    <div class="inline-actions">
                        <a class="secondary-button" href="/assets/show?id=<?= (int) $asset['id'] ?>">Details</a>
                        <?php if ($canWrite): ?>
                            <a class="secondary-button" href="/assets/edit?id=<?= (int) $asset['id'] ?>">Bearbeiten</a>
                            <form method="post" action="/assets/delete">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="id" value="<?= (int) $asset['id'] ?>">
                                <button class="danger-button" type="submit">Archivieren</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="action-row">
        <a class="secondary-button" href="/rooms?object_id=<?= (int) $room['object_id'] ?>">Zurueck zu den Raeumen</a>
        <a class="secondary-button" href="/objects/show?id=<?= (int) $room['object_id'] ?>">Zurueck zum Objekt</a>
    </div>
</section>
