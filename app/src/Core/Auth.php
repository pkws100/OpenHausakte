<?php

declare(strict_types=1);

namespace OpenHausakte\Core;

use PDO;

final class Auth
{
    public static function user(): ?array
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }

        $statement = Database::connection()->prepare(
            'SELECT id, email, display_name, role, must_change_password, theme_preference,
                maintenance_email_enabled, maintenance_email_days_before,
                maintenance_telegram_enabled, maintenance_telegram_days_before,
                telegram_chat_id,
                maintenance_push_enabled, maintenance_push_days_before
            FROM users
            WHERE id = :id AND is_active = 1
            LIMIT 1'
        );
        $statement->execute(['id' => $_SESSION['user_id']]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    public static function attempt(string $email, string $password): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT id, email, password_hash, is_active, must_change_password FROM users WHERE email = :email LIMIT 1'
        );
        $statement->execute(['email' => mb_strtolower(trim($email))]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$user || (int) $user['is_active'] !== 1 || !password_verify($password, $user['password_hash'])) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];

        $update = Database::connection()->prepare('UPDATE users SET last_login_at = NOW(), updated_at = NOW() WHERE id = :id');
        $update->execute(['id' => $user['id']]);

        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }

        session_destroy();
    }

    public static function changePassword(int $userId, string $currentPassword, string $newPassword): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT password_hash FROM users WHERE id = :id AND is_active = 1 LIMIT 1'
        );
        $statement->execute(['id' => $userId]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
            return false;
        }

        $update = Database::connection()->prepare(
            'UPDATE users
            SET password_hash = :password_hash,
                must_change_password = 0,
                updated_at = NOW()
            WHERE id = :id'
        );

        return $update->execute([
            'id' => $userId,
            'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
        ]);
    }

    public static function requireLogin(): array
    {
        $user = self::user();

        if ($user === null) {
            self::rememberIntendedUrl();
            header('Location: /login', true, self::redirectStatusCode());
            exit;
        }

        if ((int) ($user['must_change_password'] ?? 0) === 1 && !self::isPasswordChangePath()) {
            header('Location: /account/password', true, self::redirectStatusCode());
            exit;
        }

        return $user;
    }

    public static function consumeIntendedUrl(): ?string
    {
        $url = $_SESSION['intended_url'] ?? null;
        unset($_SESSION['intended_url']);

        if (!is_string($url) || !self::isSafeRelativeUrl($url)) {
            return null;
        }

        return $url;
    }

    private static function rememberIntendedUrl(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        if (!in_array($method, ['GET', 'HEAD'], true)) {
            return;
        }

        $url = $_SERVER['REQUEST_URI'] ?? '/';

        if (!self::isSafeRelativeUrl($url) || str_starts_with($url, '/login')) {
            return;
        }

        $_SESSION['intended_url'] = $url;
    }

    private static function isPasswordChangePath(): bool
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

        return $path === '/account/password';
    }

    private static function redirectStatusCode(): int
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? 303 : 302;
    }

    private static function isSafeRelativeUrl(string $url): bool
    {
        if ($url === '' || !str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return false;
        }

        return !preg_match('/[\x00-\x1F\x7F]/', $url);
    }
}
