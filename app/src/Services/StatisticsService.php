<?php

declare(strict_types=1);

namespace OpenHausakte\Services;

use DateTimeImmutable;
use OpenHausakte\Core\Database;
use PDO;

final class StatisticsService
{
    private const WARRANTY_SOON_DAYS = 90;
    private const TOP_LIMIT = 10;

    public function forUser(array $user): array
    {
        $assets = $this->visibleAssetRows($user);
        $today = new DateTimeImmutable('today');
        $warrantySoonUntil = $today->modify('+' . self::WARRANTY_SOON_DAYS . ' days');

        $longestRunning = [];
        $warrantyRows = [];
        $mostMaintained = [];
        $mostRepairs = [];
        $replaced = [];
        $statusCounts = [];
        $warrantyGroups = [
            'Aktiv' => 0,
            'Laeuft bald ab' => 0,
            'Abgelaufen' => 0,
            'Ohne Datum' => 0,
        ];
        $manufacturers = [];
        $summary = [
            'asset_count' => count($assets),
            'known_runtime_count' => 0,
            'maintenance_event_count' => 0,
            'lifecycle_event_count' => 0,
            'repair_cost_total' => 0.0,
            'warranty_soon_count' => 0,
            'warranty_expired_count' => 0,
        ];

        foreach ($assets as $asset) {
            $asset['display_manufacturer'] = $this->manufacturerLabel($asset['manufacturer'] ?? null);
            $asset['runtime_started_at'] = $this->runtimeStartDate($asset);
            $asset['runtime_source_label'] = $this->runtimeSourceLabel($asset);
            $asset['runtime_months'] = $asset['runtime_started_at'] === null
                ? null
                : $this->monthsBetween($asset['runtime_started_at'], $today);
            $asset['runtime_label'] = $asset['runtime_months'] === null
                ? 'Kein Datum'
                : $this->monthsLabel($asset['runtime_months']);
            $asset['maintenance_count'] = (int) ($asset['maintenance_count'] ?? 0);
            $asset['lifecycle_event_count'] = (int) ($asset['lifecycle_event_count'] ?? 0);
            $asset['repair_cost_total'] = (float) ($asset['repair_cost_total'] ?? 0);
            $asset['warranty_group'] = $this->warrantyGroup($asset['warranty_until'] ?? null, $today, $warrantySoonUntil);
            $asset['warranty_distance_label'] = $this->warrantyDistanceLabel($asset['warranty_until'] ?? null, $today);

            $statusLabel = $this->statusLabel((string) ($asset['status'] ?? ''));
            $statusCounts[$statusLabel] = ($statusCounts[$statusLabel] ?? 0) + 1;
            $warrantyGroups[$asset['warranty_group']] = ($warrantyGroups[$asset['warranty_group']] ?? 0) + 1;

            if ($asset['runtime_months'] !== null) {
                $summary['known_runtime_count']++;
                $longestRunning[] = $asset;
            }

            if (in_array($asset['warranty_group'], ['Laeuft bald ab', 'Abgelaufen'], true)) {
                $warrantyRows[] = $asset;
            }

            if ($asset['maintenance_count'] > 0) {
                $mostMaintained[] = $asset;
            }

            if ($asset['lifecycle_event_count'] > 0) {
                $mostRepairs[] = $asset;
            }

            if (($asset['status'] ?? '') === 'replaced' || (int) ($asset['replaced_event_count'] ?? 0) > 0) {
                $replaced[] = $asset;
            }

            $manufacturerKey = $asset['display_manufacturer'];
            $manufacturers[$manufacturerKey] ??= [
                'name' => $manufacturerKey,
                'asset_count' => 0,
                'runtime_total_months' => 0,
                'runtime_known_count' => 0,
                'maintenance_count' => 0,
                'lifecycle_event_count' => 0,
                'repair_cost_total' => 0.0,
            ];
            $manufacturers[$manufacturerKey]['asset_count']++;
            $manufacturers[$manufacturerKey]['maintenance_count'] += $asset['maintenance_count'];
            $manufacturers[$manufacturerKey]['lifecycle_event_count'] += $asset['lifecycle_event_count'];
            $manufacturers[$manufacturerKey]['repair_cost_total'] += $asset['repair_cost_total'];

            if ($asset['runtime_months'] !== null) {
                $manufacturers[$manufacturerKey]['runtime_total_months'] += $asset['runtime_months'];
                $manufacturers[$manufacturerKey]['runtime_known_count']++;
            }

            $summary['maintenance_event_count'] += $asset['maintenance_count'];
            $summary['lifecycle_event_count'] += $asset['lifecycle_event_count'];
            $summary['repair_cost_total'] += $asset['repair_cost_total'];
            $summary['warranty_soon_count'] += $asset['warranty_group'] === 'Laeuft bald ab' ? 1 : 0;
            $summary['warranty_expired_count'] += $asset['warranty_group'] === 'Abgelaufen' ? 1 : 0;
        }

        usort($longestRunning, static fn (array $a, array $b): int => ($b['runtime_months'] <=> $a['runtime_months']) ?: strcasecmp((string) $a['name'], (string) $b['name']));
        usort($warrantyRows, static fn (array $a, array $b): int => strcmp((string) ($a['warranty_until'] ?? ''), (string) ($b['warranty_until'] ?? '')) ?: strcasecmp((string) $a['name'], (string) $b['name']));
        usort($mostMaintained, static fn (array $a, array $b): int => ($b['maintenance_count'] <=> $a['maintenance_count']) ?: strcasecmp((string) $a['name'], (string) $b['name']));
        usort($mostRepairs, static fn (array $a, array $b): int => ($b['lifecycle_event_count'] <=> $a['lifecycle_event_count']) ?: strcasecmp((string) $a['name'], (string) $b['name']));
        usort($replaced, static fn (array $a, array $b): int => strcasecmp((string) $a['name'], (string) $b['name']));

        $manufacturerRows = array_values(array_map(function (array $row): array {
            $row['average_runtime_months'] = $row['runtime_known_count'] > 0
                ? (int) round($row['runtime_total_months'] / $row['runtime_known_count'])
                : null;
            $row['average_runtime_label'] = $row['average_runtime_months'] === null
                ? 'Keine Datengrundlage'
                : $this->monthsLabel($row['average_runtime_months']);

            return $row;
        }, $manufacturers));
        usort($manufacturerRows, static fn (array $a, array $b): int => ($b['asset_count'] <=> $a['asset_count']) ?: strcasecmp((string) $a['name'], (string) $b['name']));

        return [
            'summary' => $summary,
            'warranty_soon_days' => self::WARRANTY_SOON_DAYS,
            'longest_running' => array_slice($longestRunning, 0, self::TOP_LIMIT),
            'warranty_rows' => array_slice($warrantyRows, 0, self::TOP_LIMIT),
            'most_maintained' => array_slice($mostMaintained, 0, self::TOP_LIMIT),
            'most_repairs' => array_slice($mostRepairs, 0, self::TOP_LIMIT),
            'replaced' => array_slice($replaced, 0, self::TOP_LIMIT),
            'manufacturers' => array_slice($manufacturerRows, 0, self::TOP_LIMIT),
            'charts' => [
                'runtime' => $this->barChart(
                    'Laufzeit in Monaten',
                    array_slice($longestRunning, 0, 7),
                    'name',
                    'runtime_months'
                ),
                'maintenance' => $this->barChart(
                    'Wartungen',
                    array_slice($mostMaintained, 0, 7),
                    'name',
                    'maintenance_count'
                ),
                'repairs_by_manufacturer' => $this->barChart(
                    'Defekte/Reparaturen',
                    array_slice($this->manufacturersByLifecycleEvents($manufacturerRows), 0, 7),
                    'name',
                    'lifecycle_event_count'
                ),
                'status' => $this->doughnutChart('Geraete nach Status', $statusCounts),
                'warranty' => $this->doughnutChart('Garantiegruppen', $warrantyGroups),
            ],
        ];
    }

