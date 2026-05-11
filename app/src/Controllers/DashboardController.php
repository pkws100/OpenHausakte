<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Authorization;
use OpenHausakte\Core\Controller;
use OpenHausakte\Repositories\AssetRepository;
use OpenHausakte\Repositories\MaintenanceRepository;
use OpenHausakte\Repositories\ObjectRepository;
use OpenHausakte\Repositories\RoomRepository;
use OpenHausakte\Services\StorageUsageService;

final class DashboardController extends Controller
{
    public function __construct(
        private readonly MaintenanceRepository $maintenance = new MaintenanceRepository(),
        private readonly ObjectRepository $objects = new ObjectRepository(),
        private readonly RoomRepository $rooms = new RoomRepository(),
        private readonly AssetRepository $assets = new AssetRepository(),
        private readonly StorageUsageService $storageUsage = new StorageUsageService()
    ) {
    }

    public function index(): void
    {
        $user = Auth::requireLogin();
        $today = date('Y-m-d');
        $upcomingUntil = date('Y-m-d', strtotime('+30 days'));

        $this->render('dashboard/index', [
            'title' => 'Dashboard',
            'user' => $user,
            'counts' => [
                'objects' => $this->objects->countForUser($user),
                'rooms' => $this->rooms->countForUser($user),
                'assets' => $this->assets->countForUser($user),
                'due_maintenance' => $this->maintenance->countDueForUser($user, $today),
                'upcoming_maintenance' => $this->maintenance->countUpcomingForUser($user, $today, $upcomingUntil),
            ],
            'uploadStorage' => $this->storageUsageViewData($this->storageUsage->statsForUser($user)),
            'canCreateObject' => Authorization::canCreateObject($user),
            'recentAssets' => $this->assets->recentlyUpdatedForUser($user),
            'dueMaintenance' => $this->maintenance->dueForUser($user, $today),
            'upcomingMaintenance' => $this->maintenance->upcomingForUser($user, $today, $upcomingUntil),
        ]);
    }

    /**
     * @param array{file_count: int, total_bytes: int} $stats
     * @return array{file_count: int, file_label: string, size_label: string}
     */
    private function storageUsageViewData(array $stats): array
    {
        $fileCount = max(0, (int) $stats['file_count']);

        return [
            'file_count' => $fileCount,
            'file_label' => $fileCount === 1 ? '1 Datei' : $fileCount . ' Dateien',
            'size_label' => $this->formatBytes((int) $stats['total_bytes']),
        ];
    }

    private function formatBytes(int $bytes): string
    {
        $bytes = max(0, $bytes);
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $value = (float) $bytes;
        $unitIndex = 0;

        while ($value >= 1024.0 && $unitIndex < count($units) - 1) {
            $value /= 1024.0;
            $unitIndex++;
        }

        if ($unitIndex === 0) {
            return (string) $bytes . ' B';
        }

        $precision = $value >= 10 ? 1 : 2;

        return rtrim(rtrim(number_format($value, $precision, ',', '.'), '0'), ',') . ' ' . $units[$unitIndex];
    }
}
