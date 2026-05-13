<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$currentRoomSort = $currentRoomSort ?? 'asc';
$roomSortOptions = $roomSortOptions ?? [
    'asc' => 'Nummer aufsteigend',
    'desc' => 'Nummer absteigend',
];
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
            <a class="secondary-button" href="/assets/overview?object_id=<?= (int) $object['id'] ?>">Geraeteliste</a>
            <?php if ($canManageAccess): ?>
                <a class="secondary-button" href="/objects/permissions?id=<?= (int) $object['id'] ?>">Zugriff verwalten</a>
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
            <a class="secondary-link" href="/rooms?object_id=<?= (int) $object['id'] ?>&amp;rooms_sort=<?= $e((string) $currentRoomSort) ?>">Raumliste oeffnen</a>
        </div>

        <?php if ($rooms === []): ?>
            <div class="empty-state">
                <strong>Noch keine Raeume</strong>
                <p><?= $canWrite ? 'Lege den ersten Raum fuer dieses Objekt an.' : 'In diesem Objekt sind noch keine aktiven Raeume sichtbar.' ?></p>
            </div>
        <?php else: ?>
            <div class="entity-list-tools" aria-label="Raeume sortieren">
                <span>Sortieren nach Nummer</span>
                <div class="entity-sort-options">
                    <?php foreach ($roomSortOptions as $sortValue => $sortLabel): ?>
                        <a
                            class="entity-sort-option<?= $currentRoomSort === $sortValue ? ' is-active' : '' ?>"
                            href="/objects/show?id=<?= (int) $object['id'] ?>&amp;rooms_sort=<?= $e((string) $sortValue) ?>"
                            <?= $currentRoomSort === $sortValue ? 'aria-current="page"' : '' ?>
                        ><?= $e((string) $sortLabel) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="card-list">
                <?php foreach ($rooms as $room): ?>
                    <?php
                    $assetCount = (int) ($room['asset_count'] ?? 0);
                    $assetLabel = $assetCount === 1 ? 'Geraet' : 'Geraete';
                    $assetAriaLabel = $assetCount === 1 ? '1 aktives Geraet' : $assetCount . ' aktive Geraete';
                    ?>
                    <article class="entity-card entity-list-card">
                        <details class="entity-card-details">
                            <summary class="entity-card-summary">
                                <span class="sr-only">Aktionen fuer <?= $e($room['name']) ?> anzeigen</span>
                                <span class="entity-card-summary-content">
                                    <span class="entity-card-main">
                                        <?php if (!empty($room['photo_path'])): ?>
                                            <img class="entity-thumbnail" src="/rooms/photo?id=<?= (int) $room['id'] ?>&amp;variant=thumb" width="72" height="72" decoding="async" loading="eager" alt="">
                                        <?php else: ?>
                                            <span class="entity-thumbnail placeholder" aria-hidden="true"><?= $e(mb_strtoupper(mb_substr($room['name'], 0, 1))) ?></span>
                                        <?php endif; ?>
                                        <span>
                                            <span class="entity-title-row">
                                                <span class="entity-card-title"><?= $e($room['name']) ?></span>
                                                <span class="entity-count-badge" aria-label="<?= $e($assetAriaLabel) ?>"><?= $assetCount ?> <?= $e($assetLabel) ?></span>
                                            </span>
                                            <span class="entity-card-subtext"><?= $e($room['description'] ?? '') ?: 'Keine Beschreibung hinterlegt' ?></span>
                                        </span>
                                    </span>
                                    <span class="entity-card-summary-meta">
                                        <span>Sortierung <?= (int) $room['sort_order'] ?></span>
                                        <span class="entity-card-chevron" aria-hidden="true"></span>
                                    </span>
                                </span>
                            </summary>
                            <div class="entity-card-actions">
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
                            </div>
                        </details>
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
