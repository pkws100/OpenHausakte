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

    <div class="document-upload-options">
        <form method="post" action="/documents" enctype="multipart/form-data" class="form-stack document-upload-option">
            <h2>Dokument hochladen</h2>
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
        </form>

        <form method="post" action="/documents" enctype="multipart/form-data" class="form-stack document-upload-option">
            <h2>Beleg als Scan erfassen</h2>
            <?= Csrf::field() ?>
            <input type="hidden" name="target_type" value="<?= $e($targetType) ?>">
            <input type="hidden" name="target_id" value="<?= (int) $target['id'] ?>">
            <input type="hidden" name="upload_mode" value="scan">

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
                <span>Scan-Foto</span>
                <input type="file" name="document" accept="image/*,.jpg,.jpeg,.png,.webp,.avif" capture="environment" required>
            </label>
            <p class="meta-line">JPG, PNG, WEBP oder AVIF bis 20 MB. Der Scan wird farbig optimiert, auf maximal 2000 px Kantenlaenge begrenzt und als JPG gespeichert. OCR wird noch nicht ausgefuehrt.</p>

            <button class="success-button" type="submit">Beleg als Scan speichern</button>
        </form>
    </div>

    <div class="action-row">
        <a class="secondary-link" href="<?= $e($backUrl) ?>">Abbrechen</a>
    </div>
</section>
