<?php

declare(strict_types=1);

namespace OpenHausakte\Core;

use Throwable;

final class App
{
    public function __construct(private readonly Router $router)
    {
    }

    public function run(): void
    {
        Session::start();

        try {
            $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
            $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

            $this->router->dispatch($method, $path);
        } catch (Throwable $throwable) {
            Logger::exception($throwable);

            if (!headers_sent()) {
                http_response_code(500);
            }

            View::render('errors/500', ['title' => 'Fehler']);
        }
    }
}
