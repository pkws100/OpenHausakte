<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$roleLabels = $roleLabels ?? [];
$globalRoleLabels = $globalRoleLabels ?? [];
$isAdminAccessManager = (bool) ($isAdminAccessManager ?? false);
?>
<section class="page-section page-section-wide" aria-labelledby="object-permissions-title">
    <div class="page-heading">
        <div>
            <p class="eyebrow">Objektzugriff</p>
            <h1 id="object-permissions-title">Zugriff verwalten</h1>
            <p class="lead"><?= $e($object['name'] ?? '') ?></p>
        </div>
        <div class="action-row compact-actions">
            <a class="secondary-button" href="/objects/show?id=<?= (int) $object['id'] ?>">Zum Objekt</a>
            <a class="secondary-button" href="/users">Benutzer</a>
        </div>
    </div>

    <div class="content-block">
        <h2>Aktuelle Zuordnungen</h2>
        <p class="meta-line">
            <?= $isAdminAccessManager
                ? 'Admins koennen Manager, Editoren und Nur-Lesen-Zugriffe fuer dieses Objekt pflegen.'
                : 'Manager koennen fuer dieses Objekt Editor- und Nur-Lesen-Zugriffe pflegen. Manager- und Admin-Zugriffe bleiben geschuetzt.' ?>
        </p>

        <form method="post" action="/objects/permissions" class="form-stack">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= (int) $object['id'] ?>">
            <input type="hidden" name="action_type" value="save_permissions">

            <?php if ($accessUsers === []): ?>
                <div class="empty-state">
                    <strong>Noch keine direkten Zuordnungen</strong>
                    <p>Admins haben weiterhin implizit Zugriff. Weitere Benutzer koennen unten hinzugefuegt werden.</p>
                </div>
            <?php else: ?>
                <div class="card-list compact-card-list">
                    <?php foreach ($accessUsers as $accessUser): ?>
                        <?php
                        $globalRole = (string) ($accessUser['role'] ?? '');
                        $canEditRow = $isAdminAccessManager
                            ? $globalRole !== 'admin'
                            : in_array($globalRole, ['editor', 'readonly'], true);
                        ?>
                        <article class="entity-card permission-card" id="user-<?= (int) $accessUser['id'] ?>">
                            <div>
                                <p class="eyebrow"><?= (int) ($accessUser['is_active'] ?? 0) === 1 ? 'Aktiv' : 'Deaktiviert' ?></p>
                                <h3><?= $e($accessUser['display_name'] ?? '') ?></h3>
                                <p><?= $e($accessUser['email'] ?? '') ?></p>
                                <p class="meta-line">Globale Rolle: <?= $e($globalRoleLabels[$globalRole] ?? $globalRole) ?></p>
                            </div>
                            <?php if ($canEditRow): ?>
                                <label>
                                    <span>Zugriff</span>
                                    <select name="access_permissions[<?= (int) $accessUser['id'] ?>]">
                                        <option value="">Keine Zuordnung</option>
                                        <?php foreach ($roleLabels as $value => $label): ?>
                                            <option value="<?= $e($value) ?>" <?= (string) ($accessUser['permission_role'] ?? '') === $value ? 'selected' : '' ?>>
                                                <?= $e($label) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                            <?php else: ?>
                                <p class="meta-line">Geschuetzter Zugriff: <?= $e($roleLabels[$accessUser['permission_role']] ?? $accessUser['permission_role'] ?? '') ?></p>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <button class="success-button" type="submit">Zugriffe speichern</button>
        </form>
    </div>

    <div class="content-block">
        <h2>Bestehenden Benutzer hinzufuegen</h2>
        <form method="post" action="/objects/permissions" class="form-stack">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= (int) $object['id'] ?>">
            <input type="hidden" name="action_type" value="add_existing">
            <div class="form-grid">
                <label>
                    <span>E-Mail</span>
                    <input type="email" name="existing_email" maxlength="190" required>
                </label>
                <label>
                    <span>Objektrolle</span>
                    <select name="existing_permission_role" required>
                        <?php foreach ($roleLabels as $value => $label): ?>
                            <option value="<?= $e($value) ?>"><?= $e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <button class="primary-button" type="submit">Benutzer zuweisen</button>
        </form>
    </div>

    <div class="content-block">
        <h2>Neuen Benutzer fuer dieses Objekt anlegen</h2>
        <form method="post" action="/objects/permissions" class="form-stack">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= (int) $object['id'] ?>">
            <input type="hidden" name="action_type" value="create_user">
            <div class="form-grid">
                <label>
                    <span>Anzeigename</span>
                    <input type="text" name="new_display_name" maxlength="190" required>
                </label>
                <label>
                    <span>E-Mail</span>
                    <input type="email" name="new_email" maxlength="190" required>
                </label>
            </div>
            <div class="form-grid">
                <label>
                    <span>Globale Rolle</span>
                    <select name="new_role" required>
                        <?php foreach ($globalRoleLabels as $value => $label): ?>
                            <option value="<?= $e($value) ?>"><?= $e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    <span>Objektrolle</span>
                    <select name="new_permission_role" required>
                        <?php foreach ($roleLabels as $value => $label): ?>
                            <option value="<?= $e($value) ?>"><?= $e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <div class="form-grid">
                <label>
                    <span>Startpasswort</span>
                    <input type="password" name="new_password" minlength="10" required>
                </label>
                <label>
                    <span>Startpasswort wiederholen</span>
                    <input type="password" name="new_password_confirmation" minlength="10" required>
                </label>
            </div>
            <p class="meta-line">Der Benutzer muss dieses Passwort beim ersten Login aendern.</p>
            <button class="success-button" type="submit">Benutzer anlegen und zuweisen</button>
        </form>
    </div>
</section>
