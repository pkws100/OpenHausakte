<section class="page-section" aria-labelledby="dashboard-title">
    <p class="eyebrow">MVP-Grundsystem</p>
    <h1 id="dashboard-title">Dashboard</h1>
    <p class="lead">Angemeldet als <?= htmlspecialchars($user['display_name'], ENT_QUOTES, 'UTF-8') ?>. Das Grundsystem, Migrationen und Login laufen; die fachlichen MVP-Module folgen in den naechsten Schritten.</p>

    <div class="status-grid">
        <article>
            <span>Docker</span>
            <strong>laeuft</strong>
        </article>
        <article>
            <span>Login</span>
            <strong>aktiv</strong>
        </article>
        <article>
            <span>CSRF</span>
            <strong>aktiv</strong>
        </article>
    </div>

    <div class="action-row">
        <a class="primary-button" href="/objects">Objekte verwalten</a>
        <a class="secondary-button" href="/objects/new">Objekt anlegen</a>
        <a class="secondary-button" href="/account/password">Passwort aendern</a>
    </div>
</section>
