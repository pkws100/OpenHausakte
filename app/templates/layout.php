<?php

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\AppVersion;
use OpenHausakte\Core\Csrf;
use OpenHausakte\Core\Env;
use OpenHausakte\Core\Session;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$appName = Env::get('APP_NAME', 'OpenHausakte');
$appVersion = AppVersion::version();
$appBuild = AppVersion::build();
$user = Auth::user();
$searchQuery = ($_SERVER['REQUEST_URI'] ?? '') !== '' && str_starts_with(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '', '/search')
    ? (string) ($_GET['q'] ?? '')
    : '';
?>
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#26735b">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="OpenHausakte">
    <title><?= $e(($title ?? $appName) . ' - ' . $appName) ?></title>
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/assets/icons/icon-192.png">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <header class="app-header">
        <a class="brand" href="/">OpenHausakte</a>
        <?php if ($user !== null): ?>
            <nav class="app-nav" aria-label="Hauptnavigation">
                <form class="header-search" method="get" action="/search">
                    <label class="sr-only" for="header-search-q">Suche</label>
                    <input id="header-search-q" type="search" name="q" value="<?= $e($searchQuery) ?>" placeholder="Suche">
                    <button class="secondary-button" type="submit">Suchen</button>
                </form>
                <a href="/dashboard">Dashboard</a>
                <a href="/objects">Objekte</a>
                <a href="/account/password">Konto</a>
                <?php if (($user['role'] ?? '') === 'admin'): ?>
                    <a href="/users">Benutzer</a>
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
    <footer class="app-footer" aria-label="Versionsinformation">
        <span><?= $e($appName) ?> v<?= $e($appVersion) ?></span>
        <?php if ($user !== null): ?>
            <span>Build <?= $e($appBuild) ?></span>
        <?php endif; ?>
    </footer>
    <script src="/assets/js/app.js" defer></script>
</body>
</html>
