<?php

declare(strict_types=1);

namespace OpenHausakte\Core;

use Throwable;

final class ConnectEvidence
{
    public static function write(string $check, string $status): void
    {
        $directory = Env::get('OHA_CONNECT_EVIDENCE_DIR');
        if ($directory === null || !in_array($check, ['db', 'reminders'], true)
            || !in_array($status, ['ok', 'error', 'not_applicable'], true)) {
            return;
        }
        $temporary = null;
        try {
            $path = realpath($directory);
            $permissions = $path === false ? false : @fileperms($path);
            $tree = dirname(__DIR__, 3);
            if ($permissions === false || ($permissions & 0022) !== 0 || !is_dir($path)
                || !str_starts_with($path, '/') || $path !== rtrim($directory, '/')
                || $path === $tree || str_starts_with($path, $tree . '/')) {
                return;
            }
            $file = $path . '/' . $check . '.json';
            if (is_link($file)) {
                return;
            }
            $candidate = $path . '/.connect-evidence-' . bin2hex(random_bytes(12));
            $marker = json_encode(['observed_at' => time(), 'status' => $status], JSON_THROW_ON_ERROR) . "\n";
            $mask = umask(0027);
            try {
                $stream = @fopen($candidate, 'xb');
            } finally {
                umask($mask);
            }
            if ($stream === false) {
                return;
            }
            $temporary = $candidate;
            $complete = @fwrite($stream, $marker) === strlen($marker) && @fflush($stream);
            fclose($stream);
            if ($complete && @rename($temporary, $file)) {
                $temporary = null;
            }
        } catch (Throwable) {
            // A missing or inaccessible marker must not change operational work.
        } finally {
            if ($temporary !== null) {
                @unlink($temporary);
            }
        }
    }
}
