<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="auth-panel form-panel" aria-labelledby="object-import-title">
    <p class="eyebrow">Admin</p>
    <h1 id="object-import-title">Objekt importieren</h1>
    <p class="lead">Importiert ein OpenHausakte-Objekt-Bundle als neues Objekt.</p>

    <div class="flash flash-warning">
        <strong>Wichtig:</strong>
        Beim Import werden neue QR-Codes erzeugt. Benutzerrechte werden nicht aus dem Bundle uebernommen und muessen danach geprueft oder neu zugewiesen werden.
    </div>

    <form method="post" action="/objects/import" enctype="multipart/form-data" class="form-stack">
        <?= Csrf::field() ?>

        <label>
            <span>OpenHausakte-Bundle</span>
            <input type="file" name="bundle" accept=".zip,application/zip" required>
        </label>
        <p class="meta-line">Erlaubt sind nur importfaehige OpenHausakte-Bundles mit gueltiger manifest.json.</p>

        <button class="success-button" type="submit">Bundle importieren</button>
        <a class="secondary-link" href="/objects">Abbrechen</a>
    </form>
</section>
