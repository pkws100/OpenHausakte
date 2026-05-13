<?php

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="page-section" aria-labelledby="dashboard-title">
    <p class="eyebrow">OpenHausakte</p>
    <h1 id="dashboard-title">Dashboard</h1>
    <p class="lead">Angemeldet als <?= $e($user['display_name']) ?>.</p>

    <div class="status-grid">
        <a class="status-card" href="/objects">
            <span>Objekte</span>
            <strong><?= (int) ($counts['objects'] ?? 0) ?></strong>
        </a>
        <a class="status-card" href="/rooms/overview">
            <span>Raeume</span>
            <strong><?= (int) ($counts['rooms'] ?? 0) ?></strong>
        </a>
        <a class="status-card" href="/assets/overview">
            <span>Geraete</span>
            <strong><?= (int) ($counts['assets'] ?? 0) ?></strong>
        </a>
        <a class="status-card" href="/maintenance?filter=due">
            <span>Faellig</span>
            <strong><?= (int) ($counts['due_maintenance'] ?? count($dueMaintenance)) ?></strong>
        </a>
        <a class="status-card" href="/maintenance?filter=upcoming">
            <span>Naechste 30 Tage</span>
            <strong><?= (int) ($counts['upcoming_maintenance'] ?? count($upcomingMaintenance)) ?></strong>
        </a>
        <a class="status-card" href="/storage/overview">
            <span class="status-card-text">
                <span>Dateien</span>
                <small><?= $e($uploadStorage['file_label'] ?? '0 Dateien') ?></small>
            </span>
            <strong><?= $e($uploadStorage['size_label'] ?? '0 B') ?></strong>
        </a>
        <a class="status-card" href="/statistics">
            <span class="status-card-text">
                <span>Statistik</span>
                <small>Laufzeit, Garantie, Wartung</small>
            </span>
            <strong>›</strong>
        </a>
    </div>

    <div class="content-block">
        <div class="section-heading">
            <h2>Schnellaktionen</h2>
        </div>
        <div class="inline-actions">
            <a class="primary-button" href="/capture">Mit Assistent erfassen</a>
            <a class="secondary-button" href="/objects">Objekte oeffnen</a>
            <a class="secondary-button" href="/statistics">Statistik oeffnen</a>
            <?php if ($canCreateObject): ?>
                <a class="secondary-button" href="/objects/new">Objekt anlegen</a>
            <?php endif; ?>
            <a class="secondary-button" href="/search">Suchen</a>
        </div>
    </div>

    <div class="content-block">
        <h2>Suche</h2>
        <form class="search-row" method="get" action="/search">
            <label class="sr-only" for="dashboard-search-q">Suchbegriff</label>
            <input id="dashboard-search-q" type="search" name="q" placeholder="Objekt, Raum, Geraet, Seriennummer">
            <button class="primary-button" type="submit">Suchen</button>
        </form>
    </div>

    <div class="content-block">
        <h2>Zuletzt geaenderte Geraete</h2>
        <?php if ($recentAssets === []): ?>
            <div class="empty-state">
                <strong>Noch keine Geraete</strong>
                <p>Zuletzt bearbeitete Geraete erscheinen hier.</p>
            </div>
        <?php else: ?>
            <div class="card-list">
                <?php foreach ($recentAssets as $asset): ?>
                    <article class="entity-card">
                        <div>
                            <p class="eyebrow"><?= $e($asset['object_name']) ?> / <?= $e($asset['room_name']) ?></p>
                            <h3><?= $e($asset['name']) ?></h3>
                            <p><?= $e(trim(implode(' / ', array_filter([$asset['manufacturer'] ?? null, $asset['model'] ?? null])))) ?: 'Keine Herstellerdaten hinterlegt' ?></p>
                            <p class="meta-line">Aktualisiert: <?= $e($asset['updated_at'] ?? '') ?></p>
                        </div>
                        <div class="inline-actions">
                            <a class="secondary-button" href="/assets/show?id=<?= (int) $asset['id'] ?>">Zum Geraet</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="content-block">
        <h2>Faellige Wartungen</h2>
        <?php if ($dueMaintenance === []): ?>
            <div class="empty-state">
                <strong>Keine faelligen Wartungen</strong>
                <p>Aktuell sind keine aktiven Wartungsregeln ueberfaellig oder heute faellig.</p>
            </div>
        <?php else: ?>
            <div class="card-list">
                <?php foreach ($dueMaintenance as $rule): ?>
                    <article class="entity-card">
                        <div>
                            <p class="eyebrow"><?= $e($rule['object_name']) ?> / <?= $e($rule['room_name']) ?></p>
                            <h3><?= $e($rule['title']) ?></h3>
                            <p><?= $e($rule['asset_name']) ?> · faellig am <?= $e($rule['next_due_at']) ?></p>
                        </div>
                        <div class="inline-actions">
                            <a class="secondary-button" href="/assets/show?id=<?= (int) $rule['asset_id'] ?>">Zum Geraet</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="content-block">
        <h2>Demnaechst faellig</h2>
        <?php if ($upcomingMaintenance === []): ?>
            <div class="empty-state">
                <strong>Keine Termine in den naechsten 30 Tagen</strong>
                <p>Es gibt aktuell keine aktiven Wartungsregeln mit naher Faelligkeit.</p>
            </div>
        <?php else: ?>
            <div class="card-list">
                <?php foreach ($upcomingMaintenance as $rule): ?>
                    <article class="entity-card">
                        <div>
                            <p class="eyebrow"><?= $e($rule['object_name']) ?> / <?= $e($rule['room_name']) ?></p>
                            <h3><?= $e($rule['title']) ?></h3>
                            <p><?= $e($rule['asset_name']) ?> · faellig am <?= $e($rule['next_due_at']) ?></p>
                        </div>
                        <div class="inline-actions">
                            <a class="secondary-button" href="/assets/show?id=<?= (int) $rule['asset_id'] ?>">Zum Geraet</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="action-row">
        <a class="secondary-button" href="/settings">Einstellungen</a>
    </div>
</section>
