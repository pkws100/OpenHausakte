<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$currentRoomSort = $currentRoomSort ?? 'asc';
$roomSortOptions = $roomSortOptions ?? [
    'asc' => 'Nummer aufsteigend',
    'desc' => 'Nummer absteigend',
];
?>
<section class="page-section page-section-wide" aria-labelledby="rooms-title">
    <div class="page-heading">
        <div>
            <p class="eyebrow">Raeume</p>
            <h1 id="rooms-title"><?= $e($object['name']) ?></h1>
            <p class="lead">Raeume und Bereiche dieses Objekts.</p>
        </div>
        <?php if ($canWrite): ?>
            <a class="primary-button" href="/rooms/new?object_id=<?= (int) $object['id'] ?>">Raum anlegen</a>
        <?php endif; ?>
    </div>

    <?php if ($rooms === []): ?>
        <div class="empty-state">
            <strong>Noch keine Raeume</strong>
            <p><?= $canWrite ? 'Lege den ersten Raum fuer dieses Objekt an.' : 'In diesem Objekt sind noch keine Raeume sichtbar.' ?></p>
        </div>
    <?php else: ?>
        <div class="entity-list-tools" aria-label="Raeume sortieren">
            <span>Sortieren nach Nummer</span>
            <div class="entity-sort-options">
                <?php foreach ($roomSortOptions as $sortValue => $sortLabel): ?>
                    <a
                        class="entity-sort-option<?= $currentRoomSort === $sortValue ? ' is-active' : '' ?>"
                        href="/rooms?object_id=<?= (int) $object['id'] ?>&amp;rooms_sort=<?= $e((string) $sortValue) ?>"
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

    <div class="action-row">
        <a class="secondary-button" href="/objects/show?id=<?= (int) $object['id'] ?>&amp;rooms_sort=<?= $e((string) $currentRoomSort) ?>">Zurueck zum Objekt</a>
    </div>
</section>
