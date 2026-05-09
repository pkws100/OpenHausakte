<?php

declare(strict_types=1);

namespace OpenHausakte\Services;

use OpenHausakte\Core\Database;
use PDO;

final class SearchService
{
    private const LIMIT = 20;

    public function search(string $query, array $user): array
    {
        $query = mb_substr(trim($query), 0, 120);

        if ($query === '') {
            return [
                'query' => '',
                'searched' => false,
                'objects' => [],
                'rooms' => [],
                'assets' => [],
            ];
        }

        $term = $this->likeTerm($query);

        return [
            'query' => $query,
            'searched' => true,
            'objects' => $this->objects($term, $user),
            'rooms' => $this->rooms($term, $user),
            'assets' => $this->assets($term, $user),
        ];
    }

    private function objects(string $term, array $user): array
    {
        $sql = 'SELECT o.id, o.name, o.address_line1, o.address_line2, o.postal_code, o.city, o.country, o.description
            FROM objects o
            ' . (($user['role'] ?? 'user') !== 'admin' ? 'INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id' : '') . '
            WHERE o.is_active = 1
                AND CONCAT_WS(" ", o.name, o.address_line1, o.address_line2, o.postal_code, o.city, o.country, o.description) LIKE :term ESCAPE "!"';
        $params = ['term' => $term];

        if (($user['role'] ?? 'user') !== 'admin') {
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' ORDER BY o.name ASC LIMIT ' . self::LIMIT;

        return $this->fetchAll($sql, $params);
    }

    private function rooms(string $term, array $user): array
    {
        $sql = 'SELECT r.id, r.name, r.description, r.object_id, o.name AS object_name
            FROM rooms r
            INNER JOIN objects o ON o.id = r.object_id
            ' . (($user['role'] ?? 'user') !== 'admin' ? 'INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id' : '') . '
            WHERE r.is_active = 1
                AND o.is_active = 1
                AND CONCAT_WS(" ", r.name, r.description) LIKE :term ESCAPE "!"';
        $params = ['term' => $term];

        if (($user['role'] ?? 'user') !== 'admin') {
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' ORDER BY o.name ASC, r.sort_order ASC, r.name ASC LIMIT ' . self::LIMIT;

        return $this->fetchAll($sql, $params);
    }

    private function assets(string $term, array $user): array
    {
        $sql = 'SELECT a.id, a.name, a.manufacturer, a.model, a.serial_number, a.inventory_number, a.status, a.notes,
                c.name AS category_name, r.id AS room_id, r.name AS room_name, o.id AS object_id, o.name AS object_name
            FROM assets a
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            LEFT JOIN asset_categories c ON c.id = a.category_id
            ' . (($user['role'] ?? 'user') !== 'admin' ? 'INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id' : '') . '
            WHERE a.is_active = 1
                AND r.is_active = 1
                AND o.is_active = 1
                AND CONCAT_WS(" ", a.name, c.name, a.manufacturer, a.model, a.serial_number, a.inventory_number, a.notes) LIKE :term ESCAPE "!"';
        $params = ['term' => $term];

        if (($user['role'] ?? 'user') !== 'admin') {
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' ORDER BY o.name ASC, r.name ASC, a.name ASC LIMIT ' . self::LIMIT;

        return $this->fetchAll($sql, $params);
    }

    private function likeTerm(string $query): string
    {
        return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query) . '%';
    }

    private function fetchAll(string $sql, array $params): array
    {
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
