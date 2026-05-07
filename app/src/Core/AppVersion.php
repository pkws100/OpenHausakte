<?php

declare(strict_types=1);

namespace OpenHausakte\Core;

final class AppVersion
{
    private const FALLBACK_VERSION = '0.1.0-dev';
    private const UNKNOWN_BUILD = 'unbekannt';

    public static function version(): string
    {
        return self::nonEmpty(Env::get('APP_VERSION'))
            ?? self::versionFile()
            ?? self::FALLBACK_VERSION;
    }

    public static function build(): string
    {
        return self::nonEmpty(Env::get('APP_BUILD'))
            ?? self::gitBuild()
            ?? self::UNKNOWN_BUILD;
    }

    private static function versionFile(): ?string
    {
        $path = self::projectRoot() . '/VERSION';

        if (!is_readable($path)) {
            return null;
        }

        return self::nonEmpty(file_get_contents($path) ?: null);
    }

    private static function gitBuild(): ?string
    {
        $gitDir = self::gitDir();

        if ($gitDir === null) {
            return null;
        }

        $headPath = $gitDir . '/HEAD';

        if (!is_readable($headPath)) {
            return null;
        }

        $head = self::nonEmpty(file_get_contents($headPath) ?: null);

        if ($head === null) {
            return null;
        }

        if (str_starts_with($head, 'ref: ')) {
            $refPath = $gitDir . '/' . trim(substr($head, 5));

            if (!is_readable($refPath)) {
                return null;
            }

            $head = self::nonEmpty(file_get_contents($refPath) ?: null);
        }

        if ($head === null || !preg_match('/^[a-f0-9]{7,40}$/i', $head)) {
            return null;
        }

        return substr($head, 0, 7);
    }

    private static function gitDir(): ?string
    {
        $path = self::projectRoot() . '/.git';

        if (is_dir($path)) {
            return $path;
        }

        if (!is_readable($path)) {
            return null;
        }

        $contents = self::nonEmpty(file_get_contents($path) ?: null);

        if ($contents === null || !str_starts_with($contents, 'gitdir: ')) {
            return null;
        }

        $gitDir = trim(substr($contents, 8));

        if ($gitDir === '') {
            return null;
        }

        return str_starts_with($gitDir, '/') ? $gitDir : self::projectRoot() . '/' . $gitDir;
    }

    private static function projectRoot(): string
    {
        return dirname(__DIR__, 3);
    }

    private static function nonEmpty(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
