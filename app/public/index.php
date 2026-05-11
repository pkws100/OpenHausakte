<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use OpenHausakte\Controllers\AuthController;
use OpenHausakte\Controllers\AssetController;
use OpenHausakte\Controllers\DashboardController;
use OpenHausakte\Controllers\DocumentController;
use OpenHausakte\Controllers\EventController;
use OpenHausakte\Controllers\LegalController;
use OpenHausakte\Controllers\MaintenanceController;
use OpenHausakte\Controllers\ObjectController;
use OpenHausakte\Controllers\PushController;
use OpenHausakte\Controllers\QrController;
use OpenHausakte\Controllers\RoomController;
use OpenHausakte\Controllers\SearchController;
use OpenHausakte\Controllers\UserController;
use OpenHausakte\Core\App;
use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Router;

$router = new Router();
$authController = new AuthController();
$assetController = new AssetController();
$dashboardController = new DashboardController();
$documentController = new DocumentController();
$eventController = new EventController();
$legalController = new LegalController();
$maintenanceController = new MaintenanceController();
$objectController = new ObjectController();
$pushController = new PushController();
$qrController = new QrController();
$roomController = new RoomController();
$searchController = new SearchController();
$userController = new UserController();

$router->get('/', static function (): void {
    if (Auth::user() === null) {
        header('Location: /login');
        return;
    }

    header('Location: /dashboard');
});

$router->get('/login', [$authController, 'showLogin']);
$router->get('/impressum', [$legalController, 'imprint']);
$router->get('/datenschutz', [$legalController, 'privacy']);
$router->post('/login', [$authController, 'login']);
$router->post('/logout', [$authController, 'logout']);
$router->get('/account/password', [$authController, 'showPasswordForm']);
$router->post('/account/password', [$authController, 'changePassword']);
$router->get('/settings', [$authController, 'showPasswordForm']);
$router->post('/settings/theme', [$authController, 'updateTheme']);
$router->post('/settings/notifications', [$authController, 'updateNotifications']);
$router->post('/settings/notifications/test', [$authController, 'sendNotificationTestEmail']);
$router->post('/settings/notifications/telegram-test', [$authController, 'sendNotificationTestTelegram']);
$router->post('/settings/notifications/push-test', [$pushController, 'test']);
$router->get('/settings/push/public-key', [$pushController, 'publicKey']);
$router->post('/settings/push/subscribe', [$pushController, 'subscribe']);
$router->post('/settings/push/unsubscribe', [$pushController, 'unsubscribe']);
$router->get('/dashboard', [$dashboardController, 'index']);
$router->get('/search', [$searchController, 'index']);
$router->get('/users', [$userController, 'index']);
$router->get('/users/create', [$userController, 'createForm']);
$router->post('/users/create', [$userController, 'create']);
$router->get('/users/edit', [$userController, 'editForm']);
$router->post('/users/edit', [$userController, 'update']);
$router->post('/users/deactivate', [$userController, 'deactivate']);
$router->get('/users/reset-password', [$userController, 'resetPasswordForm']);
$router->post('/users/reset-password', [$userController, 'resetPassword']);
$router->get('/objects', [$objectController, 'index']);
$router->get('/objects/show', [$objectController, 'show']);
$router->get('/objects/print', [$objectController, 'printView']);
$router->get('/objects/export', [$objectController, 'exportZip']);
$router->get('/objects/export-bundle', [$objectController, 'exportBundle']);
$router->get('/objects/import', [$objectController, 'importForm']);
$router->post('/objects/import', [$objectController, 'importBundle']);
$router->get('/objects/thumbnail', [$objectController, 'thumbnail']);
$router->get('/objects/new', [$objectController, 'createForm']);
$router->post('/objects', [$objectController, 'create']);
$router->get('/objects/edit', [$objectController, 'editForm']);
$router->post('/objects/update', [$objectController, 'update']);
$router->post('/objects/delete', [$objectController, 'delete']);
$router->get('/rooms/overview', [$roomController, 'overview']);
$router->get('/rooms', [$roomController, 'index']);
$router->get('/rooms/print', [$roomController, 'printView']);
$router->get('/rooms/photo', [$roomController, 'photo']);
$router->get('/rooms/new', [$roomController, 'createForm']);
$router->post('/rooms', [$roomController, 'create']);
$router->get('/rooms/edit', [$roomController, 'editForm']);
$router->post('/rooms/update', [$roomController, 'update']);
$router->post('/rooms/delete', [$roomController, 'delete']);
$router->get('/assets/overview', [$assetController, 'overview']);
$router->get('/assets', [$assetController, 'index']);
$router->get('/assets/show', [$assetController, 'show']);
$router->get('/assets/print', [$assetController, 'printView']);
$router->get('/assets/photo', [$assetController, 'photo']);
$router->get('/assets/new', [$assetController, 'createForm']);
$router->post('/assets', [$assetController, 'create']);
$router->get('/assets/edit', [$assetController, 'editForm']);
$router->post('/assets/update', [$assetController, 'update']);
$router->post('/assets/delete', [$assetController, 'delete']);
$router->get('/maintenance', [$maintenanceController, 'index']);
$router->get('/asset-events/new', [$eventController, 'createForm']);
$router->post('/asset-events', [$eventController, 'create']);
$router->get('/asset-events/edit', [$eventController, 'editForm']);
$router->post('/asset-events/update', [$eventController, 'update']);
$router->post('/asset-events/delete', [$eventController, 'delete']);
$router->get('/documents/new', [$documentController, 'createForm']);
$router->post('/documents', [$documentController, 'create']);
$router->get('/documents/download', [$documentController, 'download']);
$router->post('/documents/delete', [$documentController, 'delete']);
$router->get('/maintenance-rules/new', [$maintenanceController, 'createForm']);
$router->post('/maintenance-rules', [$maintenanceController, 'create']);
$router->get('/maintenance-rules/edit', [$maintenanceController, 'editForm']);
$router->post('/maintenance-rules/update', [$maintenanceController, 'update']);
$router->get('/maintenance-rules/complete', [$maintenanceController, 'completeForm']);
$router->post('/maintenance-rules/complete', [$maintenanceController, 'complete']);
$router->post('/maintenance-rules/delete', [$maintenanceController, 'delete']);
$router->get('/qr/room', [$qrController, 'roomRedirect']);
$router->get('/qr/asset', [$qrController, 'assetRedirect']);
$router->get('/qr/room/print', [$qrController, 'roomPrint']);
$router->get('/qr/asset/print', [$qrController, 'assetPrint']);

(new App($router))->run();
