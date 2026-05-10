<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Controller;
use OpenHausakte\Core\Csrf;
use OpenHausakte\Core\Session;

final class AuthController extends Controller
{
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
        Auth::requireLogin();

        $this->render('auth/password', ['title' => 'Passwort aendern']);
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
