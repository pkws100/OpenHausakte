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

final class DashboardController extends Controller
{
    public function __construct(
        private readonly MaintenanceRepository $maintenance = new MaintenanceRepository(),
        private readonly ObjectRepository $objects = new ObjectRepository(),
        private readonly RoomRepository $rooms = new RoomRepository(),
        private readonly AssetRepository $assets = new AssetRepository()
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
            'canCreateObject' => Authorization::canCreateObject($user),
            'recentAssets' => $this->assets->recentlyUpdatedForUser($user),
            'dueMaintenance' => $this->maintenance->dueForUser($user, $today),
            'upcomingMaintenance' => $this->maintenance->upcomingForUser($user, $today, $upcomingUntil),
        ]);
    }
}
