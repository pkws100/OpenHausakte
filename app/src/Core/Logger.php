<?php

declare(strict_types=1);

namespace OpenHausakte\Core;

use Throwable;

final class Logger
{
    public static function info(string $message, array $context = []): void
    {
        self::write('info', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::write('error', $message, $context);
    }

    public static function exception(Throwable $throwable): void
    {
        self::error($throwable->getMessage(), [
            'exception' => $throwable::class,
            'file' => $throwable->getFile(),
            'line' => $throwable->getLine(),
        ]);
    }

    private static function write(string $level, string $message, array $context): void
    {
        $directory = dirname(__DIR__, 2) . '/storage/logs';

        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $entry = [
            'time' => date('c'),
            'level' => $level,
            'message' => $message,
            'context' => self::normalizeContext($context),
        ];

        file_put_contents(
            $directory . '/app.log',
            json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }

    private static function normalizeContext(array $context): array
    {
        $normalized = [];

        foreach ($context as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $normalized[(string) $key] = $value;
                continue;
            }

            $normalized[(string) $key] = get_debug_type($value);
        }

        return $normalized;
    }
}
