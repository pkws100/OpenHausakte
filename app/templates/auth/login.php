<?php

use OpenHausakte\Core\Csrf;
?>
<section class="auth-panel" aria-labelledby="login-title">
    <p class="eyebrow">OpenHausakte</p>
    <h1 id="login-title">Anmelden</h1>
    <form method="post" action="/login" class="form-stack">
        <?= Csrf::field() ?>
        <label>
            <span>E-Mail</span>
            <input type="email" name="email" autocomplete="email" required autofocus>
        </label>
        <label>
            <span>Passwort</span>
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button class="primary-button" type="submit">Anmelden</button>
    </form>
    <div class="auth-install-action" data-pwa-install hidden>
        <button class="secondary-button auth-install-button" type="button" data-pwa-install-button disabled aria-disabled="true">
            App installieren
        </button>
    </div>
    <nav class="auth-legal-links" aria-label="Rechtliche Hinweise">
        <a href="/impressum">Impressum</a>
        <a href="/datenschutz">Datenschutz</a>
    </nav>
</section>
