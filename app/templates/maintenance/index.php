<?php

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$renderRules = static function (array $rules, string $emptyTitle, string $emptyText) use ($e): void {
    if ($rules === []) {
        ?>
        <div class="empty-state">
            <strong><?= $e($emptyTitle) ?></strong>
            <p><?= $e($emptyText) ?></p>
        </div>
        <?php
        return;
    }
    ?>
    <div class="card-list">
        <?php foreach ($rules as $rule): ?>
            <article class="entity-card">
                <div>
                    <p class="eyebrow"><?= $e($rule['object_name'] ?? '') ?> / <?= $e($rule['room_name'] ?? '') ?></p>
                    <h3><?= $e($rule['title'] ?? '') ?></h3>
                    <p><?= $e($rule['asset_name'] ?? '') ?></p>
                    <p class="meta-line">Faellig am <?= $e($rule['next_due_at'] ?? '') ?></p>
                </div>
                <div class="inline-actions">
                    <?php if (!empty($rule['can_complete'])): ?>
                        <a class="warning-button" href="/maintenance-rules/complete?id=<?= (int) $rule['id'] ?>">Erledigen</a>
                    <?php endif; ?>
                    <a class="secondary-button" href="/assets/show?id=<?= (int) $rule['asset_id'] ?>">Zum Geraet</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php
};
?>
<section class="page-section" aria-labelledby="maintenance-title">
    <p class="eyebrow">Wartung</p>
    <h1 id="maintenance-title">Wartung</h1>
    <p class="lead">Faellige und demnaechst faellige Wartungsregeln der naechsten 30 Tage.</p>

    <div class="content-block">
        <div class="section-heading">
            <h2>Faellig</h2>
        </div>
        <?php $renderRules($dueMaintenance, 'Keine faelligen Wartungen', 'Aktuell ist keine aktive Wartungsregel ueberfaellig oder heute faellig.'); ?>
    </div>

    <div class="content-block">
        <div class="section-heading">
            <h2>Naechste 30 Tage</h2>
        </div>
        <?php $renderRules($upcomingMaintenance, 'Keine Termine in den naechsten 30 Tagen', 'Es gibt aktuell keine aktiven Wartungsregeln mit naher Faelligkeit.'); ?>
    </div>
</section>
