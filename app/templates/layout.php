<?php

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\AppVersion;
use OpenHausakte\Core\Authorization;
use OpenHausakte\Core\Csrf;
use OpenHausakte\Core\Env;
use OpenHausakte\Core\Session;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$appName = Env::get('APP_NAME', 'OpenHausakte');
$appVersion = AppVersion::version();
$appBuild = AppVersion::build();
$user = Auth::user();
$mustChangePassword = $user !== null && (int) ($user['must_change_password'] ?? 0) === 1;
$themePreference = 'system';

if ($user !== null && in_array((string) ($user['theme_preference'] ?? ''), ['light', 'dark'], true)) {
    $themePreference = (string) $user['theme_preference'];
}

$themeColorLight = '#26735b';
$themeColorDark = '#10221c';
$cssPath = __DIR__ . '/../public/assets/css/app.css';
$jsPath = __DIR__ . '/../public/assets/js/app.js';
$cssVersion = is_file($cssPath) ? (string) filemtime($cssPath) : $appVersion;
$jsVersion = is_file($jsPath) ? (string) filemtime($jsPath) : $appVersion;
$pageScripts = is_array($pageScripts ?? null) ? $pageScripts : [];
$searchQuery = ($_SERVER['REQUEST_URI'] ?? '') !== '' && str_starts_with(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '', '/search')
    ? (string) ($_GET['q'] ?? '')
    : '';
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isActivePath = static function (array $prefixes) use ($currentPath): bool {
    foreach ($prefixes as $prefix) {
        if ($currentPath === $prefix || str_starts_with($currentPath, $prefix . '/')) {
            return true;
        }
    }

    return false;
};
$navLink = static function (string $href, string $label, array $prefixes) use ($e, $isActivePath): string {
    $isActive = $isActivePath($prefixes);
    $class = 'nav-link' . ($isActive ? ' is-active' : '');
    $current = $isActive ? ' aria-current="page"' : '';

    return '<a class="' . $e($class) . '" href="' . $e($href) . '"' . $current . '>' . $e($label) . '</a>';
};
$isSearchActive = $currentPath === '/search';
?>
<!doctype html>
<html lang="de" data-theme="<?= $e($themePreference) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php if ($themePreference === 'system'): ?>
        <meta name="theme-color" content="<?= $e($themeColorLight) ?>" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="<?= $e($themeColorDark) ?>" media="(prefers-color-scheme: dark)">
    <?php else: ?>
        <meta name="theme-color" content="<?= $e($themePreference === 'dark' ? $themeColorDark : $themeColorLight) ?>">
    <?php endif; ?>
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="OpenHausakte">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <?php if ($user !== null): ?>
        <meta name="csrf-token" content="<?= $e(Csrf::token()) ?>">
    <?php endif; ?>
    <title><?= $e(($title ?? $appName) . ' - ' . $appName) ?></title>
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/icons/icon-32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/assets/icons/icon-16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/icons/apple-touch-icon-180.png">
    <link rel="stylesheet" href="/assets/css/app.css?v=<?= $e($cssVersion) ?>">
</head>
<body>
    <header class="app-header">
        <a class="brand" href="/">OpenHausakte</a>
        <?php if ($user !== null): ?>
            <nav class="app-nav" aria-label="Hauptnavigation">
                <?php if (!$mustChangePassword): ?>
                    <form class="header-search" method="get" action="/search">
                        <label class="sr-only" for="header-search-q">Suche</label>
                        <input id="header-search-q" type="search" name="q" value="<?= $e($searchQuery) ?>" placeholder="Suche">
                        <button class="secondary-button nav-search-button<?= $isSearchActive ? ' is-active' : '' ?>" type="submit"<?= $isSearchActive ? ' aria-current="page"' : '' ?>>Suchen</button>
                    </form>
                    <?= $navLink('/dashboard', 'Dashboard', ['/dashboard', '/storage', '/statistics']) ?>
                    <?= $navLink('/objects', 'Objekte', ['/objects', '/rooms', '/assets', '/documents', '/asset-events', '/qr']) ?>
                    <?= $navLink('/maintenance', 'Wartung', ['/maintenance', '/maintenance-rules']) ?>
                    <?= $navLink('/settings', 'Einstellungen', ['/settings', '/account/password']) ?>
                    <?php if (Authorization::canManageUsers($user)): ?>
                        <?= $navLink('/users', 'Benutzer', ['/users']) ?>
                    <?php endif; ?>
                <?php endif; ?>
                <form method="post" action="/logout">
                    <?= Csrf::field() ?>
                    <button class="link-button" type="submit">Abmelden</button>
                </form>
            </nav>
        <?php endif; ?>
    </header>

    <main class="app-main">
        <?php foreach (Session::flashes() as $flash): ?>
            <div class="flash flash-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endforeach; ?>

        <?= $content ?>
    </main>
    <footer class="app-footer" aria-label="Footer">
        <span><?= $e($appName) ?> v<?= $e($appVersion) ?></span>
        <?php if ($user !== null): ?>
            <span>Build <?= $e($appBuild) ?></span>
        <?php endif; ?>
        <nav class="footer-legal-links" aria-label="Rechtliche Hinweise">
            <a href="/impressum">Impressum</a>
            <a href="/datenschutz">Datenschutz</a>
        </nav>
    </footer>
    <script src="/assets/js/app.js?v=<?= $e($jsVersion) ?>" defer></script>
    <?php foreach ($pageScripts as $pageScript): ?>
        <?php
        $pageScript = (string) $pageScript;
        $pageScriptPath = __DIR__ . '/../public' . $pageScript;
        $pageScriptVersion = is_file($pageScriptPath) ? (string) filemtime($pageScriptPath) : $appVersion;
        ?>
        <script src="<?= $e($pageScript) ?>?v=<?= $e($pageScriptVersion) ?>" defer></script>
    <?php endforeach; ?>
</body>
</html>
