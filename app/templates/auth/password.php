<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$themeLabels = $themeLabels ?? ['light' => 'Hell', 'dark' => 'Dunkel'];
$currentTheme = in_array((string) ($user['theme_preference'] ?? 'light'), ['light', 'dark'], true)
    ? (string) $user['theme_preference']
    : 'light';
$mustChangePassword = (int) ($user['must_change_password'] ?? 0) === 1;
$maintenanceEmailEnabled = (int) ($user['maintenance_email_enabled'] ?? 0) === 1;
$maintenanceEmailDaysBefore = (int) ($user['maintenance_email_days_before'] ?? 7);
$maintenanceTelegramEnabled = (int) ($user['maintenance_telegram_enabled'] ?? 0) === 1;
$maintenanceTelegramDaysBefore = (int) ($user['maintenance_telegram_days_before'] ?? 7);
$telegramChatId = (string) ($user['telegram_chat_id'] ?? '');
$maintenancePushEnabled = (int) ($user['maintenance_push_enabled'] ?? 0) === 1;
$maintenancePushDaysBefore = (int) ($user['maintenance_push_days_before'] ?? 7);
$notificationDaysMin = (int) ($notificationDaysMin ?? 0);
$notificationDaysMax = (int) ($notificationDaysMax ?? 365);
$mailEnabled = (bool) ($mailEnabled ?? false);
$mailTestCooldownSeconds = (int) ($mailTestCooldownSeconds ?? 60);
$telegramEnabled = (bool) ($telegramEnabled ?? false);
$telegramTestCooldownSeconds = (int) ($telegramTestCooldownSeconds ?? 60);
$webPushEnabled = (bool) ($webPushEnabled ?? false);
$webPushActiveSubscriptionCount = (int) ($webPushActiveSubscriptionCount ?? 0);
$isAdmin = (string) ($user['role'] ?? '') === 'admin';
?>
<section class="auth-panel form-panel settings-panel" aria-labelledby="settings-title">
    <p class="eyebrow">Konto</p>
    <h1 id="settings-title">Einstellungen</h1>
    <p class="lead">Theme, Wartungserinnerungen und Passwort fuer dein Benutzerkonto.</p>

    <?php if (!$mustChangePassword): ?>
        <div class="settings-block">
            <div class="section-heading compact-section-heading">
                <h2>Darstellung</h2>
            </div>
            <form method="post" action="/settings/theme" class="form-stack compact-form-stack">
                <?= Csrf::field() ?>
                <fieldset class="choice-group">
                    <legend>Theme</legend>
                    <?php foreach ($themeLabels as $value => $label): ?>
                        <label class="choice-card">
                            <input type="radio" name="theme_preference" value="<?= $e($value) ?>" <?= $currentTheme === $value ? 'checked' : '' ?>>
                            <span>
                                <strong><?= $e($label) ?></strong>
                                <small><?= $value === 'dark' ? 'Dunkle Oberflaeche fuer schwaches Licht und mobile Nutzung.' : 'Helle Oberflaeche mit klassischem Tageskontrast.' ?></small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
                <button class="success-button" type="submit">Theme speichern</button>
            </form>
        </div>

        <div class="settings-block">
            <div class="section-heading compact-section-heading">
                <h2>Wartungserinnerungen</h2>
            </div>
            <form method="post" action="/settings/notifications" class="form-stack compact-form-stack">
                <?= Csrf::field() ?>
                <div class="notification-channel-group">
                    <div>
                        <h3>E-Mail</h3>
                        <?php if (!$mailEnabled): ?>
                            <p class="meta-line">E-Mail-Versand ist global deaktiviert. Deine Einstellungen werden gespeichert, Erinnerungen werden aber erst nach `MAIL_ENABLED=true` auf dem Server versendet.</p>
                        <?php endif; ?>
                    </div>
                    <label class="choice-card">
                        <input type="checkbox" name="maintenance_email_enabled" value="1" <?= $maintenanceEmailEnabled ? 'checked' : '' ?>>
                        <span>
                            <strong>E-Mail-Erinnerungen aktivieren</strong>
                            <small><?= $mailEnabled ? 'OpenHausakte sendet' : 'OpenHausakte bereitet' ?> eine gebuendelte Erinnerung fuer faellige oder bald faellige Wartungen an <?= $e((string) ($user['email'] ?? 'deine E-Mail-Adresse')) ?> <?= $mailEnabled ? 'vor.' : 'vor, sobald der globale E-Mail-Versand aktiviert ist.' ?></small>
                        </span>
                    </label>
                    <label>
                        <span>E-Mail-Vorlaufzeit in Tagen</span>
                        <input
                            type="number"
                            name="maintenance_email_days_before"
                            min="<?= $notificationDaysMin ?>"
                            max="<?= $notificationDaysMax ?>"
                            step="1"
                            value="<?= max($notificationDaysMin, min($notificationDaysMax, $maintenanceEmailDaysBefore)) ?>"
                            required
                        >
                        <small>0 bedeutet: nur bereits faellige Wartungen. Standard fuer den Pilotbetrieb ist 7 Tage.</small>
                    </label>
                </div>
                <div class="notification-channel-group">
                    <div>
                        <h3>Telegram</h3>
                        <?php if (!$telegramEnabled): ?>
                            <p class="meta-line">Telegram ist global deaktiviert. Deine Einstellungen werden gespeichert, Nachrichten werden aber erst nach `TELEGRAM_ENABLED=true` und Bot-Konfiguration auf dem Server versendet.</p>
                        <?php endif; ?>
                    </div>
                    <label class="choice-card">
                        <input type="checkbox" name="maintenance_telegram_enabled" value="1" <?= $maintenanceTelegramEnabled ? 'checked' : '' ?>>
                        <span>
                            <strong>Telegram-Erinnerungen aktivieren</strong>
                            <small><?= $telegramEnabled ? 'OpenHausakte sendet' : 'OpenHausakte bereitet' ?> gebuendelte Wartungserinnerungen an die gespeicherte Telegram Chat-ID <?= $telegramEnabled ? 'vor.' : 'vor, sobald Telegram auf dem Server aktiviert ist.' ?></small>
                        </span>
                    </label>
                    <label>
                        <span>Telegram Chat-ID</span>
                        <input
                            type="text"
                            name="telegram_chat_id"
                            inputmode="numeric"
                            pattern="-?[0-9]{5,20}"
                            value="<?= $e($telegramChatId) ?>"
                            placeholder="z. B. 123456789 oder -1001234567890"
                        >
                        <small>Der Bot-Token bleibt in `.env`; hier wird nur deine numerische Chat-ID gespeichert.</small>
                    </label>
                    <label>
                        <span>Telegram-Vorlaufzeit in Tagen</span>
                        <input
                            type="number"
                            name="maintenance_telegram_days_before"
                            min="<?= $notificationDaysMin ?>"
                            max="<?= $notificationDaysMax ?>"
                            step="1"
                            value="<?= max($notificationDaysMin, min($notificationDaysMax, $maintenanceTelegramDaysBefore)) ?>"
                            required
                        >
                        <small>Telegram kann unabhaengig von der E-Mail-Vorlaufzeit gesteuert werden.</small>
                    </label>
                </div>
                <div class="notification-channel-group" data-push-settings>
                    <div>
                        <h3>Browser-Push</h3>
                        <?php if (!$webPushEnabled): ?>
                            <p class="meta-line">Browser-Push ist global deaktiviert oder noch ohne VAPID Public Key konfiguriert. Deine Einstellungen werden gespeichert, Benachrichtigungen werden aber erst nach Serverkonfiguration versendet.</p>
                        <?php else: ?>
                            <p class="meta-line">Aktive Push-Geraete fuer dein Konto: <?= $webPushActiveSubscriptionCount ?>. Produktiv ist HTTPS erforderlich.</p>
                        <?php endif; ?>
                        <p class="meta-line"><strong>Hinweis fuer iPhone/iPad:</strong> Browser-Push funktioniert dort nicht im normalen Safari-Tab. Fuege OpenHausakte ueber das Teilen-Menue zum Home-Bildschirm hinzu, starte die App ueber das neue Icon und tippe dann hier auf „Push auf diesem Geraet aktivieren“.</p>
                    </div>
                    <label class="choice-card">
                        <input type="checkbox" name="maintenance_push_enabled" value="1" <?= $maintenancePushEnabled ? 'checked' : '' ?>>
                        <span>
                            <strong>Browser-Push-Erinnerungen aktivieren</strong>
                            <small>OpenHausakte sendet Wartungserinnerungen an die Browser oder installierten Web-Apps, die du hier aktivierst.</small>
                        </span>
                    </label>
                    <label>
                        <span>Push-Vorlaufzeit in Tagen</span>
                        <input
                            type="number"
                            name="maintenance_push_days_before"
                            min="<?= $notificationDaysMin ?>"
                            max="<?= $notificationDaysMax ?>"
                            step="1"
                            value="<?= max($notificationDaysMin, min($notificationDaysMax, $maintenancePushDaysBefore)) ?>"
                            required
                        >
                        <small>Push kann unabhaengig von E-Mail und Telegram gesteuert werden.</small>
                    </label>
                    <div class="push-device-panel" data-push-panel data-server-enabled="<?= $webPushEnabled ? '1' : '0' ?>">
                        <p class="meta-line" data-push-status>Browser-Push-Status wird geprueft.</p>
                        <div class="button-row">
                            <button class="secondary-button" type="button" data-push-enable <?= !$webPushEnabled ? 'disabled aria-disabled="true"' : '' ?>>Push auf diesem Geraet aktivieren</button>
                            <button class="secondary-button" type="button" data-push-disable disabled aria-disabled="true">Push auf diesem Geraet deaktivieren</button>
                        </div>
                    </div>
                </div>
                <div class="empty-state">
                    <strong>Geraete ohne Wartungsregel</strong>
                    <p>Diese Geraete erzeugen keine automatische Erinnerung, weil noch kein Termin existiert. Pruefe sie in der Wartungsuebersicht und lege bei Bedarf eine Regel an.</p>
                    <a class="secondary-button" href="/maintenance?filter=missing_rules">Geraete ohne Wartung pruefen</a>
                </div>
                <button class="success-button" type="submit">Erinnerungen speichern</button>
            </form>
            <?php if ($isAdmin): ?>
                <form method="post" action="/settings/notifications/test" class="form-stack compact-form-stack">
                    <?= Csrf::field() ?>
                    <p class="meta-line">Admin-Test: Sendet eine Test-E-Mail an <?= $e((string) ($user['email'] ?? 'deine E-Mail-Adresse')) ?>, um SMTP-Konfiguration und Zustellung zu pruefen. Es werden keine Wartungs-Logs geschrieben. Zwischen zwei Tests liegt eine kurze Sperre von <?= $mailTestCooldownSeconds ?> Sekunden.</p>
                    <?php if (!$mailEnabled): ?>
                        <p class="meta-line">MAIL_ENABLED ist aktuell auf false gesetzt. SMTP-Werte eintragen, MAIL_ENABLED=true setzen und danach den Test erneut ausfuehren.</p>
                    <?php endif; ?>
                    <button class="secondary-button" type="submit" <?= !$mailEnabled ? 'disabled aria-disabled="true"' : '' ?>>Test-E-Mail senden</button>
                </form>
            <?php endif; ?>
            <form method="post" action="/settings/notifications/telegram-test" class="form-stack compact-form-stack">
                <?= Csrf::field() ?>
                <p class="meta-line">Telegram-Test: Sendet eine Testnachricht an die gespeicherte Chat-ID. Es werden keine Wartungs-Logs geschrieben. Zwischen zwei Tests liegt eine kurze Sperre von <?= $telegramTestCooldownSeconds ?> Sekunden.</p>
                <?php if (!$telegramEnabled): ?>
                    <p class="meta-line">TELEGRAM_ENABLED ist aktuell auf false gesetzt. Bot-Token eintragen, TELEGRAM_ENABLED=true setzen und danach den Test erneut ausfuehren.</p>
                <?php endif; ?>
                <button class="secondary-button" type="submit" <?= !$telegramEnabled || trim($telegramChatId) === '' ? 'disabled aria-disabled="true"' : '' ?>>Telegram-Test senden</button>
            </form>
            <form method="post" action="/settings/notifications/push-test" class="form-stack compact-form-stack">
                <?= Csrf::field() ?>
                <p class="meta-line">Push-Test: Sendet eine Testbenachrichtigung an aktive Browser-Push-Geraete deines Benutzerkontos. Es werden keine Wartungs-Logs geschrieben. Zwischen zwei Tests liegt eine kurze Sperre von 60 Sekunden.</p>
                <?php if (!$webPushEnabled): ?>
                    <p class="meta-line">WEB_PUSH_ENABLED ist aktuell aus oder VAPID ist nicht vollstaendig konfiguriert. Keys erzeugen, `.env` setzen und danach den Test erneut ausfuehren.</p>
                <?php endif; ?>
                <button class="secondary-button" type="submit" <?= !$webPushEnabled || $webPushActiveSubscriptionCount <= 0 ? 'disabled aria-disabled="true"' : '' ?>>Push-Test senden</button>
            </form>
        </div>
    <?php endif; ?>

    <div class="settings-block">
        <div class="section-heading compact-section-heading">
            <h2>Passwort</h2>
        </div>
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
            <button class="success-button" type="submit">Passwort speichern</button>
            <?php if (!$mustChangePassword): ?>
                <a class="secondary-link" href="/dashboard">Zurueck zum Dashboard</a>
            <?php endif; ?>
        </form>
    </div>
</section>
