<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="auth-panel form-panel" aria-labelledby="document-form-title">
    <p class="eyebrow"><?= $e($asset['object_name']) ?> / <?= $e($asset['room_name']) ?></p>
    <h1 id="document-form-title">Dokument hochladen</h1>
    <p class="lead"><?= $e($asset['name']) ?></p>

    <form method="post" action="/documents" enctype="multipart/form-data" class="form-stack">
        <?= Csrf::field() ?>
        <input type="hidden" name="asset_id" value="<?= (int) $asset['id'] ?>">

        <label>
            <span>Dokumenttyp</span>
            <select name="document_type">
                <?php foreach ($documentTypeLabels as $value => $label): ?>
                    <option value="<?= $e($value) ?>"><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            <span>Titel optional</span>
            <input type="text" name="title" maxlength="190">
        </label>
        <label>
            <span>Datei</span>
            <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp" required>
        </label>
        <p class="meta-line">PDF bis 10 MB. Fotos bis 20 MB werden automatisch ausgerichtet, verkleinert und als JPG gespeichert.</p>

        <button class="primary-button" type="submit">Dokument hochladen</button>
        <a class="secondary-link" href="/assets/show?id=<?= (int) $asset['id'] ?>">Abbrechen</a>
    </form>
</section>
