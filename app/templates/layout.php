<?php

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Csrf;
use OpenHausakte\Core\Env;
use OpenHausakte\Core\Session;

$appName = Env::get('APP_NAME', 'OpenHausakte');
$user = Auth::user();
?>
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars(($title ?? $appName) . ' - ' . $appName, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <header class="app-header">
        <a class="brand" href="/">OpenHausakte</a>
        <?php if ($user !== null): ?>
            <nav class="app-nav" aria-label="Hauptnavigation">
                <a href="/dashboard">Dashboard</a>
                <a href="/objects">Objekte</a>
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
    <script src="/assets/js/app.js" defer></script>
</body>
</html>
