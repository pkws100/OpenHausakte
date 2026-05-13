<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$managedUser = $managedUser ?? null;
$isScopedUserManagement = (bool) ($isScopedUserManagement ?? false);
?>
<section class="auth-panel form-panel" aria-labelledby="user-form-title">
    <p class="eyebrow"><?= $isScopedUserManagement ? 'Objekt-Team' : 'Administration' ?></p>
    <h1 id="user-form-title"><?= $e($title) ?></h1>
    <p class="lead"><?= $isScopedUserManagement ? 'Rolle und Objektzugriffe fuer deine verwalteten Objekte festlegen. Fremde Objektzugriffe bleiben unveraendert.' : 'Globale Rolle und Objektzuweisungen festlegen.' ?></p>

    <form method="post" action="<?= $e($action) ?>" class="form-stack">
        <?= Csrf::field() ?>
        <?php if ($managedUser !== null): ?>
            <input type="hidden" name="id" value="<?= (int) $managedUser['id'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <label>
                <span>Anzeigename</span>
                <input type="text" name="display_name" value="<?= $e($managedUser['display_name'] ?? '') ?>" maxlength="190" required autofocus>
            </label>
            <label>
                <span>E-Mail</span>
                <input type="email" name="email" value="<?= $e($managedUser['email'] ?? '') ?>" maxlength="190" required>
                <small>Diese Adresse wird auch fuer Wartungserinnerungen genutzt, wenn der Benutzer sie unter Einstellungen aktiviert.</small>
            </label>
        </div>

        <label>
            <span>Globale Rolle</span>
            <select name="role" required>
                <?php foreach ($globalRoleLabels as $value => $label): ?>
                    <option value="<?= $e($value) ?>" <?= ($managedUser['role'] ?? 'editor') === $value ? 'selected' : '' ?>>
                        <?= $e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <?php if ($managedUser === null): ?>
            <div class="form-grid">
                <label>
                    <span>Startpasswort</span>
                    <input type="password" name="password" minlength="10" required>
                </label>
                <label>
                    <span>Startpasswort wiederholen</span>
                    <input type="password" name="password_confirmation" minlength="10" required>
                </label>
            </div>
            <p class="meta-line">Der Benutzer muss dieses Passwort beim ersten Login aendern.</p>
        <?php endif; ?>

        <div class="content-block user-permission-panel">
            <h2>Objektzuweisungen</h2>
            <?php if ($isScopedUserManagement): ?>
                <p class="meta-line">Du siehst hier nur Objekte, auf denen du selbst Manager bist.</p>
            <?php endif; ?>
            <?php if ($objects === []): ?>
                <div class="empty-state">
                    <strong>Keine aktiven Objekte</strong>
                    <p>Objektzuweisungen koennen ergaenzt werden, sobald Objekte vorhanden sind.</p>
                </div>
            <?php else: ?>
                <div class="card-list compact-card-list">
                    <?php foreach ($objects as $object): ?>
                        <?php $selectedRole = $objectPermissions[(int) $object['id']] ?? ''; ?>
                        <article class="entity-card permission-card">
                            <div>
                                <h3><?= $e($object['name']) ?></h3>
                                <p><?= $e(trim(implode(' ', array_filter([$object['postal_code'] ?? null, $object['city'] ?? null])))) ?: 'Keine Adresse hinterlegt' ?></p>
                            </div>
                            <label>
                                <span>Zugriff</span>
                                <select name="object_permissions[<?= (int) $object['id'] ?>]">
                                    <option value="">Keine Zuordnung</option>
                                    <?php foreach ($objectRoleLabels as $value => $label): ?>
                                        <option value="<?= $e($value) ?>" <?= $selectedRole === $value ? 'selected' : '' ?>>
                                            <?= $e($label) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <button class="success-button" type="submit"><?= $e($submitLabel) ?></button>
        <a class="secondary-link" href="/users">Zur Benutzerliste</a>
    </form>
</section>
