<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$room = $room ?? null;
?>
<section class="auth-panel form-panel" aria-labelledby="room-form-title">
    <p class="eyebrow"><?= $e($object['name']) ?></p>
    <h1 id="room-form-title"><?= $e($title) ?></h1>
    <form method="post" action="<?= $e($action) ?>" enctype="multipart/form-data" class="form-stack">
        <?= Csrf::field() ?>
        <input type="hidden" name="object_id" value="<?= (int) $object['id'] ?>">
        <?php if ($room !== null): ?>
            <input type="hidden" name="id" value="<?= (int) $room['id'] ?>">
        <?php endif; ?>

        <label>
            <span>Name</span>
            <input type="text" name="name" value="<?= $e($room['name'] ?? '') ?>" maxlength="190" required autofocus>
        </label>
        <label>
            <span>Beschreibung</span>
            <textarea name="description" rows="5"><?= $e($room['description'] ?? '') ?></textarea>
        </label>
        <label>
            <span>Sortierung</span>
            <input type="number" name="sort_order" value="<?= (int) ($room['sort_order'] ?? 0) ?>" step="1">
        </label>
        <label>
            <span>Raumfoto optional</span>
            <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp,.avif,image/jpeg,image/png,image/webp,image/avif">
        </label>
        <p class="meta-line">Fotos bis 20 MB werden automatisch ausgerichtet, verkleinert und als JPG gespeichert.</p>
        <?php if ($room !== null && !empty($room['photo_path'])): ?>
            <div class="asset-photo-preview-grid">
                <figure>
                    <img src="/rooms/photo?id=<?= (int) $room['id'] ?>" alt="Raumfoto von <?= $e($room['name']) ?>">
                    <figcaption>Aktuelles Raumfoto</figcaption>
                </figure>
            </div>
        <?php endif; ?>

        <button class="success-button" type="submit"><?= $e($submitLabel) ?></button>
        <a class="secondary-link" href="/rooms?object_id=<?= (int) $object['id'] ?>">Abbrechen</a>
    </form>
</section>
