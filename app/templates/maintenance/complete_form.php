<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="auth-panel form-panel" aria-labelledby="maintenance-complete-title">
    <p class="eyebrow"><?= $e($asset['object_name'] ?? '') ?> / <?= $e($asset['room_name'] ?? '') ?></p>
    <h1 id="maintenance-complete-title"><?= $e($title) ?></h1>
    <p class="lead"><?= $e($asset['name']) ?> · <?= $e($rule['title']) ?></p>

    <form method="post" action="/maintenance-rules/complete" class="form-stack">
        <?= Csrf::field() ?>
        <input type="hidden" name="id" value="<?= (int) $rule['id'] ?>">

        <div class="form-grid">
            <label>
                <span>Erledigt am</span>
                <input type="date" name="done_at" value="<?= $e($doneAt) ?>" required autofocus>
            </label>
            <label>
                <span>Kosten optional</span>
                <input type="text" name="cost_amount" inputmode="decimal" placeholder="0,00">
            </label>
        </div>

        <label>
            <span>Kurzer Titel</span>
            <input type="text" name="title" value="<?= $e($defaultTitle) ?>" maxlength="190" required>
        </label>

        <label>
            <span>Beschreibung / Notiz</span>
            <textarea name="note" rows="5"></textarea>
        </label>

        <button class="primary-button" type="submit">Wartung speichern</button>
        <a class="secondary-link" href="/assets/show?id=<?= (int) $asset['id'] ?>">Abbrechen</a>
    </form>
</section>
