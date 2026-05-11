<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Controller;
use OpenHausakte\Services\StorageUsageService;

final class StorageController extends Controller
{
    public function __construct(
        private readonly StorageUsageService $storageUsage = new StorageUsageService()
    ) {
    }

    public function overview(): void
    {
        $user = Auth::requireLogin();

        $this->render('storage/overview', [
            'title' => 'Upload-Speicher',
            'storageOverview' => $this->storageUsage->overviewForUser($user),
        ]);
    }
}
