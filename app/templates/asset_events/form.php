<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$event = $event ?? null;
?>
<section class="auth-panel form-panel" aria-labelledby="event-form-title">
    <p class="eyebrow"><?= $e($asset['object_name'] ?? '') ?> / <?= $e($asset['room_name'] ?? '') ?></p>
    <h1 id="event-form-title"><?= $e($title) ?></h1>
    <p class="lead"><?= $e($asset['name']) ?></p>

    <form method="post" action="<?= $e($action) ?>" class="form-stack">
        <?= Csrf::field() ?>
        <input type="hidden" name="asset_id" value="<?= (int) $asset['id'] ?>">
        <?php if ($event !== null): ?>
            <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <label>
                <span>Typ</span>
                <select name="event_type" required>
                    <?php foreach ($eventTypeLabels as $value => $label): ?>
                        <option value="<?= $e($value) ?>" <?= ($event['event_type'] ?? 'note') === $value ? 'selected' : '' ?>>
                            <?= $e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Datum</span>
                <input type="date" name="event_date" value="<?= $e($event['event_date'] ?? date('Y-m-d')) ?>" required>
            </label>
        </div>

        <label>
            <span>Titel</span>
            <input type="text" name="title" value="<?= $e($event['title'] ?? '') ?>" maxlength="190" required autofocus>
        </label>
        <label>
            <span>Beschreibung</span>
            <textarea name="description" rows="5"><?= $e($event['description'] ?? '') ?></textarea>
        </label>
        <label>
            <span>Kosten optional</span>
            <input type="text" inputmode="decimal" name="cost_amount" value="<?= $e($event['cost_amount'] ?? '') ?>" placeholder="0,00">
        </label>

        <button class="primary-button" type="submit"><?= $e($submitLabel) ?></button>
        <a class="secondary-link" href="/assets/show?id=<?= (int) $asset['id'] ?>">Abbrechen</a>
    </form>
</section>
