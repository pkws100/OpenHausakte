<?php

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$overviewObject = $overviewObject ?? null;
$isObjectFiltered = is_array($overviewObject);
$currentGroupId = null;
$relativeDueText = static function (?string $date): string {
    if ($date === null || $date === '') {
        return '';
    }

    $dueAt = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    if (!$dueAt instanceof DateTimeImmutable) {
        return '';
    }

    $today = new DateTimeImmutable('today');
    $days = (int) $today->diff($dueAt)->format('%r%a');

    if ($days === 0) {
        return 'heute faellig';
    }

    if ($days === 1) {
        return 'in 1 Tag';
    }

    if ($days > 1) {
        return 'in ' . $days . ' Tagen';
    }

    return abs($days) === 1 ? 'seit 1 Tag ueberfaellig' : 'seit ' . abs($days) . ' Tagen ueberfaellig';
};
$assetCompleteness = static function (array $asset): int {
    $checks = [
        trim((string) ($asset['name'] ?? '')) !== '',
        !empty($asset['category_id']) || !empty($asset['category_name']),
        trim((string) ($asset['manufacturer'] ?? '')) !== '',
        trim((string) ($asset['model'] ?? '')) !== '',
        trim((string) ($asset['serial_number'] ?? '')) !== '' || trim((string) ($asset['inventory_number'] ?? '')) !== '',
        trim((string) ($asset['purchase_date'] ?? '')) !== '',
        trim((string) ($asset['warranty_until'] ?? '')) !== '',
        trim((string) ($asset['main_photo_path'] ?? '')) !== '',
        trim((string) ($asset['nameplate_photo_path'] ?? '')) !== '',
        trim((string) ($asset['next_maintenance_due_at'] ?? '')) !== '',
    ];

    return (int) round((array_sum(array_map(static fn (bool $filled): int => $filled ? 1 : 0, $checks)) / count($checks)) * 100);
};
?>
<section class="page-section page-section-wide" aria-labelledby="assets-overview-title">
    <div class="page-heading">
        <div>
            <?php if ($isObjectFiltered): ?>
                <nav class="context-breadcrumb" aria-label="Aktueller Pfad">
                    <a href="/objects/show?id=<?= (int) $overviewObject['id'] ?>"><?= $e($overviewObject['name']) ?></a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">Geraeteliste</span>
                </nav>
                <h1 id="assets-overview-title">Geraeteliste</h1>
                <p class="lead">Alle aktiven Geraete in diesem Objekt, gruppiert nach Raum.</p>
            <?php else: ?>
                <p class="eyebrow">Inventar</p>
                <h1 id="assets-overview-title">Alle Geraete</h1>
                <p class="lead">Kompakte Geraeteuebersicht ueber alle aktiven, fuer dich freigegebenen Objekte und Raeume.</p>
            <?php endif; ?>
        </div>
        <div class="action-row compact-actions">
            <?php if ($isObjectFiltered): ?>
                <a class="secondary-button" href="/objects/show?id=<?= (int) $overviewObject['id'] ?>">Zum Objekt</a>
                <a class="secondary-button" href="/objects">Objekte</a>
                <a class="secondary-button" href="/dashboard">Zum Dashboard</a>
            <?php else: ?>
                <a class="secondary-button" href="/dashboard">Zum Dashboard</a>
                <a class="secondary-button" href="/objects">Objekte</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($assets === []): ?>
        <div class="empty-state">
            <strong>Noch keine Geraete</strong>
            <p><?= $isObjectFiltered ? 'In diesem Objekt sind aktuell keine aktiven Geraete erfasst.' : 'In deinen aktiven Raeumen sind aktuell keine aktiven Geraete erfasst.' ?></p>
        </div>
    <?php else: ?>
        <div class="card-list">
            <?php foreach ($assets as $asset): ?>
                <?php $groupId = $isObjectFiltered ? (int) $asset['room_id'] : (int) $asset['object_id']; ?>
                <?php if ($currentGroupId !== $groupId): ?>
                    <?php $currentGroupId = $groupId; ?>
                    <div class="overview-group-heading">
                        <h2><?= $e($isObjectFiltered ? ($asset['room_name'] ?? '') : ($asset['object_name'] ?? '')) ?></h2>
                        <?php if ($isObjectFiltered): ?>
                            <a class="secondary-button compact-button" href="/assets?room_id=<?= (int) $asset['room_id'] ?>">Raum-Geraete oeffnen</a>
                        <?php else: ?>
                            <a class="secondary-link" href="/objects/show?id=<?= (int) $asset['object_id'] ?>">Objekt oeffnen</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <article class="entity-card">
                    <div class="entity-card-main">
                        <?php if (!empty($asset['main_photo_path'])): ?>
                            <img class="entity-thumbnail" src="/assets/photo?id=<?= (int) $asset['id'] ?>&amp;type=main&amp;variant=thumb" width="72" height="72" decoding="async" loading="eager" alt="">
                        <?php else: ?>
                            <div class="entity-thumbnail placeholder" aria-hidden="true"><?= $e(mb_strtoupper(mb_substr($asset['name'], 0, 1))) ?></div>
                        <?php endif; ?>
                        <div>
                            <p class="eyebrow"><?= $e($asset['room_name'] ?? '') ?></p>
                            <h2><?= $e($asset['name']) ?></h2>
                            <p><?= $e(trim(implode(' / ', array_filter([$asset['category_name'] ?? null, $asset['manufacturer'] ?? null, $asset['model'] ?? null])))) ?: 'Keine Herstellerdaten hinterlegt' ?></p>
                            <p class="entity-summary-badges">
                                <span class="entity-count-badge<?= !empty($asset['next_maintenance_due_at']) ? '' : ' is-muted' ?>"><?= !empty($asset['next_maintenance_due_at']) ? 'Wartung geplant' : 'Keine Wartung' ?></span>
                                <span class="entity-count-badge is-info" aria-label="Datenvollstaendigkeit <?= $assetCompleteness($asset) ?> Prozent">Daten <?= $assetCompleteness($asset) ?>%</span>
                            </p>
                            <p class="meta-line">
                                <?= $e($statusLabels[$asset['status']] ?? ($asset['status'] ?? '')) ?>
                                <?php if (!empty($asset['next_maintenance_due_at'])): ?>
                                    <?php $maintenanceRelativeText = $relativeDueText($asset['next_maintenance_due_at'] ?? null); ?>
                                    · <?= $e($asset['next_maintenance_title'] ?? 'Wartung') ?> am <?= $e($asset['next_maintenance_due_at']) ?><?= $maintenanceRelativeText === '' ? '' : ' · ' . $e($maintenanceRelativeText) ?>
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
