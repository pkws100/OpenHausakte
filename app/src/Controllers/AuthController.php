<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Controller;
use OpenHausakte\Core\Csrf;
use OpenHausakte\Core\Logger;
use OpenHausakte\Core\Session;
use OpenHausakte\Repositories\UserRepository;
use OpenHausakte\Services\MailService;
use Throwable;

final class AuthController extends Controller
{
    private const MAIL_TEST_COOLDOWN_SECONDS = 60;

    public const THEME_LABELS = [
        'light' => 'Hell',
        'dark' => 'Dunkel',
    ];

    public function __construct(
        private readonly UserRepository $users = new UserRepository(),
        private readonly MailService $mailer = new MailService()
    )
    {
    }

    public function showLogin(): void
    {
        $user = Auth::user();

        if ($user !== null) {
            $this->redirect((int) ($user['must_change_password'] ?? 0) === 1 ? '/account/password' : (Auth::consumeIntendedUrl() ?? '/dashboard'));
            return;
        }

        $this->render('auth/login', ['title' => 'Anmelden']);
    }

    public function login(): void
    {
        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            Session::flash('danger', 'Die Sitzung ist abgelaufen. Bitte erneut anmelden.');
            $this->redirect('/login');
            return;
        }

        if (Auth::attempt((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''))) {
            $user = Auth::user();

            if ((int) ($user['must_change_password'] ?? 0) === 1) {
                $this->redirect('/account/password');
                return;
            }

            $this->redirect(Auth::consumeIntendedUrl() ?? '/dashboard');
            return;
        }

