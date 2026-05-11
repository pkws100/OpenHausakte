<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$address = array_filter([
    $object['address_line1'] ?? null,
    $object['address_line2'] ?? null,
    trim(implode(' ', array_filter([$object['postal_code'] ?? null, $object['city'] ?? null]))),
    $object['country'] ?? null,
]);
?>
<section class="page-section page-section-wide" aria-labelledby="object-title">
    <div class="page-heading">
        <div>
            <p class="eyebrow">Objekt</p>
            <h1 id="object-title"><?= $e($object['name']) ?></h1>
            <p class="lead"><?= $address === [] ? 'Keine Adresse hinterlegt.' : $e(implode(', ', $address)) ?></p>
        </div>
        <div class="action-row compact-actions">
            <?php if ($canWrite): ?>
                <a class="primary-button" href="/rooms/new?object_id=<?= (int) $object['id'] ?>">Raum anlegen</a>
                <a class="edit-button" href="/objects/edit?id=<?= (int) $object['id'] ?>">Bearbeiten</a>
            <?php endif; ?>
            <a class="print-button" href="/objects/print?id=<?= (int) $object['id'] ?>">Objektakte drucken</a>
            <a class="export-button" href="/objects/export?id=<?= (int) $object['id'] ?>">Archiv-ZIP exportieren</a>
            <a class="export-button" href="/objects/export-bundle?id=<?= (int) $object['id'] ?>">Import-Bundle exportieren</a>
        </div>
    </div>

    <?php if (!empty($object['description'])): ?>
        <div class="content-block">
            <h2>Notiz</h2>
            <p><?= nl2br($e($object['description'])) ?></p>
        </div>
    <?php endif; ?>

    <div class="content-block">
        <div class="section-heading">
            <h2>Raeume</h2>
            <a class="secondary-link" href="/rooms?object_id=<?= (int) $object['id'] ?>">Raumliste oeffnen</a>
        </div>

        <?php if ($rooms === []): ?>
            <div class="empty-state">
                <strong>Noch keine Raeume</strong>
                <p><?= $canWrite ? 'Lege den ersten Raum fuer dieses Objekt an.' : 'In diesem Objekt sind noch keine aktiven Raeume sichtbar.' ?></p>
            </div>
        <?php else: ?>
            <div class="card-list">
                <?php foreach ($rooms as $room): ?>
                    <?php
                    $assetCount = (int) ($room['asset_count'] ?? 0);
                    $assetLabel = $assetCount === 1 ? 'Geraet' : 'Geraete';
                    $assetAriaLabel = $assetCount === 1 ? '1 aktives Geraet' : $assetCount . ' aktive Geraete';
                    ?>
                    <article class="entity-card">
                        <div class="entity-card-main">
                            <?php if (!empty($room['photo_path'])): ?>
                                <img class="entity-thumbnail" src="/rooms/photo?id=<?= (int) $room['id'] ?>" alt="">
                            <?php else: ?>
                                <div class="entity-thumbnail placeholder" aria-hidden="true"><?= $e(mb_strtoupper(mb_substr($room['name'], 0, 1))) ?></div>
                            <?php endif; ?>
                            <div>
                                <div class="entity-title-row">
                                    <h3><?= $e($room['name']) ?></h3>
                                    <span class="entity-count-badge" aria-label="<?= $e($assetAriaLabel) ?>"><?= $assetCount ?> <?= $e($assetLabel) ?></span>
                                </div>
                                <p><?= $e($room['description'] ?? '') ?: 'Keine Beschreibung hinterlegt' ?></p>
                            </div>
                        </div>
                        <div class="inline-actions">
                            <a class="secondary-button" href="/assets?room_id=<?= (int) $room['id'] ?>">Geraete</a>
                            <?php if ($canWrite): ?>
                                <a class="secondary-button" href="/assets/new?room_id=<?= (int) $room['id'] ?>">Geraet anlegen</a>
                                <a class="edit-button" href="/rooms/edit?id=<?= (int) $room['id'] ?>">Bearbeiten</a>
                                <form method="post" action="/rooms/delete">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $room['id'] ?>">
                                    <button class="danger-button" type="submit">Archivieren</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="inline-actions">
        <a class="secondary-button" href="/objects">Zur Objektliste</a>
        <?php if ($canArchive): ?>
            <form method="post" action="/objects/delete">
                <?= Csrf::field() ?>
                <input type="hidden" name="id" value="<?= (int) $object['id'] ?>">
                <button class="danger-button" type="submit">Objekt archivieren</button>
            </form>
        <?php endif; ?>
    </div>
</section>
