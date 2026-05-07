<?php

use OpenHausakte\Core\Csrf;
?>
<section class="auth-panel" aria-labelledby="password-title">
    <p class="eyebrow">Konto</p>
    <h1 id="password-title">Passwort aendern</h1>
    <form method="post" action="/account/password" class="form-stack">
        <?= Csrf::field() ?>
        <label>
            <span>Aktuelles Passwort</span>
            <input type="password" name="current_password" autocomplete="current-password" required>
        </label>
        <label>
            <span>Neues Passwort</span>
            <input type="password" name="new_password" autocomplete="new-password" minlength="10" required>
        </label>
        <label>
            <span>Neues Passwort wiederholen</span>
            <input type="password" name="new_password_confirmation" autocomplete="new-password" minlength="10" required>
        </label>
        <button class="primary-button" type="submit">Passwort speichern</button>
        <a class="secondary-link" href="/dashboard">Zurueck zum Dashboard</a>
    </form>
</section>
