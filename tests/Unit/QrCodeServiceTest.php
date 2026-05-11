<?php

declare(strict_types=1);

namespace OpenHausakte\Tests\Unit;

use OpenHausakte\Core\QrCodeService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class QrCodeServiceTest extends TestCase
{
    private array $serverBackup = [];

    protected function setUp(): void
    {
        $this->serverBackup = $_SERVER;
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->serverBackup;
        putenv('APP_URL');
    }

    public function testAbsoluteUrlUsesConfiguredAppUrlAndTrimsSlashes(): void
    {
        putenv('APP_URL=https://hausakte.example.test/base/');

        self::assertSame(
            'https://hausakte.example.test/base/qr/asset?token=abc',
            (new QrCodeService())->absoluteUrl('/qr/asset?token=abc')
        );
    }

    public function testInvalidConfiguredAppUrlFailsClosed(): void
    {
        putenv('APP_URL=javascript:alert(1)');

        $this->expectException(RuntimeException::class);

        (new QrCodeService())->absoluteUrl('/qr/asset?token=abc');
    }

    public function testForwardedHeadersAreUsedWhenAppUrlIsMissing(): void
    {
        putenv('APP_URL');
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
        $_SERVER['HTTP_X_FORWARDED_HOST'] = 'proxy.example.test';
        $_SERVER['HTTP_HOST'] = 'internal:8080';

        self::assertSame(
            'https://proxy.example.test/qr/room?token=abc',
            (new QrCodeService())->absoluteUrl('qr/room?token=abc')
        );
    }

    public function testUnsafeForwardedHostFallsBackToRequestHost(): void
    {
        putenv('APP_URL');
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
        $_SERVER['HTTP_X_FORWARDED_HOST'] = "evil.test\nX-Bad: yes";
        $_SERVER['HTTP_HOST'] = 'safe.example.test:8443';

        self::assertSame(
            'https://safe.example.test:8443/qr/room?token=abc',
            (new QrCodeService())->absoluteUrl('/qr/room?token=abc')
        );
    }
}
