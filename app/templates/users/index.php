<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="page-section page-section-wide" aria-labelledby="users-title">
    <div class="page-heading">
        <div>
            <p class="eyebrow">Administration</p>
            <h1 id="users-title">Benutzer</h1>
            <p class="lead">Benutzerkonten, Rollen und Objektzugriffe fuer diese Installation.</p>
        </div>
        <a class="primary-button" href="/users/create">Benutzer anlegen</a>
    </div>

    <?php if ($users === []): ?>
        <div class="empty-state">
            <strong>Keine Benutzer gefunden</strong>
            <p>Lege mindestens einen aktiven Admin an.</p>
        </div>
    <?php else: ?>
        <div class="card-list">
            <?php foreach ($users as $managedUser): ?>
                <article class="entity-card">
                    <div>
                        <p class="eyebrow"><?= (int) $managedUser['is_active'] === 1 ? 'Aktiv' : 'Deaktiviert' ?></p>
                        <h2><?= $e($managedUser['display_name']) ?></h2>
                        <p><?= $e($managedUser['email']) ?></p>
                    </div>
                    <dl class="compact-meta">
                        <div>
                            <dt>Rolle</dt>
                            <dd><?= $e($roleLabels[$managedUser['role']] ?? $managedUser['role']) ?></dd>
                        </div>
                        <div>
                            <dt>Objekte</dt>
                            <dd><?= (int) $managedUser['object_permission_count'] ?></dd>
                        </div>
                        <div>
                            <dt>Letzter Login</dt>
                            <dd><?= $e($managedUser['last_login_at'] ?? 'Nie') ?></dd>
                        </div>
                    </dl>
                    <div class="inline-actions">
                        <a class="secondary-button" href="/users/edit?id=<?= (int) $managedUser['id'] ?>">Bearbeiten</a>
                        <a class="secondary-button" href="/users/reset-password?id=<?= (int) $managedUser['id'] ?>">Passwort setzen</a>
                        <?php if ((int) $managedUser['is_active'] === 1): ?>
                            <form method="post" action="/users/deactivate">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="id" value="<?= (int) $managedUser['id'] ?>">
                                <button class="danger-button" type="submit">Deaktivieren</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
