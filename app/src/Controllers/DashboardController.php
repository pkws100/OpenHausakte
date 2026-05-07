<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Controller;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $user = Auth::requireLogin();

        $this->render('dashboard/index', ['title' => 'Dashboard', 'user' => $user]);
    }
}
