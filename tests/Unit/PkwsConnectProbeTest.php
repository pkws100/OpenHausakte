<?php

declare(strict_types=1);

namespace OpenHausakte\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PkwsConnectProbeTest extends TestCase
{
    public static function responseStatuses(): array
    {
        return [
            'login ready' => [200, 'ok'],
            'redirect' => [302, 'error'],
            'backend unavailable' => [503, 'error'],
            'failed request' => [0, 'error'],
            'probe unavailable' => [null, 'unknown'],
        ];
    }

    #[DataProvider('responseStatuses')]
    public function testProbeOnlyReportsAppReadiness(?int $response, string $status): void
    {
        $probe = require dirname(__DIR__, 2) . '/docker/pkws-connect/probe.php';

        self::assertSame(
            ['checks' => ['app' => $status], 'capabilities' => ['app']],
            $probe(static fn (): ?int => $response)
        );
    }
}
