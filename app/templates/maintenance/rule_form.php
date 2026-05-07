<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$rule = $rule ?? null;
?>
<section class="auth-panel form-panel" aria-labelledby="maintenance-form-title">
    <p class="eyebrow"><?= $e($asset['object_name'] ?? '') ?> / <?= $e($asset['room_name'] ?? '') ?></p>
    <h1 id="maintenance-form-title"><?= $e($title) ?></h1>
    <p class="lead"><?= $e($asset['name']) ?></p>

    <form method="post" action="<?= $e($action) ?>" class="form-stack">
        <?= Csrf::field() ?>
        <input type="hidden" name="asset_id" value="<?= (int) $asset['id'] ?>">
        <?php if ($rule !== null): ?>
            <input type="hidden" name="id" value="<?= (int) $rule['id'] ?>">
        <?php endif; ?>

        <label>
            <span>Titel</span>
            <input type="text" name="title" value="<?= $e($rule['title'] ?? '') ?>" maxlength="190" required autofocus>
        </label>
        <label>
            <span>Beschreibung</span>
            <textarea name="description" rows="5"><?= $e($rule['description'] ?? '') ?></textarea>
        </label>

        <div class="form-grid">
            <label>
                <span>Intervall</span>
                <input type="number" name="interval_value" value="<?= (int) ($rule['interval_value'] ?? 1) ?>" min="1" step="1" required>
            </label>
            <label>
                <span>Einheit</span>
                <select name="interval_unit" required>
                    <?php foreach ($intervalUnitLabels as $value => $label): ?>
                        <option value="<?= $e($value) ?>" <?= ($rule['interval_unit'] ?? 'months') === $value ? 'selected' : '' ?>>
                            <?= $e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <div class="form-grid">
            <label>
                <span>Zuletzt erledigt optional</span>
                <input type="date" name="last_done_at" value="<?= $e($rule['last_done_at'] ?? '') ?>">
            </label>
            <label>
                <span>Naechste Faelligkeit optional</span>
                <input type="date" name="next_due_at" value="<?= $e($rule['next_due_at'] ?? '') ?>">
            </label>
        </div>

        <button class="primary-button" type="submit"><?= $e($submitLabel) ?></button>
        <a class="secondary-link" href="/assets/show?id=<?= (int) $asset['id'] ?>">Abbrechen</a>
    </form>
</section>
