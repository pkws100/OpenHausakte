<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Controller;
use OpenHausakte\Core\LegalContent;

final class LegalController extends Controller
{
    public function imprint(): void
    {
        $this->render('legal/imprint', [
            'title' => 'Impressum',
            'imprint' => LegalContent::imprint(),
        ]);
    }

    public function privacy(): void
    {
        $this->render('legal/privacy', [
            'title' => 'Datenschutz',
            'privacy' => LegalContent::privacy(),
        ]);
    }
}
