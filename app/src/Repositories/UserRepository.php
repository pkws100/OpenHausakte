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

    public function findByEmail(string $email): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $statement->execute(['email' => mb_strtolower(trim($email))]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    public function allForManager(array $manager): array
    {
        if (($manager['role'] ?? '') !== 'manager') {
            return [];
        }

        $statement = Database::connection()->prepare(
            "SELECT u.*,
                (
                    SELECT COUNT(DISTINCT p2.object_id)
                    FROM user_object_permissions p2
                    INNER JOIN objects o2 ON o2.id = p2.object_id AND o2.is_active = 1
                    INNER JOIN user_object_permissions mp2
                        ON mp2.object_id = p2.object_id
                        AND mp2.user_id = :manager_id_for_count
                        AND mp2.permission_role = 'manager'
                    WHERE p2.user_id = u.id
                ) AS object_permission_count
            FROM users u
            WHERE u.role IN ('editor', 'readonly')
                AND EXISTS (
                    SELECT 1
                    FROM user_object_permissions p
                    INNER JOIN objects o ON o.id = p.object_id AND o.is_active = 1
                    INNER JOIN user_object_permissions mp
                        ON mp.object_id = p.object_id
                        AND mp.user_id = :manager_id
                        AND mp.permission_role = 'manager'
                    WHERE p.user_id = u.id
                )
            ORDER BY u.is_active DESC, u.role ASC, u.display_name ASC, u.email ASC"
        );
        $statement->execute([
            'manager_id_for_count' => (int) $manager['id'],
            'manager_id' => (int) $manager['id'],
        ]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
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

    public function updateScoped(int $id, array $data, array $permissions, array $scopeObjectIds): bool
    {
        $scopeObjectIds = array_values(array_unique(array_map('intval', $scopeObjectIds)));

        if ($scopeObjectIds === []) {
            return false;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $userStatement = $pdo->prepare('SELECT role FROM users WHERE id = :id FOR UPDATE');
            $userStatement->execute(['id' => $id]);
            $existingUser = $userStatement->fetch(PDO::FETCH_ASSOC);

            if (!$existingUser || !in_array((string) $existingUser['role'], ['editor', 'readonly'], true)) {
                $pdo->rollBack();
                return false;
            }

            $statement = $pdo->prepare(
                'UPDATE users
                SET email = :email,
                    display_name = :display_name,
                    role = :role,
                    updated_at = NOW()
                WHERE id = :id
                    AND role IN (\'editor\', \'readonly\')'
            );
            $statement->execute([
                'id' => $id,
                'email' => mb_strtolower(trim((string) $data['email'])),
                'display_name' => $data['display_name'],
                'role' => $data['role'],
            ]);

            $placeholders = implode(',', array_fill(0, count($scopeObjectIds), '?'));
            $delete = $pdo->prepare(
                'DELETE FROM user_object_permissions
                WHERE user_id = ?
                    AND object_id IN (' . $placeholders . ')'
            );
            $delete->execute([$id, ...$scopeObjectIds]);

            $insert = $pdo->prepare(
                'INSERT INTO user_object_permissions (user_id, object_id, permission_role, created_at, updated_at)
                SELECT :user_id, o.id, :permission_role, NOW(), NOW()
                FROM objects o
                WHERE o.id = :object_id AND o.is_active = 1'
            );

            foreach ($permissions as $objectId => $role) {
                $objectId = (int) $objectId;

                if (!in_array($objectId, $scopeObjectIds, true) || !in_array($role, ['editor', 'readonly'], true)) {
                    continue;
                }

                $insert->execute([
                    'user_id' => $id,
                    'object_id' => $objectId,
                    'permission_role' => $role,
                ]);
            }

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

    public function objectAccessUsers(int $objectId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT u.*, p.permission_role
            FROM user_object_permissions p
            INNER JOIN users u ON u.id = p.user_id
            INNER JOIN objects o ON o.id = p.object_id
            WHERE p.object_id = :object_id AND o.is_active = 1
            ORDER BY u.is_active DESC, u.role ASC, u.display_name ASC, u.email ASC'
        );
        $statement->execute(['object_id' => $objectId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function replaceObjectPermissionsForAdmin(int $objectId, array $permissions): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $delete = $pdo->prepare(
                "DELETE p
                FROM user_object_permissions p
                INNER JOIN users u ON u.id = p.user_id
                WHERE p.object_id = :object_id AND u.role <> 'admin'"
            );
            $delete->execute(['object_id' => $objectId]);

            $this->insertObjectPermissions($objectId, $permissions, ['manager', 'editor', 'readonly'], ['manager', 'editor', 'readonly']);
            $pdo->commit();
        } catch (Throwable $throwable) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $throwable;
        }
    }

    public function replaceObjectPermissionsForManager(int $objectId, array $permissions): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $delete = $pdo->prepare(
                "DELETE p
                FROM user_object_permissions p
                INNER JOIN users u ON u.id = p.user_id
                WHERE p.object_id = :object_id AND u.role IN ('editor', 'readonly')"
            );
            $delete->execute(['object_id' => $objectId]);

            $this->insertObjectPermissions($objectId, $permissions, ['editor', 'readonly'], ['editor', 'readonly']);
            $pdo->commit();
        } catch (Throwable $throwable) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $throwable;
        }
    }

    public function assignObjectPermission(int $objectId, int $userId, string $role, array $allowedGlobalRoles, array $allowedObjectRoles): bool
    {
        if (!in_array($role, $allowedObjectRoles, true)) {
            return false;
        }

        $statement = Database::connection()->prepare(
            'INSERT INTO user_object_permissions (user_id, object_id, permission_role, created_at, updated_at)
            SELECT u.id, o.id, :permission_role, NOW(), NOW()
            FROM users u
            INNER JOIN objects o ON o.id = :object_id AND o.is_active = 1
            WHERE u.id = :user_id
                AND u.is_active = 1
                AND u.role IN (' . $this->quotedPlaceholders($allowedGlobalRoles) . ')
            ON DUPLICATE KEY UPDATE permission_role = VALUES(permission_role), updated_at = NOW()'
        );
        $params = [
            'permission_role' => $role,
            'object_id' => $objectId,
            'user_id' => $userId,
        ];

        foreach ($allowedGlobalRoles as $index => $allowedRole) {
            $params['role_' . $index] = $allowedRole;
        }

        $statement->execute($params);

        $exists = Database::connection()->prepare(
            'SELECT COUNT(*)
            FROM user_object_permissions
            WHERE user_id = :user_id AND object_id = :object_id AND permission_role = :permission_role'
        );
        $exists->execute([
            'user_id' => $userId,
            'object_id' => $objectId,
            'permission_role' => $role,
        ]);

        return (int) $exists->fetchColumn() > 0;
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

    private function insertObjectPermissions(int $objectId, array $permissions, array $allowedGlobalRoles, array $allowedObjectRoles): void
    {
        $insert = Database::connection()->prepare(
            'INSERT INTO user_object_permissions (user_id, object_id, permission_role, created_at, updated_at)
            SELECT u.id, o.id, :permission_role, NOW(), NOW()
            FROM users u
            INNER JOIN objects o ON o.id = :object_id AND o.is_active = 1
            WHERE u.id = :user_id
                AND u.is_active = 1
                AND u.role IN (' . $this->quotedPlaceholders($allowedGlobalRoles) . ')'
        );

        foreach ($permissions as $userId => $role) {
            if (!in_array($role, $allowedObjectRoles, true)) {
                continue;
            }

            $params = [
                'user_id' => (int) $userId,
                'object_id' => $objectId,
                'permission_role' => $role,
            ];

            foreach ($allowedGlobalRoles as $index => $allowedRole) {
                $params['role_' . $index] = $allowedRole;
            }

            $insert->execute($params);
        }
    }

    private function quotedPlaceholders(array $values): string
    {
        return implode(', ', array_map(static fn (int $index): string => ':role_' . $index, array_keys(array_values($values))));
    }
}
