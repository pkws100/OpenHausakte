<?php

declare(strict_types=1);

namespace OpenHausakte\Services;

use OpenHausakte\Core\Env;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

final class MailService
{
    public function isEnabled(): bool
    {
        return Env::bool('MAIL_ENABLED', false);
    }

    public function ensureConfigured(): void
    {
        if (!$this->isEnabled()) {
            throw new RuntimeException('MAIL_ENABLED ist aktuell auf false gesetzt.');
        }

        if (Env::get('MAIL_HOST') === null) {
            throw new RuntimeException('MAIL_HOST ist nicht gesetzt.');
        }

        $from = Env::get('MAIL_FROM');
        if ($from === null || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('MAIL_FROM ist nicht gesetzt oder keine gueltige E-Mail-Adresse.');
        }

        $port = filter_var(Env::get('MAIL_PORT', '587'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
        if ($port === false) {
            throw new RuntimeException('MAIL_PORT muss eine Zahl zwischen 1 und 65535 sein.');
        }

        $timeout = filter_var(Env::get('MAIL_TIMEOUT_SECONDS', '10'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 60]]);
        if ($timeout === false) {
            throw new RuntimeException('MAIL_TIMEOUT_SECONDS muss eine Zahl zwischen 1 und 60 sein.');
        }

        $this->encryptionMode();
    }

    public function sendMaintenanceReminder(array $user, array $candidates, string $today): void
    {
        if ($candidates === []) {
            return;
        }

        $email = (string) ($user['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Benutzer hat keine gueltige E-Mail-Adresse.');
        }

        $mail = $this->configuredMailer();
        $mail->addAddress($email, (string) ($user['display_name'] ?? ''));
        $mail->Subject = $this->subject($candidates);
        $mail->Body = $this->plainTextBody($user, $candidates, $today);
        $mail->send();
    }

    public function sendTestEmail(string $email, string $displayName = ''): void
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Empfaengeradresse ist nicht gueltig.');
        }

        $mail = $this->configuredMailer();
        $mail->addAddress($email, $displayName);
        $mail->Subject = 'OpenHausakte: SMTP-Test';
        $mail->Body = $this->testBody($email);
        $mail->send();
    }

    private function subject(array $candidates): string
    {
        $dueCount = count(array_filter($candidates, static fn (array $candidate): bool => ($candidate['notification_type'] ?? '') === 'due'));

        if ($dueCount > 0) {
            return sprintf('OpenHausakte: %d faellige Wartung%s', $dueCount, $dueCount === 1 ? '' : 'en');
        }

        return sprintf('OpenHausakte: %d anstehende Wartung%s', count($candidates), count($candidates) === 1 ? '' : 'en');
    }

    private function plainTextBody(array $user, array $candidates, string $today): string
    {
        $lines = [
            'Hallo ' . ((string) ($user['display_name'] ?? '') !== '' ? (string) $user['display_name'] : (string) $user['email']) . ',',
            '',
            'folgende Wartungen sind faellig oder bald faellig (Stand ' . $today . '):',
            '',
        ];

        $appUrl = rtrim((string) Env::get('APP_URL', ''), '/');

        foreach ($candidates as $candidate) {
            $status = ($candidate['notification_type'] ?? '') === 'due' ? 'Faellig' : 'Demnaechst';
            $lines[] = sprintf(
                '- [%s] %s / %s / %s: %s (faellig am %s)',
                $status,
                (string) $candidate['object_name'],
                (string) $candidate['room_name'],
                (string) $candidate['asset_name'],
                (string) $candidate['title'],
                (string) $candidate['next_due_at']
            );

            if ($appUrl !== '') {
                $lines[] = '  Link: ' . $appUrl . '/assets/show?id=' . (int) $candidate['asset_id'];
            }
        }

        $lines[] = '';
        $lines[] = 'Diese E-Mail wurde von OpenHausakte erzeugt. Die Erinnerung kann unter Einstellungen deaktiviert werden.';

        return implode("\n", $lines);
    }

    private function testBody(string $email): string
    {
        $lines = [
            'OpenHausakte SMTP-Test',
            '',
            'Diese Test-E-Mail bestaetigt, dass OpenHausakte den konfigurierten SMTP-Server erreichen und eine E-Mail versenden konnte.',
            '',
            'Empfaenger: ' . $email,
            'Zeitpunkt: ' . date('c'),
            'APP_URL: ' . (string) Env::get('APP_URL', ''),
            '',
            'Wenn diese E-Mail angekommen ist, koennen Wartungserinnerungen mit denselben SMTP-Einstellungen versendet werden.',
        ];

        return implode("\n", $lines);
    }

    private function configuredMailer(): PHPMailer
    {
        $this->ensureConfigured();

        $mail = new PHPMailer(true);
        $mail->CharSet = 'UTF-8';
        $mail->isSMTP();
        $mail->Host = (string) Env::get('MAIL_HOST');
        $mail->Port = (int) Env::get('MAIL_PORT', '587');
        $mail->Timeout = (int) Env::get('MAIL_TIMEOUT_SECONDS', '10');

        $username = Env::get('MAIL_USERNAME');
        if ($username !== null) {
            $mail->SMTPAuth = true;
            $mail->Username = $username;
            $mail->Password = (string) Env::get('MAIL_PASSWORD', '');
        }

        $encryption = $this->encryptionMode();
        if ($encryption !== null) {
            $mail->SMTPSecure = $encryption;
        }

        $mail->setFrom((string) Env::get('MAIL_FROM'), (string) Env::get('MAIL_FROM_NAME', 'OpenHausakte'));
        $mail->isHTML(false);

        return $mail;
    }

    private function encryptionMode(): ?string
    {
        $encryption = strtolower((string) Env::get('MAIL_ENCRYPTION', 'tls'));

        return match ($encryption) {
            '', 'none', 'null', 'off' => null,
            'tls', 'starttls' => PHPMailer::ENCRYPTION_STARTTLS,
            'ssl', 'smtps' => PHPMailer::ENCRYPTION_SMTPS,
            default => throw new RuntimeException('MAIL_ENCRYPTION muss tls, ssl oder none sein.'),
        };
    }
}
