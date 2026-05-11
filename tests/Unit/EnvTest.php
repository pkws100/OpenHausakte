<?php

declare(strict_types=1);

namespace OpenHausakte\Tests\Unit;

use OpenHausakte\Core\Env;
use PHPUnit\Framework\TestCase;

final class EnvTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('OHA_TEST_ENV');
    }

    public function testGetReturnsDefaultForMissingAndEmptyValues(): void
    {
        putenv('OHA_TEST_ENV');
        self::assertSame('fallback', Env::get('OHA_TEST_ENV', 'fallback'));

        putenv('OHA_TEST_ENV=');
        self::assertSame('fallback', Env::get('OHA_TEST_ENV', 'fallback'));
    }

    public function testBoolAcceptsExplicitTruthValuesOnly(): void
    {
        putenv('OHA_TEST_ENV=true');
        self::assertTrue(Env::bool('OHA_TEST_ENV'));

        putenv('OHA_TEST_ENV=on');
        self::assertTrue(Env::bool('OHA_TEST_ENV'));

        putenv('OHA_TEST_ENV=false');
        self::assertFalse(Env::bool('OHA_TEST_ENV'));

        putenv('OHA_TEST_ENV');
        self::assertTrue(Env::bool('OHA_TEST_ENV', true));
    }
}
