<?php

$pageScripts = [
    '/assets/vendor/chart.umd.min.js',
    '/assets/js/statistics.js',
];

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$n = static fn (int|float $value): string => number_format((float) $value, 0, ',', '.');
$money = static fn (int|float $value): string => number_format((float) $value, 2, ',', '.') . ' EUR';
$summary = $statistics['summary'] ?? [];
$chartJson = json_encode(
    $statistics['charts'] ?? [],
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
) ?: '{}';
$chartHasLabels = static function (array $charts, string $key): bool {
    return isset($charts[$key]['labels'])
        && is_array($charts[$key]['labels'])
        && $charts[$key]['labels'] !== [];
};

$assetMeta = static function (array $asset) use ($e): string {
    return $e(trim(implode(' / ', array_filter([
        $asset['object_name'] ?? null,
        $asset['room_name'] ?? null,
        $asset['display_manufacturer'] ?? null,
        $asset['model'] ?? null,
    ]))));
};

$empty = static function (string $title, string $text) use ($e): void {
    ?>
    <div class="empty-state">
        <strong><?= $e($title) ?></strong>
        <p><?= $e($text) ?></p>
    </div>
    <?php
};
?>
<script id="statistics-chart-data" type="application/json"><?= $chartJson ?></script>

<section class="page-section page-section-wide statistics-page" aria-labelledby="statistics-title">
    <div class="page-heading">
        <div>
            <p class="eyebrow">Auswertung</p>
            <h1 id="statistics-title">Statistik</h1>
            <p class="lead">Lebensdauer, Garantie, Wartungen und Reparaturereignisse fuer aktive, berechtigte Geraete.</p>
        </div>
        <div class="action-row compact-actions">
            <a class="secondary-button" href="/dashboard">Zum Dashboard</a>
            <a class="secondary-button" href="/assets/overview">Geraete oeffnen</a>
            <a class="secondary-button" href="/maintenance">Wartung</a>
        </div>
    </div>

    <div class="status-grid statistics-summary-grid">
        <article class="status-card-static">
            <span>Geraete</span>
            <strong><?= $n((int) ($summary['asset_count'] ?? 0)) ?></strong>
        </article>
        <article class="status-card-static">
            <span>Laufzeitdaten</span>
            <strong><?= $n((int) ($summary['known_runtime_count'] ?? 0)) ?></strong>
        </article>
        <article class="status-card-static">
            <span>Garantie bald/abgelaufen</span>
            <strong><?= $n((int) ($summary['warranty_soon_count'] ?? 0) + (int) ($summary['warranty_expired_count'] ?? 0)) ?></strong>
        </article>
        <article class="status-card-static">
            <span>Wartungen</span>
            <strong><?= $n((int) ($summary['maintenance_event_count'] ?? 0)) ?></strong>
        </article>
        <article class="status-card-static">
            <span>Defekt/Reparatur</span>
            <strong><?= $n((int) ($summary['lifecycle_event_count'] ?? 0)) ?></strong>
        </article>
        <article class="status-card-static">
            <span>Reparaturkosten</span>
            <strong><?= $e($money((float) ($summary['repair_cost_total'] ?? 0))) ?></strong>
        </article>
    </div>

    <div class="content-block">
        <div>
            <h2>Diagramme</h2>
            <p>Die Grafiken ergaenzen die Tabellen. Alle Werte bleiben darunter auch ohne JavaScript lesbar.</p>
        </div>
        <div class="statistics-chart-grid" aria-label="Statistikdiagramme">
            <figure class="statistics-chart-card<?= $chartHasLabels($statistics['charts'] ?? [], 'runtime') ? '' : ' is-empty' ?>">
                <figcaption>Top-Laufzeiten</figcaption>
                <div class="statistics-chart-frame">
                    <canvas data-statistics-chart="runtime" aria-label="Top-Geraete nach Laufzeit"></canvas>
                </div>
                <p class="statistics-chart-empty">Noch keine Laufzeitdaten.</p>
            </figure>
            <figure class="statistics-chart-card<?= $chartHasLabels($statistics['charts'] ?? [], 'maintenance') ? '' : ' is-empty' ?>">
                <figcaption>Meiste Wartungen</figcaption>
                <div class="statistics-chart-frame">
                    <canvas data-statistics-chart="maintenance" aria-label="Top-Geraete nach Wartungsanzahl"></canvas>
                </div>
                <p class="statistics-chart-empty">Noch keine Wartungshistorie.</p>
            </figure>
            <figure class="statistics-chart-card<?= $chartHasLabels($statistics['charts'] ?? [], 'repairs_by_manufacturer') ? '' : ' is-empty' ?>">
                <figcaption>Defekte/Reparaturen nach Hersteller</figcaption>
                <div class="statistics-chart-frame">
                    <canvas data-statistics-chart="repairs_by_manufacturer" aria-label="Defekte und Reparaturen nach Hersteller"></canvas>
                </div>
                <p class="statistics-chart-empty">Noch keine Reparaturereignisse.</p>
            </figure>
            <figure class="statistics-chart-card<?= $chartHasLabels($statistics['charts'] ?? [], 'status') ? '' : ' is-empty' ?>">
                <figcaption>Statusverteilung</figcaption>
                <div class="statistics-chart-frame">
                    <canvas data-statistics-chart="status" aria-label="Geraete nach Status"></canvas>
                </div>
                <p class="statistics-chart-empty">Noch keine Statusdaten.</p>
            </figure>
            <figure class="statistics-chart-card<?= $chartHasLabels($statistics['charts'] ?? [], 'warranty') ? '' : ' is-empty' ?>">
                <figcaption>Garantiegruppen</figcaption>
                <div class="statistics-chart-frame">
                    <canvas data-statistics-chart="warranty" aria-label="Geraete nach Garantiegruppe"></canvas>
                </div>
                <p class="statistics-chart-empty">Noch keine Garantiedaten.</p>
            </figure>
        </div>
    </div>

    <div class="content-block">
        <h2>Laengste Laufzeit</h2>
        <?php if (($statistics['longest_running'] ?? []) === []): ?>
            <?php $empty('Noch keine Laufzeitdaten', 'Pflege Kauf- oder Installationsdaten, damit langlebige Geraete hier sichtbar werden.'); ?>
        <?php else: ?>
            <div class="statistics-list">
                <?php foreach ($statistics['longest_running'] as $asset): ?>
                    <article class="statistics-row">
                        <div>
                            <h3><a href="/assets/show?id=<?= (int) $asset['id'] ?>"><?= $e($asset['name']) ?></a></h3>
                            <p><?= $assetMeta($asset) ?></p>
                            <p class="meta-line"><?= $e($asset['runtime_source_label'] ?? 'Datum') ?>: <?= $e(substr((string) ($asset['runtime_started_at']?->format('Y-m-d') ?? ''), 0, 10)) ?></p>
                        </div>
                        <strong><?= $e($asset['runtime_label'] ?? '') ?></strong>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="content-block">
        <h2>Garantie im Blick</h2>
        <p>Warnfenster: <?= (int) ($statistics['warranty_soon_days'] ?? 90) ?> Tage.</p>
        <?php if (($statistics['warranty_rows'] ?? []) === []): ?>
            <?php $empty('Keine kritischen Garantiefristen', 'Aktuell sind keine gepflegten Garantieenden abgelaufen oder bald faellig.'); ?>
        <?php else: ?>
            <div class="statistics-list">
                <?php foreach ($statistics['warranty_rows'] as $asset): ?>
                    <article class="statistics-row">
                        <div>
                            <h3><a href="/assets/show?id=<?= (int) $asset['id'] ?>"><?= $e($asset['name']) ?></a></h3>
                            <p><?= $assetMeta($asset) ?></p>
                            <p class="meta-line">Garantie bis <?= $e($asset['warranty_until'] ?? '') ?> · <?= $e($asset['warranty_distance_label'] ?? '') ?></p>
                        </div>
                        <span class="entity-count-badge<?= ($asset['warranty_group'] ?? '') === 'Abgelaufen' ? ' is-muted' : '' ?>"><?= $e($asset['warranty_group'] ?? '') ?></span>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="statistics-two-column">
        <div class="content-block">
            <h2>Meiste Wartungen</h2>
            <?php if (($statistics['most_maintained'] ?? []) === []): ?>
                <?php $empty('Noch keine Wartungshistorie', 'Erledigte Wartungen erscheinen hier nach Anzahl pro Geraet.'); ?>
            <?php else: ?>
                <div class="statistics-list">
                    <?php foreach ($statistics['most_maintained'] as $asset): ?>
                        <article class="statistics-row">
                            <div>
                                <h3><a href="/assets/show?id=<?= (int) $asset['id'] ?>"><?= $e($asset['name']) ?></a></h3>
                                <p><?= $assetMeta($asset) ?></p>
                                <p class="meta-line">Letzte Wartung: <?= $e($asset['last_maintenance_at'] ?? 'unbekannt') ?></p>
                            </div>
                            <strong><?= $n((int) ($asset['maintenance_count'] ?? 0)) ?></strong>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="content-block">
            <h2>Defekte und Reparaturen</h2>
            <p>Die Ersatzteilnaeherung basiert in v1 auf gepflegten Timeline-Ereignissen.</p>
            <?php if (($statistics['most_repairs'] ?? []) === []): ?>
                <?php $empty('Keine Ereignisse erfasst', 'Defekte, Reparaturen und Austauschereignisse erscheinen hier nach Anzahl pro Geraet.'); ?>
            <?php else: ?>
                <div class="statistics-list">
                    <?php foreach ($statistics['most_repairs'] as $asset): ?>
                        <article class="statistics-row">
                            <div>
                                <h3><a href="/assets/show?id=<?= (int) $asset['id'] ?>"><?= $e($asset['name']) ?></a></h3>
                                <p><?= $assetMeta($asset) ?></p>
                                <p class="meta-line">Kosten: <?= $e($money((float) ($asset['repair_cost_total'] ?? 0))) ?></p>
                            </div>
                            <strong><?= $n((int) ($asset['lifecycle_event_count'] ?? 0)) ?></strong>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="statistics-two-column">
        <div class="content-block">
            <h2>Ersetzt oder ausgetauscht</h2>
            <?php if (($statistics['replaced'] ?? []) === []): ?>
                <?php $empty('Keine Austauschereignisse', 'Geraete mit Status oder Ereignis Ersetzt erscheinen hier.'); ?>
            <?php else: ?>
                <div class="statistics-list">
                    <?php foreach ($statistics['replaced'] as $asset): ?>
                        <article class="statistics-row">
                            <div>
                                <h3><a href="/assets/show?id=<?= (int) $asset['id'] ?>"><?= $e($asset['name']) ?></a></h3>
                                <p><?= $assetMeta($asset) ?></p>
                            </div>
                            <span class="entity-count-badge">Ersetzt</span>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="content-block">
            <h2>Herstellergruppen</h2>
            <?php if (($statistics['manufacturers'] ?? []) === []): ?>
                <?php $empty('Noch keine Geraete', 'Sobald Geraete gepflegt sind, werden Herstellergruppen und Produktmuster sichtbar.'); ?>
            <?php else: ?>
                <div class="statistics-list">
                    <?php foreach ($statistics['manufacturers'] as $manufacturer): ?>
                        <article class="statistics-row statistics-row-wide">
                            <div>
                                <h3><?= $e($manufacturer['name'] ?? '') ?></h3>
                                <p><?= $n((int) ($manufacturer['asset_count'] ?? 0)) ?> Geraete · Laufzeit Ø <?= $e($manufacturer['average_runtime_label'] ?? 'Keine Datengrundlage') ?></p>
                                <p class="meta-line"><?= $n((int) ($manufacturer['maintenance_count'] ?? 0)) ?> Wartungen · <?= $n((int) ($manufacturer['lifecycle_event_count'] ?? 0)) ?> Defekt-/Reparaturereignisse</p>
                            </div>
                            <strong><?= $e($money((float) ($manufacturer['repair_cost_total'] ?? 0))) ?></strong>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
