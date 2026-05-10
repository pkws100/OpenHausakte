<?php

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="page-section" aria-labelledby="dashboard-title">
    <p class="eyebrow">OpenHausakte</p>
    <h1 id="dashboard-title">Dashboard</h1>
    <p class="lead">Angemeldet als <?= $e($user['display_name']) ?>.</p>

    <div class="status-grid">
        <article>
            <span>Objekte</span>
            <strong><?= (int) ($counts['objects'] ?? 0) ?></strong>
        </article>
        <article>
            <span>Raeume</span>
            <strong><?= (int) ($counts['rooms'] ?? 0) ?></strong>
        </article>
        <article>
            <span>Geraete</span>
            <strong><?= (int) ($counts['assets'] ?? 0) ?></strong>
        </article>
        <article>
            <span>Faellig</span>
            <strong><?= count($dueMaintenance) ?></strong>
        </article>
        <article>
            <span>Naechste 30 Tage</span>
            <strong><?= count($upcomingMaintenance) ?></strong>
        </article>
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
        <a class="primary-button" href="/objects">Objekte verwalten</a>
        <?php if ($canCreateObject): ?>
            <a class="secondary-button" href="/objects/new">Objekt anlegen</a>
        <?php endif; ?>
        <a class="secondary-button" href="/account/password">Passwort aendern</a>
    </div>
</section>
