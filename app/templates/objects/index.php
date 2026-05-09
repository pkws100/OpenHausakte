<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="page-section page-section-wide" aria-labelledby="objects-title">
    <div class="page-heading">
        <div>
            <p class="eyebrow">Inventarstruktur</p>
            <h1 id="objects-title">Objekte</h1>
            <p class="lead">Haeuser, Wohnungen, Werkstaetten oder andere Orte, in denen Raeume und spaeter Geraete verwaltet werden.</p>
        </div>
        <?php if ($canCreateObject): ?>
            <a class="primary-button" href="/objects/new">Objekt anlegen</a>
        <?php endif; ?>
    </div>

    <?php if ($objects === []): ?>
        <div class="empty-state">
            <strong>Noch keine Objekte</strong>
            <p><?= $canCreateObject ? 'Lege zuerst ein Objekt an. Danach koennen Raeume innerhalb dieses Objekts erfasst werden.' : 'Dir sind aktuell keine aktiven Objekte zugewiesen.' ?></p>
        </div>
    <?php else: ?>
        <div class="card-list">
            <?php foreach ($objects as $object): ?>
                <article class="entity-card">
                    <div class="object-card-main">
                        <?php if (!empty($object['thumbnail_storage_path'])): ?>
                            <img class="object-thumbnail" src="/objects/thumbnail?id=<?= (int) $object['id'] ?>" alt="">
                        <?php else: ?>
                            <div class="object-thumbnail placeholder" aria-hidden="true"><?= $e(mb_strtoupper(mb_substr($object['name'], 0, 1))) ?></div>
                        <?php endif; ?>
                        <div>
                            <h2><?= $e($object['name']) ?></h2>
                            <p><?= $e(trim(implode(' ', array_filter([$object['postal_code'] ?? null, $object['city'] ?? null])))) ?: 'Keine Adresse hinterlegt' ?></p>
                        </div>
                    </div>
                    <dl class="compact-meta">
                        <div>
                            <dt>Raeume</dt>
                            <dd><?= (int) $object['room_count'] ?></dd>
                        </div>
                    </dl>
                    <div class="inline-actions">
                        <a class="secondary-button" href="/objects/show?id=<?= (int) $object['id'] ?>">Details</a>
                        <?php if (!empty($object['can_write'])): ?>
                            <a class="secondary-button" href="/objects/edit?id=<?= (int) $object['id'] ?>">Bearbeiten</a>
                        <?php endif; ?>
                        <?php if (!empty($object['can_archive'])): ?>
                            <form method="post" action="/objects/delete">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="id" value="<?= (int) $object['id'] ?>">
                                <button class="danger-button" type="submit">Archivieren</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
