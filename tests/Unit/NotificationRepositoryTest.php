<?php

declare(strict_types=1);

namespace OpenHausakte\Tests\Unit;

use InvalidArgumentException;
use OpenHausakte\Repositories\NotificationRepository;
use PHPUnit\Framework\TestCase;

final class NotificationRepositoryTest extends TestCase
{
    public function testDedupeKeyIsChannelSpecific(): void
    {
        self::assertSame(
            '7:42:2026-05-11:email',
            NotificationRepository::dedupeKey(7, 42, '2026-05-11', NotificationRepository::CHANNEL_EMAIL)
        );

        self::assertNotSame(
            NotificationRepository::dedupeKey(7, 42, '2026-05-11', NotificationRepository::CHANNEL_EMAIL),
            NotificationRepository::dedupeKey(7, 42, '2026-05-11', NotificationRepository::CHANNEL_PUSH)
        );
    }

    public function testInvalidChannelIsRejectedBeforeDatabaseAccess(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new NotificationRepository())->maintenanceUsersForChannel('sms');
    }
}
