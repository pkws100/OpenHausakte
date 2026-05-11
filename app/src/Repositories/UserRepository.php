<?php

declare(strict_types=1);

namespace OpenHausakte\Repositories;

use OpenHausakte\Core\Database;
use PDO;
use Throwable;

final class UserRepository
{
    public function all(): array
    {
        $statement = Database::connection()->query(
            'SELECT u.*,
                (SELECT COUNT(*) FROM user_object_permissions p WHERE p.user_id = u.id) AS object_permission_count
            FROM users u
            ORDER BY u.is_active DESC, u.role ASC, u.display_name ASC, u.email ASC'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    public function emailExists(string $email, ?int $exceptUserId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE email = :email';
        $params = ['email' => mb_strtolower(trim($email))];

        if ($exceptUserId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $exceptUserId;
        }

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn() > 0;
    }

    public function create(array $data, array $permissions): int
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $statement = $pdo->prepare(
                'INSERT INTO users (
                    email, password_hash, display_name, role, is_active, must_change_password, created_at, updated_at
                ) VALUES (
                    :email, :password_hash, :display_name, :role, 1, 1, NOW(), NOW()
                )'
            );
            $statement->execute([
                'email' => mb_strtolower(trim((string) $data['email'])),
                'password_hash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
                'display_name' => $data['display_name'],
                'role' => $data['role'],
            ]);
            $userId = (int) $pdo->lastInsertId();

            $this->replacePermissions($userId, $permissions);
            $pdo->commit();

