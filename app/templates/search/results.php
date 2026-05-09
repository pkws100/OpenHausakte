<?php

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$total = count($objects) + count($rooms) + count($assets);
$address = static function (array $object): string {
    return trim(implode(', ', array_filter([
        trim(implode(' ', array_filter([$object['postal_code'] ?? null, $object['city'] ?? null]))),
        $object['address_line1'] ?? null,
        $object['country'] ?? null,
    ])));
};
?>
<section class="page-section page-section-wide" aria-labelledby="search-title">
    <div class="page-heading">
        <div>
            <p class="eyebrow">Globale Suche</p>
            <h1 id="search-title">Suche</h1>
            <p class="lead">Durchsucht aktive Objekte, Raeume und Geraete, auf die du Zugriff hast.</p>
        </div>
    </div>

    <form class="search-panel" method="get" action="/search">
        <label for="search-q">Suchbegriff</label>
        <div class="search-row">
            <input id="search-q" type="search" name="q" value="<?= $e($query) ?>" placeholder="Objekt, Raum, Hersteller, Modell, Seriennummer">
            <button class="primary-button" type="submit">Suchen</button>
        </div>
    </form>

    <?php if (!$searched): ?>
        <div class="empty-state">
            <strong>Noch keine Suche gestartet</strong>
            <p>Gib einen Suchbegriff ein, um aktive Objekte, Raeume und Geraete zu finden.</p>
        </div>
    <?php elseif ($total === 0): ?>
        <div class="empty-state">
            <strong>Keine Treffer</strong>
            <p>Es wurden keine aktiven Objekte, Raeume oder Geraete zu „<?= $e($query) ?>“ gefunden.</p>
        </div>
    <?php else: ?>
        <p class="search-summary"><?= $total ?> Treffer zu „<?= $e($query) ?>“</p>

        <div class="content-block search-results-group">
            <h2>Objekte</h2>
            <?php if ($objects === []): ?>
                <p>Keine Objekt-Treffer.</p>
            <?php else: ?>
                <div class="card-list">
                    <?php foreach ($objects as $object): ?>
                        <article class="entity-card search-result-card">
                            <div>
                                <p class="eyebrow">Objekt</p>
                                <h3><?= $e($object['name']) ?></h3>
                                <p><?= $e($address($object)) ?: 'Keine Adresse hinterlegt' ?></p>
                                <?php if (!empty($object['description'])): ?>
                                    <p><?= $e(mb_substr((string) $object['description'], 0, 180)) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="inline-actions">
                                <a class="secondary-button" href="/objects/show?id=<?= (int) $object['id'] ?>">Objekt oeffnen</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="content-block search-results-group">
            <h2>Raeume</h2>
            <?php if ($rooms === []): ?>
                <p>Keine Raum-Treffer.</p>
            <?php else: ?>
                <div class="card-list">
                    <?php foreach ($rooms as $room): ?>
                        <article class="entity-card search-result-card">
                            <div>
                                <p class="eyebrow"><?= $e($room['object_name']) ?></p>
                                <h3><?= $e($room['name']) ?></h3>
                                <p><?= $e($room['description'] ?? '') ?: 'Keine Beschreibung hinterlegt' ?></p>
                            </div>
                            <div class="inline-actions">
                                <a class="secondary-button" href="/assets?room_id=<?= (int) $room['id'] ?>">Geraete im Raum anzeigen</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="content-block search-results-group">
            <h2>Geraete</h2>
            <?php if ($assets === []): ?>
                <p>Keine Geraete-Treffer.</p>
            <?php else: ?>
                <div class="card-list">
                    <?php foreach ($assets as $asset): ?>
                        <article class="entity-card search-result-card">
                            <div>
                                <p class="eyebrow"><?= $e($asset['object_name']) ?> / <?= $e($asset['room_name']) ?></p>
                                <h3><?= $e($asset['name']) ?></h3>
                                <p><?= $e(trim(implode(' / ', array_filter([$asset['category_name'] ?? null, $asset['manufacturer'] ?? null, $asset['model'] ?? null])))) ?: 'Keine Herstellerdaten hinterlegt' ?></p>
                                <p>Seriennummer: <?= $e($asset['serial_number'] ?? 'Keine') ?></p>
                                <?php if (!empty($asset['inventory_number'])): ?>
                                    <p>Inventarnummer: <?= $e($asset['inventory_number']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="inline-actions">
                                <a class="secondary-button" href="/assets/show?id=<?= (int) $asset['id'] ?>">Geraet oeffnen</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
