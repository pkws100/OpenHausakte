<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$currentSort = $currentSort ?? 'updated';
$sortOptions = $sortOptions ?? [
    'updated' => 'Aktualitaet',
    'name' => 'Name',
    'rooms' => 'Raeume',
];
?>
<section class="page-section page-section-wide" aria-labelledby="objects-title">
    <div class="page-heading">
        <div>
            <p class="eyebrow">Inventarstruktur</p>
            <h1 id="objects-title">Objekte</h1>
            <p class="lead">Haeuser, Wohnungen, Werkstaetten oder andere Orte, in denen Raeume und spaeter Geraete verwaltet werden.</p>
        </div>
        <div class="action-row compact-actions">
            <?php if ($canCreateObject): ?>
                <a class="primary-button" href="/objects/new">Objekt anlegen</a>
            <?php endif; ?>
            <?php if ($canImportObject): ?>
                <a class="export-button" href="/objects/import">Objekt importieren</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($objects === []): ?>
        <div class="empty-state">
            <strong>Noch keine Objekte</strong>
            <p><?= $canCreateObject ? 'Lege zuerst ein Objekt an. Danach koennen Raeume innerhalb dieses Objekts erfasst werden.' : 'Dir sind aktuell keine aktiven Objekte zugewiesen.' ?></p>
        </div>
    <?php else: ?>
        <div class="object-list-tools" aria-label="Objekte sortieren">
            <span>Sortieren</span>
            <div class="object-sort-options">
                <?php foreach ($sortOptions as $sortValue => $sortLabel): ?>
                    <a
                        class="object-sort-option<?= $currentSort === $sortValue ? ' is-active' : '' ?>"
                        href="/objects?sort=<?= $e((string) $sortValue) ?>"
                        <?= $currentSort === $sortValue ? 'aria-current="page"' : '' ?>
                    ><?= $e((string) $sortLabel) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="card-list">
            <?php foreach ($objects as $object): ?>
                <article class="entity-card object-list-card">
                    <details class="object-card-details">
                        <summary class="object-card-summary">
                            <span class="sr-only">Aktionen fuer <?= $e($object['name']) ?> anzeigen</span>
                            <span class="object-card-summary-content">
                                <span class="entity-card-main">
                                    <?php if (!empty($object['thumbnail_storage_path'])): ?>
                                        <img class="entity-thumbnail" src="/objects/thumbnail?id=<?= (int) $object['id'] ?>&amp;variant=thumb" width="72" height="72" decoding="async" loading="eager" alt="">
                                    <?php else: ?>
                                        <span class="entity-thumbnail placeholder" aria-hidden="true"><?= $e(mb_strtoupper(mb_substr($object['name'], 0, 1))) ?></span>
                                    <?php endif; ?>
                                    <span>
                                        <span class="object-card-title"><?= $e($object['name']) ?></span>
                                        <span class="object-card-address"><?= $e(trim(implode(' ', array_filter([$object['postal_code'] ?? null, $object['city'] ?? null])))) ?: 'Keine Adresse hinterlegt' ?></span>
                                    </span>
                                </span>
                                <span class="object-card-summary-meta">
                                    <span><?= (int) $object['room_count'] ?> <?= (int) $object['room_count'] === 1 ? 'Raum' : 'Raeume' ?></span>
                                    <span class="object-card-chevron" aria-hidden="true"></span>
                                </span>
                            </span>
                        </summary>
                        <div class="object-card-actions">
                            <div class="inline-actions">
                                <a class="secondary-button" href="/objects/show?id=<?= (int) $object['id'] ?>">Details</a>
                                <?php if (!empty($object['can_write'])): ?>
                                    <a class="edit-button" href="/objects/edit?id=<?= (int) $object['id'] ?>">Bearbeiten</a>
                                <?php endif; ?>
                                <?php if (!empty($object['can_archive'])): ?>
                                    <form method="post" action="/objects/delete">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $object['id'] ?>">
                                        <button class="danger-button" type="submit">Archivieren</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </details>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
