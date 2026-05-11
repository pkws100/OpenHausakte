<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$object = $object ?? null;
?>
<section class="auth-panel form-panel" aria-labelledby="object-form-title">
    <p class="eyebrow">Objekt</p>
    <h1 id="object-form-title"><?= $e($title) ?></h1>
    <form method="post" action="<?= $e($action) ?>" enctype="multipart/form-data" class="form-stack">
        <?= Csrf::field() ?>
        <?php if ($object !== null): ?>
            <input type="hidden" name="id" value="<?= (int) $object['id'] ?>">
        <?php endif; ?>

        <label>
            <span>Name</span>
            <input type="text" name="name" value="<?= $e($object['name'] ?? '') ?>" maxlength="190" required autofocus>
        </label>
        <label>
            <span>Adresse 1</span>
            <input type="text" name="address_line1" value="<?= $e($object['address_line1'] ?? '') ?>" maxlength="190">
        </label>
        <label>
            <span>Adresse 2</span>
            <input type="text" name="address_line2" value="<?= $e($object['address_line2'] ?? '') ?>" maxlength="190">
        </label>
        <div class="form-grid">
            <label>
                <span>PLZ</span>
                <input type="text" name="postal_code" value="<?= $e($object['postal_code'] ?? '') ?>" maxlength="40">
            </label>
            <label>
                <span>Ort</span>
                <input type="text" name="city" value="<?= $e($object['city'] ?? '') ?>" maxlength="120">
            </label>
        </div>
        <label>
            <span>Land</span>
            <input type="text" name="country" value="<?= $e($object['country'] ?? '') ?>" maxlength="120">
        </label>
        <label>
            <span>Beschreibung</span>
            <textarea name="description" rows="5"><?= $e($object['description'] ?? '') ?></textarea>
        </label>
        <label>
            <span>Thumbnail optional</span>
            <input type="file" name="thumbnail" accept=".jpg,.jpeg,.png,.webp,.avif,image/jpeg,image/png,image/webp,image/avif">
        </label>
        <p class="meta-line">Fotos bis 20 MB werden automatisch ausgerichtet, verkleinert und als JPG gespeichert.</p>
        <?php if ($object !== null && !empty($object['thumbnail_storage_path'])): ?>
            <p class="meta-line">Aktuelles Thumbnail ist in der Objektliste sichtbar. Ein neuer Upload ersetzt es.</p>
        <?php endif; ?>

        <button class="success-button" type="submit"><?= $e($submitLabel) ?></button>
        <a class="secondary-link" href="<?= $object === null ? '/objects' : '/objects/show?id=' . (int) $object['id'] ?>">Abbrechen</a>
    </form>
</section>
