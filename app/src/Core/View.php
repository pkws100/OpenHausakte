<?php

declare(strict_types=1);

namespace OpenHausakte\Core;

final class View
{
    public static function render(string $template, array $data = []): void
    {
        extract($data, EXTR_SKIP);

        $templatePath = dirname(__DIR__, 2) . '/templates/' . $template . '.php';

        ob_start();
        require $templatePath;
        $content = ob_get_clean();

        require dirname(__DIR__, 2) . '/templates/layout.php';
    }
}
