<?php

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$currentFilter = $currentFilter ?? 'all';
$filterOptions = $filterOptions ?? [
    'all' => 'Alle',
    'due' => 'Faellig',
    'upcoming' => 'Naechste 30 Tage',
];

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

$renderEvents = static function (array $events) use ($e): void {
    if ($events === []) {
        ?>
        <div class="empty-state">
            <strong>Noch keine erledigten Wartungen</strong>
            <p>Erledigte Wartungen erscheinen hier, sobald eine Wartung abgeschlossen wurde.</p>
        </div>
        <?php
        return;
    }
    ?>
    <div class="card-list">
        <?php foreach ($events as $event): ?>
            <article class="entity-card">
                <div>
                    <p class="eyebrow"><?= $e($event['object_name'] ?? '') ?> / <?= $e($event['room_name'] ?? '') ?></p>
                    <h3><?= $e($event['title'] ?? ($event['rule_title'] ?? 'Wartung erledigt')) ?></h3>
                    <p><?= $e($event['asset_name'] ?? '') ?></p>
                    <p class="meta-line">Erledigt am <?= $e($event['done_at'] ?? '') ?></p>
                </div>
                <div class="inline-actions">
                    <a class="secondary-button" href="/assets/show?id=<?= (int) $event['asset_id'] ?>">Zum Geraet</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php
};

$renderAssetsWithoutRules = static function (array $assets) use ($e): void {
    if ($assets === []) {
        ?>
        <div class="empty-state">
            <strong>Alle sichtbaren Geraete haben eine Wartungsregel</strong>
            <p>Aktuell gibt es keine aktiven Geraete ohne aktive Wartungsregel in deinen berechtigten Objekten.</p>
        </div>
        <?php
        return;
    }
    ?>
    <div class="card-list">
        <?php foreach ($assets as $asset): ?>
            <article class="entity-card">
                <div>
                    <p class="eyebrow"><?= $e($asset['object_name'] ?? '') ?> / <?= $e($asset['room_name'] ?? '') ?></p>
                    <h3><?= $e($asset['asset_name'] ?? '') ?></h3>
                    <p><?= $e(trim((string) ($asset['manufacturer'] ?? '') . ' / ' . (string) ($asset['model'] ?? ''), ' /')) ?: 'Keine Hersteller-/Modelldaten hinterlegt' ?></p>
                    <p class="meta-line">Noch keine aktive Wartungsregel hinterlegt.</p>
                </div>
                <div class="inline-actions">
                    <a class="secondary-button" href="/assets/show?id=<?= (int) $asset['asset_id'] ?>">Zum Geraet</a>
                    <?php if (!empty($asset['can_create_rule'])): ?>
                        <a class="primary-button" href="/maintenance-rules/new?asset_id=<?= (int) $asset['asset_id'] ?>">Wartungsregel anlegen</a>
                    <?php endif; ?>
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
    <p class="lead"><?= $currentFilter === 'missing_rules' ? 'Aktive Geraete ohne aktive Wartungsregel.' : 'Faellige und demnaechst faellige Wartungsregeln der naechsten 30 Tage.' ?></p>

    <div class="entity-list-tools" aria-label="Wartungen filtern">
        <span>Ansicht</span>
        <div class="entity-sort-options">
            <?php foreach ($filterOptions as $filterValue => $filterLabel): ?>
                <a
                    class="entity-sort-option<?= $currentFilter === $filterValue ? ' is-active' : '' ?>"
                    href="/maintenance<?= $filterValue === 'all' ? '' : '?filter=' . $e((string) $filterValue) ?>"
                    <?= $currentFilter === $filterValue ? 'aria-current="page"' : '' ?>
                ><?= $e((string) $filterLabel) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($currentFilter === 'missing_rules'): ?>
    <div class="content-block">
        <div class="section-heading">
            <h2>Ohne Wartungsregel</h2>
        </div>
        <?php $renderAssetsWithoutRules($assetsWithoutMaintenance ?? []); ?>
    </div>
    <?php endif; ?>

    <?php if (!in_array($currentFilter, ['upcoming', 'missing_rules'], true)): ?>
    <div class="content-block">
        <div class="section-heading">
            <h2>Faellig</h2>
        </div>
        <?php $renderRules($dueMaintenance, 'Keine faelligen Wartungen', 'Aktuell ist keine aktive Wartungsregel ueberfaellig oder heute faellig.'); ?>
    </div>
    <?php endif; ?>

    <?php if (!in_array($currentFilter, ['due', 'missing_rules'], true)): ?>
    <div class="content-block">
        <div class="section-heading">
            <h2>Naechste 30 Tage</h2>
        </div>
        <?php $renderRules($upcomingMaintenance, 'Keine Termine in den naechsten 30 Tagen', 'Es gibt aktuell keine aktiven Wartungsregeln mit naher Faelligkeit.'); ?>
    </div>
    <?php endif; ?>

    <?php if ($currentFilter === 'all'): ?>
    <div class="content-block">
        <div class="section-heading">
            <h2>Spaeter faellig</h2>
        </div>
        <?php $renderRules($laterMaintenance ?? [], 'Keine spaeteren Wartungen', 'Aktuell sind keine aktiven Wartungsregeln nach den naechsten 30 Tagen geplant.'); ?>
    </div>

    <div class="content-block">
        <div class="section-heading">
            <h2>Zuletzt erledigt</h2>
        </div>
        <?php $renderEvents($recentMaintenanceEvents ?? []); ?>
    </div>
    <?php endif; ?>
</section>
