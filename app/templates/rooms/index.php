<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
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
                                <h2><?= $e($room['name']) ?></h2>
                                <span class="entity-count-badge" aria-label="<?= $e($assetAriaLabel) ?>"><?= $assetCount ?> <?= $e($assetLabel) ?></span>
                            </div>
                            <p><?= $e($room['description'] ?? '') ?: 'Keine Beschreibung hinterlegt' ?></p>
                        </div>
                    </div>
                    <dl class="compact-meta">
                        <div>
                            <dt>Sortierung</dt>
                            <dd><?= (int) $room['sort_order'] ?></dd>
                        </div>
                        <div>
                            <dt>Geraete</dt>
                            <dd><?= (int) $room['asset_count'] ?></dd>
                        </div>
                    </dl>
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

    <div class="action-row">
        <a class="secondary-button" href="/objects/show?id=<?= (int) $object['id'] ?>">Zurueck zum Objekt</a>
    </div>
</section>
