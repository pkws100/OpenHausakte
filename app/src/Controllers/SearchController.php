<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Controller;
use OpenHausakte\Services\SearchService;

final class SearchController extends Controller
{
    public function __construct(private readonly SearchService $search = new SearchService())
    {
    }

    public function index(): void
    {
        $user = Auth::requireLogin();
        $results = $this->search->search((string) ($_GET['q'] ?? ''), $user);

        $this->render('search/results', [
            'title' => 'Suche',
            'query' => $results['query'],
            'searched' => $results['searched'],
            'objects' => $results['objects'],
            'rooms' => $results['rooms'],
            'assets' => $results['assets'],
        ]);
    }
}
