<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Controller;
use OpenHausakte\Services\StatisticsService;

final class StatisticsController extends Controller
{
    public function __construct(
        private readonly StatisticsService $statistics = new StatisticsService()
    ) {
    }

    public function index(): void
    {
        $user = Auth::requireLogin();

        $this->render('statistics/index', [
            'title' => 'Statistik',
            'statistics' => $this->statistics->forUser($user),
        ]);
    }
}
