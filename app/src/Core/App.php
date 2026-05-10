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
        $this->sendSecurityHeaders();
        $isHeadRequest = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD';
        $outputBufferLevel = ob_get_level();

        if ($isHeadRequest) {
            ob_start();
        }

        try {
            $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
            $method = $isHeadRequest ? 'GET' : $method;
            $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

            $this->router->dispatch($method, $path);
        } catch (Throwable $throwable) {
            Logger::exception($throwable);

            if (!headers_sent()) {
                http_response_code(500);
            }

            View::render('errors/500', ['title' => 'Fehler']);
        }

        if ($isHeadRequest) {
            while (ob_get_level() > $outputBufferLevel) {
                ob_end_clean();
            }
        }
    }

    private function sendSecurityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: same-origin');
    }
}
