<?php

declare(strict_types=1);

return static function (?callable $requestStatus = null): array {
    $requestStatus ??= static function (): ?int {
        if (!function_exists('curl_init')) {
            return null;
        }

        // HEAD exercises PHP-FPM without downloading the login form.
        $curl = curl_init('http://web/login');
        if ($curl === false) {
            return null;
        }

        if (!curl_setopt_array($curl, [
            CURLOPT_NOBODY => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => 700,
            CURLOPT_TIMEOUT_MS => 2000,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => '',
        ]) || curl_exec($curl) === false) {
            return 0;
        }

        return curl_getinfo($curl, CURLINFO_HTTP_CODE);
    };

    $status = $requestStatus();

    return [
        'checks' => ['app' => match ($status) {
            200 => 'ok',
            null => 'unknown',
            default => 'error',
        }],
        'capabilities' => ['app'],
    ];
};
