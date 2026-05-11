<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$targetType = (string) ($target['target_type'] ?? 'asset');
$targetLabel = $targetType === 'room' ? 'Raumdokument' : 'Geraetedokument';
$targetName = $targetType === 'room' ? (string) $target['name'] : (string) $target['name'];
$backUrl = $targetType === 'room' ? '/assets?room_id=' . (int) $target['id'] : '/assets/show?id=' . (int) $target['id'];
?>
<section class="auth-panel form-panel" aria-labelledby="document-form-title">
    <p class="eyebrow">
        <?= $targetType === 'room'
            ? $e($target['object_name'])
            : $e($target['object_name']) . ' / ' . $e($target['room_name']) ?>
    </p>
    <h1 id="document-form-title"><?= $e($targetLabel) ?> hochladen</h1>
    <p class="lead"><?= $e($targetName) ?></p>

    <form method="post" action="/documents" enctype="multipart/form-data" class="form-stack">
        <?= Csrf::field() ?>
        <input type="hidden" name="target_type" value="<?= $e($targetType) ?>">
        <input type="hidden" name="target_id" value="<?= (int) $target['id'] ?>">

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
            <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png,.webp,.avif,application/pdf,image/jpeg,image/png,image/webp,image/avif" required>
        </label>
        <p class="meta-line">PDF bis 10 MB. Fotos bis 20 MB werden automatisch ausgerichtet, verkleinert und als JPG gespeichert.</p>

        <button class="success-button" type="submit">Dokument hochladen</button>
        <a class="secondary-link" href="<?= $e($backUrl) ?>">Abbrechen</a>
    </form>
</section>
