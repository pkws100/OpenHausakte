<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use OpenHausakte\Controllers\AuthController;
use OpenHausakte\Controllers\DashboardController;
use OpenHausakte\Core\App;
use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Router;

$router = new Router();
$authController = new AuthController();
$dashboardController = new DashboardController();

$router->get('/', static function (): void {
    if (Auth::user() === null) {
        header('Location: /login');
        return;
    }

    header('Location: /dashboard');
});

$router->get('/login', [$authController, 'showLogin']);
$router->post('/login', [$authController, 'login']);
$router->post('/logout', [$authController, 'logout']);
$router->get('/account/password', [$authController, 'showPasswordForm']);
$router->post('/account/password', [$authController, 'changePassword']);
$router->get('/dashboard', [$dashboardController, 'index']);

(new App($router))->run();
