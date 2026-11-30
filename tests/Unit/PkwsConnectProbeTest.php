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
    public function testProbeReportsAppReadinessSeparately(?int $response, string $status): void
    {
        $probe = require dirname(__DIR__, 2) . '/docker/pkws-connect/probe.php';

        $savedDirectory = getenv('OHA_CONNECT_EVIDENCE_DIR');
        $savedReminders = getenv('OHA_CONNECT_REMINDERS');
        putenv('OHA_CONNECT_EVIDENCE_DIR');
        putenv('OHA_CONNECT_REMINDERS');
        try {
            self::assertSame(
                ['checks' => ['app' => $status, 'db' => 'unknown', 'reminders' => 'unknown'], 'capabilities' => ['app', 'db', 'reminders']],
                $probe(static fn (): ?int => $response)
            );
        } finally {
            putenv($savedDirectory === false ? 'OHA_CONNECT_EVIDENCE_DIR' : 'OHA_CONNECT_EVIDENCE_DIR=' . $savedDirectory);
            putenv($savedReminders === false ? 'OHA_CONNECT_REMINDERS' : 'OHA_CONNECT_REMINDERS=' . $savedReminders);
        }
    }

    public function testPrivateDatabaseAndReminderEvidenceStates(): void
    {
        $directory = sys_get_temp_dir() . '/oha-connect-' . bin2hex(random_bytes(8));
        mkdir($directory, 0700);
        $beforeDirectory = getenv('OHA_CONNECT_EVIDENCE_DIR');
        $beforeReminders = getenv('OHA_CONNECT_REMINDERS');
        $beforeInterval = getenv('OHA_CONNECT_REMINDER_INTERVAL_SECONDS');
        putenv('OHA_CONNECT_EVIDENCE_DIR=' . $directory);
        putenv('OHA_CONNECT_REMINDERS=enabled');
        putenv('OHA_CONNECT_REMINDER_INTERVAL_SECONDS=60');
        try {
            $probe = require dirname(__DIR__, 2) . '/docker/pkws-connect/probe.php';
            $now = time();
            file_put_contents($directory . '/db.json', json_encode(['observed_at' => $now, 'status' => 'error']));
            file_put_contents($directory . '/reminders.json', json_encode(['observed_at' => $now, 'status' => 'ok']));
            self::assertSame(
                ['app' => 'ok', 'db' => 'error', 'reminders' => 'ok'],
                $probe(static fn (): int => 200)['checks']
            );

            file_put_contents($directory . '/reminders.json', json_encode(['observed_at' => $now - 361, 'status' => 'ok']));
            self::assertSame('warning', $probe(static fn (): int => 200)['checks']['reminders']);
            putenv('OHA_CONNECT_REMINDERS=disabled');
            self::assertSame('not_applicable', $probe(static fn (): int => 200)['checks']['reminders']);
            file_put_contents($directory . '/db.json', json_encode(['observed_at' => $now + 10, 'status' => 'ok']));
            self::assertSame('unknown', $probe(static fn (): int => 200)['checks']['db']);
        } finally {
            @unlink($directory . '/db.json');
            @unlink($directory . '/reminders.json');
            rmdir($directory);
            putenv($beforeDirectory === false ? 'OHA_CONNECT_EVIDENCE_DIR' : 'OHA_CONNECT_EVIDENCE_DIR=' . $beforeDirectory);
            putenv($beforeReminders === false ? 'OHA_CONNECT_REMINDERS' : 'OHA_CONNECT_REMINDERS=' . $beforeReminders);
            putenv($beforeInterval === false ? 'OHA_CONNECT_REMINDER_INTERVAL_SECONDS' : 'OHA_CONNECT_REMINDER_INTERVAL_SECONDS=' . $beforeInterval);
        }
    }
}