            return $userId;
        } catch (Throwable $throwable) {
            $pdo->rollBack();
            throw $throwable;
        }
    }

    public function update(int $id, array $data, array $permissions): bool
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $activeAdmins = $pdo->query(
                "SELECT id FROM users WHERE role = 'admin' AND is_active = 1 ORDER BY id FOR UPDATE"
            )->fetchAll(PDO::FETCH_COLUMN);

            $userStatement = $pdo->prepare('SELECT role, is_active FROM users WHERE id = :id FOR UPDATE');
            $userStatement->execute(['id' => $id]);
            $existingUser = $userStatement->fetch(PDO::FETCH_ASSOC);

            if (!$existingUser) {
                $pdo->rollBack();
                return false;
            }

            if (
                (string) $existingUser['role'] === 'admin'
                && (int) $existingUser['is_active'] === 1
                && (string) $data['role'] !== 'admin'
                && count($activeAdmins) <= 1
            ) {
                $pdo->rollBack();
                return false;
            }

            $statement = $pdo->prepare(
                'UPDATE users
                SET email = :email,
                    display_name = :display_name,
                    role = :role,
                    updated_at = NOW()
                WHERE id = :id'
            );
            $statement->execute([
                'id' => $id,
                'email' => mb_strtolower(trim((string) $data['email'])),
                'display_name' => $data['display_name'],
                'role' => $data['role'],
            ]);

            $this->replacePermissions($id, $permissions);
            $pdo->commit();

            return true;
        } catch (Throwable $throwable) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $throwable;
        }
    }

    public function deactivate(int $id): bool
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $activeAdmins = $pdo->query(
                "SELECT id FROM users WHERE role = 'admin' AND is_active = 1 ORDER BY id FOR UPDATE"
            )->fetchAll(PDO::FETCH_COLUMN);

            $userStatement = $pdo->prepare('SELECT role, is_active FROM users WHERE id = :id FOR UPDATE');
            $userStatement->execute(['id' => $id]);
            $user = $userStatement->fetch(PDO::FETCH_ASSOC);

            if (!$user || (int) $user['is_active'] !== 1) {
                $pdo->rollBack();
                return false;
            }

            if ((string) $user['role'] === 'admin' && count($activeAdmins) <= 1) {
                $pdo->rollBack();
                return false;
            }

            $statement = $pdo->prepare(
                'UPDATE users SET is_active = 0, updated_at = NOW() WHERE id = :id AND is_active = 1'
            );
            $statement->execute(['id' => $id]);
            $pdo->commit();

            return true;
        } catch (Throwable $throwable) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $throwable;
        }
    }

    public function resetPassword(int $id, string $password): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE users
            SET password_hash = :password_hash,
                must_change_password = 1,
                updated_at = NOW()
            WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
    }

    public function updateThemePreference(int $id, string $themePreference): bool
    {
        if (!in_array($themePreference, ['light', 'dark'], true)) {
            return false;
        }

        $statement = Database::connection()->prepare(
            'UPDATE users
            SET theme_preference = :theme_preference,
                updated_at = NOW()
            WHERE id = :id AND is_active = 1'
        );
        return $statement->execute([
            'id' => $id,
            'theme_preference' => $themePreference,
        ]);
    }

    public function updateMaintenanceEmailSettings(int $id, bool $enabled, int $daysBefore): bool
    {
        return $this->updateMaintenanceNotificationSettings($id, $enabled, $daysBefore, false, 7, null, false, 7);
    }

    public function updateMaintenanceNotificationSettings(
        int $id,
        bool $emailEnabled,
        int $emailDaysBefore,
        bool $telegramEnabled,
        int $telegramDaysBefore,
        ?string $telegramChatId,
        bool $pushEnabled,
        int $pushDaysBefore
    ): bool {
        $emailDaysBefore = max(0, min(365, $emailDaysBefore));
        $telegramDaysBefore = max(0, min(365, $telegramDaysBefore));
        $pushDaysBefore = max(0, min(365, $pushDaysBefore));
        $telegramChatId = $telegramChatId === null || trim($telegramChatId) === '' ? null : trim($telegramChatId);

        $statement = Database::connection()->prepare(
            'UPDATE users
            SET maintenance_email_enabled = :maintenance_email_enabled,
                maintenance_email_days_before = :maintenance_email_days_before,
                maintenance_telegram_enabled = :maintenance_telegram_enabled,
                maintenance_telegram_days_before = :maintenance_telegram_days_before,
                telegram_chat_id = :telegram_chat_id,
                maintenance_push_enabled = :maintenance_push_enabled,
                maintenance_push_days_before = :maintenance_push_days_before,
                updated_at = NOW()
            WHERE id = :id AND is_active = 1'
        );

        return $statement->execute([
            'id' => $id,
            'maintenance_email_enabled' => $emailEnabled ? 1 : 0,
            'maintenance_email_days_before' => $emailDaysBefore,
            'maintenance_telegram_enabled' => $telegramEnabled ? 1 : 0,
            'maintenance_telegram_days_before' => $telegramDaysBefore,
            'telegram_chat_id' => $telegramChatId,
            'maintenance_push_enabled' => $pushEnabled ? 1 : 0,
            'maintenance_push_days_before' => $pushDaysBefore,
        ]);
    }

    public function activeAdminCount(): int
    {
        $statement = Database::connection()->query(
            "SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1"
        );

        return (int) $statement->fetchColumn();
    }

    public function objectPermissions(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT object_id, permission_role FROM user_object_permissions WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
        $permissions = [];

        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $permissions[(int) $row['object_id']] = (string) $row['permission_role'];
        }

        return $permissions;
    }

    private function replacePermissions(int $userId, array $permissions): void
    {
        $pdo = Database::connection();
        $delete = $pdo->prepare('DELETE FROM user_object_permissions WHERE user_id = :user_id');
        $delete->execute(['user_id' => $userId]);

        $insert = $pdo->prepare(
            'INSERT INTO user_object_permissions (user_id, object_id, permission_role, created_at, updated_at)
            SELECT :user_id, o.id, :permission_role, NOW(), NOW()
            FROM objects o
            WHERE o.id = :object_id AND o.is_active = 1'
        );

        foreach ($permissions as $objectId => $role) {
            $insert->execute([
                'user_id' => $userId,
                'object_id' => (int) $objectId,
                'permission_role' => $role,
            ]);
        }
    }
}
