<?php

declare(strict_types=1);

namespace OpenHausakte\Tests\Unit;

use OpenHausakte\Core\LegalContent;
use PHPUnit\Framework\TestCase;

final class LegalContentTest extends TestCase
{
    private const LEGAL_KEYS = [
        'LEGAL_IMPRINT_ENABLED',
        'LEGAL_OPERATOR_NAME',
        'LEGAL_OPERATOR_LEGAL_FORM',
        'LEGAL_OPERATOR_ADDRESS',
        'LEGAL_OPERATOR_EMAIL',
        'LEGAL_OPERATOR_PHONE',
        'LEGAL_OPERATOR_REPRESENTED_BY',
        'LEGAL_OPERATOR_REGISTER',
        'LEGAL_OPERATOR_VAT_ID',
        'LEGAL_RESPONSIBLE_CONTENT',
        'LEGAL_PRIVACY_CONTACT',
        'LEGAL_PRIVACY_EMAIL',
    ];

    protected function tearDown(): void
    {
        foreach (self::LEGAL_KEYS as $key) {
            putenv($key);
        }
    }

    public function testImprintDetectsMissingOperatorDetails(): void
    {
        foreach (self::LEGAL_KEYS as $key) {
            putenv($key);
        }

        $imprint = LegalContent::imprint();

        self::assertTrue($imprint['enabled']);
        self::assertFalse($imprint['has_operator_details']);
    }

    public function testImprintReadsConfiguredOperatorDetailsWithoutHtmlOutput(): void
    {
        putenv('LEGAL_OPERATOR_NAME=  Beispiel & Partner <Test>  ');
        putenv('LEGAL_OPERATOR_EMAIL=kontakt@example.test');

        $imprint = LegalContent::imprint();

        self::assertTrue($imprint['has_operator_details']);
        self::assertSame('Beispiel & Partner <Test>', $imprint['fields'][0]['value']);
        self::assertSame('kontakt@example.test', $imprint['fields'][3]['value']);
    }

    public function testPrivacyIncludesTechnicalProcessingCategories(): void
    {
        $privacy = LegalContent::privacy();
        $text = implode("\n", $privacy['categories']);

        self::assertStringContainsString('Benutzerkonten', $text);
        self::assertStringContainsString('Login- und Sessiondaten', $text);
        self::assertStringContainsString('Wartungsdaten', $text);
        self::assertStringContainsString('Backups und Restore-Archive', $text);
    }
}
