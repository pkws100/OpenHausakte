<?php

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$currentObjectId = null;
?>
<section class="page-section page-section-wide" aria-labelledby="assets-overview-title">
    <div class="page-heading">
        <div>
            <p class="eyebrow">Inventar</p>
            <h1 id="assets-overview-title">Alle Geraete</h1>
            <p class="lead">Kompakte Geraeteuebersicht ueber alle aktiven, fuer dich freigegebenen Objekte und Raeume.</p>
        </div>
        <div class="action-row compact-actions">
            <a class="secondary-button" href="/dashboard">Zum Dashboard</a>
            <a class="secondary-button" href="/objects">Objekte</a>
        </div>
    </div>

    <?php if ($assets === []): ?>
        <div class="empty-state">
            <strong>Noch keine Geraete</strong>
            <p>In deinen aktiven Raeumen sind aktuell keine aktiven Geraete erfasst.</p>
        </div>
    <?php else: ?>
        <div class="card-list">
            <?php foreach ($assets as $asset): ?>
                <?php if ($currentObjectId !== (int) $asset['object_id']): ?>
                    <?php $currentObjectId = (int) $asset['object_id']; ?>
                    <div class="overview-group-heading">
                        <h2><?= $e($asset['object_name'] ?? '') ?></h2>
                        <a class="secondary-link" href="/objects/show?id=<?= (int) $asset['object_id'] ?>">Objekt oeffnen</a>
                    </div>
                <?php endif; ?>
                <article class="entity-card">
                    <div class="entity-card-main">
                        <?php if (!empty($asset['main_photo_path'])): ?>
                            <img class="entity-thumbnail" src="/assets/photo?id=<?= (int) $asset['id'] ?>&amp;type=main" alt="">
                        <?php else: ?>
                            <div class="entity-thumbnail placeholder" aria-hidden="true"><?= $e(mb_strtoupper(mb_substr($asset['name'], 0, 1))) ?></div>
                        <?php endif; ?>
                        <div>
                            <p class="eyebrow"><?= $e($asset['room_name'] ?? '') ?></p>
                            <h2><?= $e($asset['name']) ?></h2>
                            <p><?= $e(trim(implode(' / ', array_filter([$asset['category_name'] ?? null, $asset['manufacturer'] ?? null, $asset['model'] ?? null])))) ?: 'Keine Herstellerdaten hinterlegt' ?></p>
                            <p class="meta-line">
                                <?= $e($statusLabels[$asset['status']] ?? ($asset['status'] ?? '')) ?>
                                <?php if (!empty($asset['next_maintenance_due_at'])): ?>
                                    · <?= $e($asset['next_maintenance_title'] ?? 'Wartung') ?> am <?= $e($asset['next_maintenance_due_at']) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <div class="inline-actions">
                        <a class="secondary-button" href="/assets/show?id=<?= (int) $asset['id'] ?>">Geraet oeffnen</a>
                        <a class="secondary-button" href="/assets?room_id=<?= (int) $asset['room_id'] ?>">Raum anzeigen</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
