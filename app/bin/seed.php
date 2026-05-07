<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use OpenHausakte\Core\Database;
use OpenHausakte\Core\Env;

$pdo = Database::connection();

$adminEmail = mb_strtolower(trim(Env::get('ADMIN_EMAIL', 'admin@example.local') ?? 'admin@example.local'));
$adminPassword = Env::get('ADMIN_PASSWORD', 'change_admin_password') ?? 'change_admin_password';

if ($adminPassword === 'change_admin_password') {
    echo "warning: ADMIN_PASSWORD nutzt noch den Beispielwert aus .env\n";
}

$statement = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
$statement->execute(['email' => $adminEmail]);
$adminId = $statement->fetchColumn();

if ($adminId === false) {
    $insert = $pdo->prepare(
        'INSERT INTO users (email, password_hash, display_name, role, is_active, created_at, updated_at)
        VALUES (:email, :password_hash, :display_name, :role, 1, NOW(), NOW())'
    );
    $insert->execute([
        'email' => $adminEmail,
        'password_hash' => password_hash($adminPassword, PASSWORD_DEFAULT),
        'display_name' => 'Admin',
        'role' => 'admin',
    ]);
    echo "admin created: {$adminEmail}\n";
} else {
    echo "admin exists: {$adminEmail}\n";
}

$categories = [
    'Haushalt',
    'Heizung',
    'Klima/Lueftung',
    'Elektro',
    'Netzwerk/IT',
    'PV/Energie',
    'Sanitaer',
    'Sicherheit',
    'Werkzeug/Maschinen',
    'Kassen-/Buerotechnik',
    'Sonstiges',
];

$insertCategory = $pdo->prepare(
    'INSERT INTO asset_categories (name, sort_order, created_at, updated_at)
    VALUES (:name, :sort_order, NOW(), NOW())
    ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order), updated_at = NOW()'
);

foreach ($categories as $index => $category) {
    $insertCategory->execute([
        'name' => $category,
        'sort_order' => ($index + 1) * 10,
    ]);
}

echo "categories seeded\n";