    private function visibleAssetRows(array $user): array
    {
        $selectPermission = ($user['role'] ?? 'readonly') === 'admin' ? 'NULL AS permission_role' : 'uop.permission_role AS permission_role';
        $maintenancePermissionJoin = '';
        $eventPermissionJoin = '';
        $params = [];

        if (($user['role'] ?? 'user') !== 'admin') {
            $maintenancePermissionJoin = ' INNER JOIN user_object_permissions uop_me ON uop_me.object_id = oo.id AND uop_me.user_id = :permission_user_id_me';
            $eventPermissionJoin = ' INNER JOIN user_object_permissions uop_ae ON uop_ae.object_id = oo.id AND uop_ae.user_id = :permission_user_id_ae';
            $params['permission_user_id'] = (int) $user['id'];
            $params['permission_user_id_me'] = (int) $user['id'];
            $params['permission_user_id_ae'] = (int) $user['id'];
        }

        $sql = 'SELECT a.id, a.name, a.manufacturer, a.model, a.serial_number, a.inventory_number,
                a.purchase_date, a.install_date, a.warranty_until, a.status, a.created_at, a.updated_at,
                r.id AS room_id, r.name AS room_name, r.object_id,
                o.name AS object_name, o.owner_user_id,
                c.name AS category_name, ' . $selectPermission . ',
                COALESCE(me.maintenance_count, 0) AS maintenance_count,
                me.last_maintenance_at,
                COALESCE(ae.defect_count, 0) AS defect_count,
                COALESCE(ae.repair_count, 0) AS repair_count,
                COALESCE(ae.replaced_event_count, 0) AS replaced_event_count,
                COALESCE(ae.lifecycle_event_count, 0) AS lifecycle_event_count,
                COALESCE(ae.repair_cost_total, 0) AS repair_cost_total
            FROM assets a
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            LEFT JOIN asset_categories c ON c.id = a.category_id
            LEFT JOIN (
                SELECT e.asset_id, COUNT(*) AS maintenance_count, MAX(e.done_at) AS last_maintenance_at
                FROM maintenance_events e
                INNER JOIN assets aa ON aa.id = e.asset_id
                INNER JOIN rooms rr ON rr.id = aa.room_id
                INNER JOIN objects oo ON oo.id = rr.object_id' . $maintenancePermissionJoin . '
                WHERE aa.is_active = 1 AND rr.is_active = 1 AND oo.is_active = 1
                GROUP BY e.asset_id
            ) me ON me.asset_id = a.id
            LEFT JOIN (
                SELECT e.asset_id,
                    SUM(CASE WHEN event_type = "defect" THEN 1 ELSE 0 END) AS defect_count,
                    SUM(CASE WHEN event_type IN ("repair", "repaired") THEN 1 ELSE 0 END) AS repair_count,
                    SUM(CASE WHEN event_type = "replaced" THEN 1 ELSE 0 END) AS replaced_event_count,
                    SUM(CASE WHEN event_type IN ("defect", "repair", "repaired", "replaced") THEN 1 ELSE 0 END) AS lifecycle_event_count,
                    SUM(CASE WHEN event_type IN ("defect", "repair", "repaired", "replaced") AND cost_amount IS NOT NULL THEN cost_amount ELSE 0 END) AS repair_cost_total
                FROM asset_events e
                INNER JOIN assets aa ON aa.id = e.asset_id
                INNER JOIN rooms rr ON rr.id = aa.room_id
                INNER JOIN objects oo ON oo.id = rr.object_id' . $eventPermissionJoin . '
                WHERE e.is_active = 1 AND aa.is_active = 1 AND rr.is_active = 1 AND oo.is_active = 1
                GROUP BY e.asset_id
            ) ae ON ae.asset_id = a.id';

        if (($user['role'] ?? 'user') !== 'admin') {
            $sql .= ' INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id';
        }

        $sql .= ' WHERE a.is_active = 1 AND r.is_active = 1 AND o.is_active = 1
            ORDER BY o.name ASC, r.sort_order ASC, r.name ASC, a.name ASC';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function runtimeStartDate(array $asset): ?DateTimeImmutable
    {
        foreach (['install_date', 'purchase_date', 'created_at'] as $field) {
            $value = trim((string) ($asset[$field] ?? ''));

            if ($value === '') {
                continue;
            }

            $date = DateTimeImmutable::createFromFormat('!Y-m-d', substr($value, 0, 10));

            if ($date instanceof DateTimeImmutable) {
                return $date;
            }
        }

        return null;
    }

    private function runtimeSourceLabel(array $asset): string
    {
        if (!empty($asset['install_date'])) {
            return 'Installationsdatum';
        }

        if (!empty($asset['purchase_date'])) {
            return 'Kaufdatum';
        }

        return 'Anlagedatum';
    }

    private function monthsBetween(DateTimeImmutable $start, DateTimeImmutable $end): int
    {
        if ($start > $end) {
            return 0;
        }

        $interval = $start->diff($end);

        return ($interval->y * 12) + $interval->m;
    }

    private function monthsLabel(int $months): string
    {
        $years = intdiv($months, 12);
        $remainingMonths = $months % 12;

        if ($years === 0) {
            return $remainingMonths === 1 ? '1 Monat' : $remainingMonths . ' Monate';
        }

        $yearLabel = $years === 1 ? '1 Jahr' : $years . ' Jahre';

        if ($remainingMonths === 0) {
            return $yearLabel;
        }

        return $yearLabel . ', ' . ($remainingMonths === 1 ? '1 Monat' : $remainingMonths . ' Monate');
    }

    private function warrantyGroup(?string $date, DateTimeImmutable $today, DateTimeImmutable $soonUntil): string
    {
        $value = trim((string) $date);

        if ($value === '') {
            return 'Ohne Datum';
        }

        $warrantyUntil = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if (!$warrantyUntil instanceof DateTimeImmutable) {
            return 'Ohne Datum';
        }

        if ($warrantyUntil < $today) {
            return 'Abgelaufen';
        }

        if ($warrantyUntil <= $soonUntil) {
            return 'Laeuft bald ab';
        }

        return 'Aktiv';
    }

    private function warrantyDistanceLabel(?string $date, DateTimeImmutable $today): string
    {
        $value = trim((string) $date);

        if ($value === '') {
            return 'Kein Garantieende gepflegt';
        }

        $warrantyUntil = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if (!$warrantyUntil instanceof DateTimeImmutable) {
            return 'Kein Garantieende gepflegt';
        }

        $days = (int) $today->diff($warrantyUntil)->format('%r%a');

        if ($days === 0) {
            return 'endet heute';
        }

        if ($days === 1) {
            return 'in 1 Tag';
        }

        if ($days > 1) {
            return 'in ' . $days . ' Tagen';
        }

        return abs($days) === 1 ? 'seit 1 Tag abgelaufen' : 'seit ' . abs($days) . ' Tagen abgelaufen';
    }

    private function manufacturerLabel(?string $manufacturer): string
    {
        $value = trim((string) $manufacturer);

        return $value === '' ? 'Ohne Hersteller' : $value;
    }

    private function statusLabel(string $status): string
    {
        return [
            'active' => 'Aktiv',
            'defective' => 'Defekt',
            'repaired' => 'Repariert',
            'replaced' => 'Ersetzt',
            'disposed' => 'Entsorgt',
            'archived' => 'Archiviert',
        ][$status] ?? ($status === '' ? 'Unbekannt' : $status);
    }

    private function barChart(string $label, array $rows, string $labelField, string $valueField): array
    {
        return [
            'label' => $label,
            'labels' => array_map(static fn (array $row): string => (string) ($row[$labelField] ?? ''), $rows),
            'values' => array_map(static fn (array $row): int => (int) ($row[$valueField] ?? 0), $rows),
        ];
    }

    private function doughnutChart(string $label, array $values): array
    {
        return [
            'label' => $label,
            'labels' => array_keys($values),
            'values' => array_values(array_map(static fn ($value): int => (int) $value, $values)),
        ];
    }

    private function manufacturersByLifecycleEvents(array $manufacturerRows): array
    {
        usort($manufacturerRows, static fn (array $a, array $b): int => ($b['lifecycle_event_count'] <=> $a['lifecycle_event_count']) ?: strcasecmp((string) $a['name'], (string) $b['name']));

        return array_values(array_filter($manufacturerRows, static fn (array $row): bool => (int) $row['lifecycle_event_count'] > 0));
    }
}
