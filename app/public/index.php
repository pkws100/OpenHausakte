<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Csrf;
use OpenHausakte\Core\Session;
use OpenHausakte\Core\View;

Session::start();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($path === '/') {
    if (Auth::user() === null) {
        header('Location: /login');
        exit;
    }

    header('Location: /dashboard');
    exit;
}

if ($path === '/login' && $method === 'GET') {
    View::render('auth/login', ['title' => 'Anmelden']);
    exit;
}

if ($path === '/login' && $method === 'POST') {
    if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
        Session::flash('danger', 'Die Sitzung ist abgelaufen. Bitte erneut anmelden.');
        header('Location: /login');
        exit;
    }

    if (Auth::attempt((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''))) {
        header('Location: /dashboard');
        exit;
    }

    Session::flash('danger', 'E-Mail oder Passwort ist falsch.');
    header('Location: /login');
    exit;
}

if ($path === '/logout' && $method === 'POST') {
    if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
        http_response_code(403);
        View::render('errors/403', ['title' => 'Zugriff verweigert']);
        exit;
    }

    Auth::logout();
    header('Location: /login');
    exit;
}

if ($path === '/dashboard' && $method === 'GET') {
    $user = Auth::requireLogin();
    View::render('dashboard/index', ['title' => 'Dashboard', 'user' => $user]);
    exit;
}

http_response_code(404);
View::render('errors/404', ['title' => 'Nicht gefunden']);
