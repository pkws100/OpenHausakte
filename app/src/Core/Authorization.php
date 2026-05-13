<?php

declare(strict_types=1);

namespace OpenHausakte\Core;

final class Authorization
{
    public const GLOBAL_ROLES = ['admin', 'manager', 'editor', 'readonly'];
    public const OBJECT_ROLES = ['manager', 'editor', 'readonly'];

    private const ROLE_RANKS = [
        'readonly' => 1,
        'editor' => 2,
        'manager' => 3,
        'admin' => 4,
    ];

    public static function isAdmin(array $user): bool
    {
        return ($user['role'] ?? '') === 'admin';
    }

    public static function isValidGlobalRole(string $role): bool
    {
        return in_array($role, self::GLOBAL_ROLES, true);
    }

    public static function isValidObjectRole(string $role): bool
    {
        return in_array($role, self::OBJECT_ROLES, true);
    }

    public static function canCreateObject(array $user): bool
    {
        return self::isAdmin($user) || ($user['role'] ?? '') === 'manager';
    }

    public static function canArchiveObject(array $user): bool
    {
        return self::isAdmin($user);
    }

    public static function canManageUsers(array $user): bool
    {
        return self::isAdmin($user) || ($user['role'] ?? '') === 'manager';
    }

    public static function canManageObjectAccess(array $objectOrRelatedRow, array $user): bool
    {
        if (self::isAdmin($user)) {
            return true;
        }

        return self::effectiveObjectRole($objectOrRelatedRow, $user) === 'manager';
    }

    public static function canGrantGlobalRole(array $actor, string $role): bool
    {
        if (!self::isValidGlobalRole($role)) {
            return false;
        }

        if (self::isAdmin($actor)) {
            return true;
        }

        return ($actor['role'] ?? '') === 'manager' && in_array($role, ['editor', 'readonly'], true);
    }

    public static function canGrantObjectRole(array $actor, string $role): bool
    {
        if (!self::isValidObjectRole($role)) {
            return false;
        }

        if (self::isAdmin($actor)) {
            return true;
        }

        return ($actor['role'] ?? '') === 'manager' && in_array($role, ['editor', 'readonly'], true);
    }

    public static function canWriteObject(array $objectOrRelatedRow, array $user): bool
    {
        if (self::isAdmin($user)) {
            return true;
        }

        $effectiveRole = self::effectiveObjectRole($objectOrRelatedRow, $user);

        return $effectiveRole !== null && self::rank($effectiveRole) >= self::rank('editor');
    }

    public static function effectiveObjectRole(array $objectOrRelatedRow, array $user): ?string
    {
        if (self::isAdmin($user)) {
            return 'admin';
        }

        $globalRole = (string) ($user['role'] ?? 'readonly');
        $objectRole = (string) ($objectOrRelatedRow['permission_role'] ?? '');

        if (!self::isValidObjectRole($objectRole)) {
            return null;
        }

        return self::rank($globalRole) <= self::rank($objectRole) ? $globalRole : $objectRole;
    }

    private static function rank(string $role): int
    {
        return self::ROLE_RANKS[$role] ?? 0;
    }
}
