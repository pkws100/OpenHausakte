<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$display = static fn (?string $value): string => $value === null || $value === '' ? 'Nicht hinterlegt' : $e($value);
?>
<section class="page-section page-section-wide" aria-labelledby="asset-title">
    <div class="page-heading">
        <div>
            <p class="eyebrow"><?= $e($asset['object_name']) ?> / <?= $e($asset['room_name']) ?></p>
            <h1 id="asset-title"><?= $e($asset['name']) ?></h1>
            <p class="lead"><?= $e($statusLabels[$asset['status']] ?? $asset['status']) ?></p>
        </div>
        <div class="action-row compact-actions">
            <a class="secondary-button" href="/assets/edit?id=<?= (int) $asset['id'] ?>">Bearbeiten</a>
            <a class="primary-button" href="/assets/new?room_id=<?= (int) $asset['room_id'] ?>">Weiteres Geraet</a>
        </div>
    </div>

    <div class="content-block">
        <h2>Stammdaten</h2>
        <dl>
            <div>
                <dt>Kategorie</dt>
                <dd><?= $display($asset['category_name'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Hersteller</dt>
                <dd><?= $display($asset['manufacturer'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Modell</dt>
                <dd><?= $display($asset['model'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Seriennummer</dt>
                <dd><?= $display($asset['serial_number'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Inventarnummer</dt>
                <dd><?= $display($asset['inventory_number'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Kaufdatum</dt>
                <dd><?= $display($asset['purchase_date'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Installationsdatum</dt>
                <dd><?= $display($asset['install_date'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Garantie bis</dt>
                <dd><?= $display($asset['warranty_until'] ?? null) ?></dd>
            </div>
        </dl>
    </div>

    <?php if (!empty($asset['condition_note']) || !empty($asset['notes'])): ?>
        <div class="content-block">
            <h2>Notizen</h2>
            <?php if (!empty($asset['condition_note'])): ?>
                <p><strong>Zustand:</strong> <?= nl2br($e($asset['condition_note'])) ?></p>
            <?php endif; ?>
            <?php if (!empty($asset['notes'])): ?>
                <p><?= nl2br($e($asset['notes'])) ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="inline-actions">
        <a class="secondary-button" href="/assets?room_id=<?= (int) $asset['room_id'] ?>">Zur Geraeteliste</a>
        <form method="post" action="/assets/delete">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= (int) $asset['id'] ?>">
            <button class="danger-button" type="submit">Geraet archivieren</button>
        </form>
    </div>
</section>
