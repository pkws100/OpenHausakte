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
    $checks = ['app' => match ($status) {
        200 => 'ok',
        null => 'unknown',
        default => 'error',
    }];
    $directory = getenv('OHA_CONNECT_EVIDENCE_DIR');
    $now = time();
    $read = static function (string $check, int $maxAge) use ($directory, $now): string {
        if (!is_string($directory) || $directory === '') {
            return 'unknown';
        }
        $path = $directory . '/' . $check . '.json';
        clearstatcache(true, $path);
        if (is_link($directory) || is_link($path) || !is_file($path)) {
            return 'unknown';
        }
        $bytes = @file_get_contents($path, false, null, 0, 257);
        $marker = is_string($bytes) && strlen($bytes) <= 256 ? json_decode($bytes, true, 4) : null;
        if (!is_array($marker) || count($marker) !== 2
            || !is_int($marker['observed_at'] ?? null) || $marker['observed_at'] < 1 || $marker['observed_at'] > $now
            || !in_array($marker['status'] ?? null, ['ok', 'error', 'not_applicable'], true)) {
            return 'unknown';
        }
        return $now - $marker['observed_at'] > $maxAge ? 'warning' : $marker['status'];
    };

    $database = $read('db', 90);
    $checks['db'] = $database === 'not_applicable' ? 'unknown' : $database;
    $reminders = getenv('OHA_CONNECT_REMINDERS');
    $interval = getenv('OHA_CONNECT_REMINDER_INTERVAL_SECONDS');
    $interval = $interval === false || $interval === '' ? '86400' : $interval;
    $checks['reminders'] = 'unknown';
    if ($reminders === 'disabled') {
        $checks['reminders'] = 'not_applicable';
    } elseif ($reminders === 'enabled' && ctype_digit($interval) && (int) $interval >= 60 && (int) $interval <= 604800) {
        $evidence = $read('reminders', max((int) $interval + 300, (int) $interval * 2));
        $checks['reminders'] = $evidence === 'not_applicable' ? 'unknown' : $evidence;
    }
    return ['checks' => $checks, 'capabilities' => array_keys($checks)];
};