        Session::flash('danger', 'E-Mail oder Passwort ist falsch.');
        $this->redirect('/login');
    }

    public function logout(): void
    {
        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        Auth::logout();
        $this->redirect('/login');
    }

    public function showPasswordForm(): void
    {
        $user = Auth::requireLogin();

        $this->render('auth/password', [
            'title' => 'Einstellungen',
            'user' => $user,
            'themeLabels' => self::THEME_LABELS,
            'notificationDaysMin' => 0,
            'notificationDaysMax' => 365,
            'mailEnabled' => $this->mailer->isEnabled(),
            'mailTestCooldownSeconds' => self::MAIL_TEST_COOLDOWN_SECONDS,
        ]);
    }

    public function updateTheme(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $themePreference = (string) ($_POST['theme_preference'] ?? '');

        if (!array_key_exists($themePreference, self::THEME_LABELS)) {
            Session::flash('danger', 'Das gewaehlte Theme ist ungueltig.');
            $this->redirect('/settings');
            return;
        }

        if (!$this->users->updateThemePreference((int) $user['id'], $themePreference)) {
            Session::flash('danger', 'Theme konnte nicht gespeichert werden.');
            $this->redirect('/settings');
            return;
        }

        Session::flash('success', 'Theme wurde gespeichert.');
        $this->redirect('/settings');
    }

    public function updateNotifications(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $enabled = isset($_POST['maintenance_email_enabled']);
        $daysBefore = filter_var(
            $_POST['maintenance_email_days_before'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0, 'max_range' => 365]]
        );

        if ($daysBefore === false) {
            Session::flash('danger', 'Die Vorlaufzeit muss zwischen 0 und 365 Tagen liegen.');
            $this->redirect('/settings');
            return;
        }

        if ($enabled && !filter_var((string) ($user['email'] ?? ''), FILTER_VALIDATE_EMAIL)) {
            Session::flash('danger', 'Fuer E-Mail-Erinnerungen muss im Benutzerkonto eine gueltige E-Mail-Adresse hinterlegt sein.');
            $this->redirect('/settings');
            return;
        }

        if (!$this->users->updateMaintenanceEmailSettings((int) $user['id'], $enabled, (int) $daysBefore)) {
            Session::flash('danger', 'Benachrichtigungseinstellungen konnten nicht gespeichert werden.');
            $this->redirect('/settings');
            return;
        }

        Session::flash('success', 'Benachrichtigungseinstellungen wurden gespeichert.');
        $this->redirect('/settings');
    }

    public function sendNotificationTestEmail(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        if (($user['role'] ?? '') !== 'admin') {
            $this->forbidden();
            return;
        }

        $email = (string) ($user['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('danger', 'Fuer eine Test-E-Mail muss im Benutzerkonto eine gueltige E-Mail-Adresse hinterlegt sein.');
            $this->redirect('/settings');
            return;
        }

        $lastAttemptAt = (int) ($_SESSION['mail_test_attempted_at'] ?? 0);
        $secondsSinceLastAttempt = time() - $lastAttemptAt;
        if ($lastAttemptAt > 0 && $secondsSinceLastAttempt < self::MAIL_TEST_COOLDOWN_SECONDS) {
            $remainingSeconds = self::MAIL_TEST_COOLDOWN_SECONDS - $secondsSinceLastAttempt;
            Logger::info('smtp test email throttled', [
                'user_id' => (int) $user['id'],
                'email' => $email,
                'remaining_seconds' => $remainingSeconds,
            ]);
            Session::flash('danger', 'Bitte vor dem naechsten SMTP-Test noch ' . $remainingSeconds . ' Sekunden warten.');
            $this->redirect('/settings');
            return;
        }

        if (!$this->mailer->isEnabled()) {
            Logger::info('smtp test email blocked because mail is disabled', [
                'user_id' => (int) $user['id'],
                'email' => $email,
            ]);
            Session::flash('danger', 'SMTP-Test nicht gesendet: MAIL_ENABLED ist aktuell auf false gesetzt.');
            $this->redirect('/settings');
            return;
        }

        $_SESSION['mail_test_attempted_at'] = time();
        Logger::info('smtp test email requested', [
            'user_id' => (int) $user['id'],
            'email' => $email,
        ]);

        try {
            $this->mailer->sendTestEmail($email, (string) ($user['display_name'] ?? ''));
        } catch (Throwable $throwable) {
            Logger::exception($throwable);
            Logger::error('smtp test email failed', [
                'user_id' => (int) $user['id'],
                'email' => $email,
            ]);
            Session::flash('danger', 'SMTP-Test fehlgeschlagen. Details stehen im App-Log.');
            $this->redirect('/settings');
            return;
        }

        Logger::info('smtp test email sent', [
            'user_id' => (int) $user['id'],
            'email' => $email,
        ]);
        Session::flash('success', 'SMTP-Test-E-Mail wurde an ' . $email . ' gesendet.');
        $this->redirect('/settings');
    }

    public function changePassword(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            Session::flash('danger', 'Die Sitzung ist abgelaufen. Bitte erneut versuchen.');
            $this->redirect('/account/password');
            return;
        }

        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $newPasswordConfirmation = (string) ($_POST['new_password_confirmation'] ?? '');

        if (mb_strlen($newPassword) < 10) {
            Session::flash('danger', 'Das neue Passwort muss mindestens 10 Zeichen lang sein.');
            $this->redirect('/account/password');
            return;
        }

        if ($newPassword !== $newPasswordConfirmation) {
            Session::flash('danger', 'Die neuen Passwoerter stimmen nicht ueberein.');
            $this->redirect('/account/password');
            return;
        }

        if ($currentPassword === $newPassword) {
            Session::flash('danger', 'Das neue Passwort muss sich vom bisherigen Passwort unterscheiden.');
            $this->redirect('/account/password');
            return;
        }

        if (!Auth::changePassword((int) $user['id'], $currentPassword, $newPassword)) {
            Session::flash('danger', 'Das aktuelle Passwort ist falsch.');
            $this->redirect('/account/password');
            return;
        }

        Session::flash('success', 'Passwort wurde geaendert.');
        $this->redirect(Auth::consumeIntendedUrl() ?? '/dashboard');
    }
}
