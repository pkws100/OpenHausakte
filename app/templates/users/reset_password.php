<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="auth-panel form-panel" aria-labelledby="reset-password-title">
    <p class="eyebrow">Administration</p>
    <h1 id="reset-password-title">Passwort neu setzen</h1>
    <p class="lead"><?= $e($managedUser['display_name']) ?> · <?= $e($managedUser['email']) ?></p>

    <form method="post" action="/users/reset-password" class="form-stack">
        <?= Csrf::field() ?>
        <input type="hidden" name="id" value="<?= (int) $managedUser['id'] ?>">

        <div class="form-grid">
            <label>
                <span>Neues Passwort</span>
                <input type="password" name="password" minlength="10" required autofocus>
            </label>
            <label>
                <span>Passwort wiederholen</span>
                <input type="password" name="password_confirmation" minlength="10" required>
            </label>
        </div>

        <p class="meta-line">Nach dem Reset muss der Benutzer das Passwort beim naechsten Login aendern.</p>

        <button class="success-button" type="submit">Passwort speichern</button>
        <a class="secondary-link" href="/users/edit?id=<?= (int) $managedUser['id'] ?>">Abbrechen</a>
    </form>
</section>
