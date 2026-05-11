<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$asset = $asset ?? null;
?>
<section class="auth-panel form-panel" aria-labelledby="asset-form-title">
    <p class="eyebrow"><?= $e($room['name']) ?></p>
    <h1 id="asset-form-title"><?= $e($title) ?></h1>
    <form method="post" action="<?= $e($action) ?>" enctype="multipart/form-data" class="form-stack">
        <?= Csrf::field() ?>
        <input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>">
        <?php if ($asset !== null): ?>
            <input type="hidden" name="id" value="<?= (int) $asset['id'] ?>">
        <?php endif; ?>

        <label>
            <span>Name</span>
            <input type="text" name="name" value="<?= $e($asset['name'] ?? '') ?>" maxlength="190" required autofocus>
        </label>

        <div class="form-grid">
            <label>
                <span>Kategorie</span>
                <select name="category_id">
                    <option value="">Keine Kategorie</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= (int) ($asset['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>>
                            <?= $e($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Status</span>
                <select name="status">
                    <?php foreach ($statusLabels as $value => $label): ?>
                        <option value="<?= $e($value) ?>" <?= ($asset['status'] ?? 'active') === $value ? 'selected' : '' ?>>
                            <?= $e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <div class="form-grid">
            <label>
                <span>Hersteller</span>
                <input type="text" name="manufacturer" value="<?= $e($asset['manufacturer'] ?? '') ?>" maxlength="190">
            </label>
            <label>
                <span>Modell</span>
                <input type="text" name="model" value="<?= $e($asset['model'] ?? '') ?>" maxlength="190">
            </label>
        </div>

        <div class="form-grid">
            <label>
                <span>Seriennummer</span>
                <input type="text" name="serial_number" value="<?= $e($asset['serial_number'] ?? '') ?>" maxlength="190">
            </label>
            <label>
                <span>Inventarnummer</span>
                <input type="text" name="inventory_number" value="<?= $e($asset['inventory_number'] ?? '') ?>" maxlength="190">
            </label>
        </div>

        <div class="form-grid">
            <label>
                <span>Kaufdatum</span>
                <input type="date" name="purchase_date" value="<?= $e($asset['purchase_date'] ?? '') ?>">
            </label>
            <label>
                <span>Installationsdatum</span>
                <input type="date" name="install_date" value="<?= $e($asset['install_date'] ?? '') ?>">
            </label>
        </div>

        <label>
            <span>Garantie bis</span>
            <input type="date" name="warranty_until" value="<?= $e($asset['warranty_until'] ?? '') ?>">
        </label>
        <div class="form-grid">
            <label>
                <span>Hauptfoto optional</span>
                <input type="file" name="main_photo" accept=".jpg,.jpeg,.png,.webp,.avif,image/jpeg,image/png,image/webp,image/avif">
            </label>
            <label>
                <span>Typenschildfoto optional</span>
                <input type="file" name="nameplate_photo" accept=".jpg,.jpeg,.png,.webp,.avif,image/jpeg,image/png,image/webp,image/avif">
            </label>
        </div>
        <p class="meta-line">Fotos bis 20 MB werden automatisch ausgerichtet, verkleinert und als JPG gespeichert.</p>
        <?php if ($asset !== null && (!empty($asset['main_photo_path']) || !empty($asset['nameplate_photo_path']))): ?>
            <div class="asset-photo-preview-grid">
                <?php if (!empty($asset['main_photo_path'])): ?>
                    <figure>
                        <img src="/assets/photo?id=<?= (int) $asset['id'] ?>&type=main" alt="Hauptfoto von <?= $e($asset['name']) ?>">
                        <figcaption>Aktuelles Hauptfoto</figcaption>
                    </figure>
                <?php endif; ?>
                <?php if (!empty($asset['nameplate_photo_path'])): ?>
                    <figure>
                        <img src="/assets/photo?id=<?= (int) $asset['id'] ?>&type=nameplate" alt="Typenschildfoto von <?= $e($asset['name']) ?>">
                        <figcaption>Aktuelles Typenschildfoto</figcaption>
                    </figure>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <label>
            <span>Zustandsnotiz</span>
            <textarea name="condition_note" rows="4"><?= $e($asset['condition_note'] ?? '') ?></textarea>
        </label>
        <label>
            <span>Notizen</span>
            <textarea name="notes" rows="5"><?= $e($asset['notes'] ?? '') ?></textarea>
        </label>

        <button class="success-button" type="submit"><?= $e($submitLabel) ?></button>
        <a class="secondary-link" href="<?= $asset === null ? '/assets?room_id=' . (int) $room['id'] : '/assets/show?id=' . (int) $asset['id'] ?>">Abbrechen</a>
    </form>
</section>
