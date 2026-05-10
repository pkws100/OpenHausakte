<?php

declare(strict_types=1);

namespace OpenHausakte\Core;

abstract class Controller
{
    protected function render(string $template, array $data = []): void
    {
        View::render($template, $data);
    }

    protected function redirect(string $path): void
    {
        $statusCode = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? 303 : 302;
        header('Location: ' . $path, true, $statusCode);
    }

    protected function forbidden(): void
    {
        http_response_code(403);
        $this->render('errors/403', ['title' => 'Zugriff verweigert']);
    }

    protected function notFound(): void
    {
        http_response_code(404);
        $this->render('errors/404', ['title' => 'Nicht gefunden']);
    }
}
