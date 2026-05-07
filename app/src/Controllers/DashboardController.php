<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Controller;
use OpenHausakte\Repositories\MaintenanceRepository;

final class DashboardController extends Controller
{
    public function __construct(
        private readonly MaintenanceRepository $maintenance = new MaintenanceRepository()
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
            'dueMaintenance' => $this->maintenance->dueForUser($user, $today),
            'upcomingMaintenance' => $this->maintenance->upcomingForUser($user, $today, $upcomingUntil),
        ]);
    }
}
