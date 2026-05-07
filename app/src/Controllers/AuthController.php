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
        if (Auth::user() !== null) {
            $this->redirect('/dashboard');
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
            $this->redirect('/dashboard');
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
}
