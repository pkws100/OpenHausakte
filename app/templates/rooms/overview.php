<?php

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$currentObjectId = null;
?>
<section class="page-section page-section-wide" aria-labelledby="rooms-overview-title">
    <div class="page-heading">
        <div>
            <p class="eyebrow">Inventarstruktur</p>
            <h1 id="rooms-overview-title">Alle Raeume</h1>
            <p class="lead">Kompakte Raumuebersicht ueber alle aktiven, fuer dich freigegebenen Objekte.</p>
        </div>
        <div class="action-row compact-actions">
            <a class="secondary-button" href="/dashboard">Zum Dashboard</a>
            <a class="secondary-button" href="/objects">Objekte</a>
        </div>
    </div>

    <?php if ($rooms === []): ?>
        <div class="empty-state">
            <strong>Noch keine Raeume</strong>
            <p>In deinen aktiven Objekten sind aktuell keine aktiven Raeume erfasst.</p>
        </div>
    <?php else: ?>
        <div class="card-list">
            <?php foreach ($rooms as $room): ?>
                <?php if ($currentObjectId !== (int) $room['object_id']): ?>
                    <?php $currentObjectId = (int) $room['object_id']; ?>
                    <div class="overview-group-heading">
                        <h2><?= $e($room['object_name'] ?? '') ?></h2>
                        <a class="secondary-link" href="/objects/show?id=<?= (int) $room['object_id'] ?>">Objekt oeffnen</a>
                    </div>
                <?php endif; ?>
                <?php
                $assetCount = (int) ($room['asset_count'] ?? 0);
                $assetLabel = $assetCount === 1 ? 'Geraet' : 'Geraete';
                $assetAriaLabel = $assetCount === 1 ? '1 aktives Geraet' : $assetCount . ' aktive Geraete';
                ?>
                <article class="entity-card">
                    <div class="entity-card-main">
                        <?php if (!empty($room['photo_path'])): ?>
                            <img class="entity-thumbnail" src="/rooms/photo?id=<?= (int) $room['id'] ?>&amp;variant=thumb" width="72" height="72" decoding="async" loading="eager" alt="">
                        <?php else: ?>
                            <div class="entity-thumbnail placeholder" aria-hidden="true"><?= $e(mb_strtoupper(mb_substr($room['name'], 0, 1))) ?></div>
                        <?php endif; ?>
                        <div>
                            <div class="entity-title-row">
                                <h2><?= $e($room['name']) ?></h2>
                                <span class="entity-count-badge" aria-label="<?= $e($assetAriaLabel) ?>"><?= $assetCount ?> <?= $e($assetLabel) ?></span>
                            </div>
                            <p><?= $e($room['description'] ?? '') ?: 'Keine Beschreibung hinterlegt' ?></p>
                            <p class="meta-line">Sortierung <?= (int) ($room['sort_order'] ?? 0) ?></p>
                        </div>
                    </div>
                    <div class="inline-actions">
                        <a class="secondary-button" href="/assets?room_id=<?= (int) $room['id'] ?>">Geraete anzeigen</a>
                        <a class="secondary-button" href="/rooms/print?id=<?= (int) $room['id'] ?>">Raumakte</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
