<?php

declare(strict_types=1);

namespace OpenHausakte\Services;

use OpenHausakte\Core\Env;
use RuntimeException;

final class TelegramService
{
    private const MAX_MESSAGE_LENGTH = 3900;

    public function isEnabled(): bool
    {
        return Env::bool('TELEGRAM_ENABLED', false);
    }

    public function ensureConfigured(): void
    {
        if (!$this->isEnabled()) {
            throw new RuntimeException('TELEGRAM_ENABLED ist aktuell auf false gesetzt.');
        }

        $token = Env::get('TELEGRAM_BOT_TOKEN');
        if ($token === null || !preg_match('/^[^\s\/]{8,200}$/', $token)) {
            throw new RuntimeException('TELEGRAM_BOT_TOKEN ist nicht gesetzt oder ungueltig.');
        }

        $timeout = filter_var(Env::get('TELEGRAM_TIMEOUT_SECONDS', '10'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 60]]);
        if ($timeout === false) {
            throw new RuntimeException('TELEGRAM_TIMEOUT_SECONDS muss eine Zahl zwischen 1 und 60 sein.');
        }
    }

    public function sendMaintenanceReminder(array $user, array $candidates, string $today): void
    {
        if ($candidates === []) {
            return;
        }

        $chatId = $this->chatIdFromUser($user);

        foreach ($this->maintenanceMessages($user, $candidates, $today) as $message) {
            $this->sendMessage($chatId, $message);
        }
    }

    public function sendTestMessage(array $user): void
    {
        $this->sendMessage(
            $this->chatIdFromUser($user),
            $this->testText($user)
        );
    }

    private function sendMessage(string $chatId, string $text): void
    {
        $this->ensureConfigured();

        if (mb_strlen($text) > self::MAX_MESSAGE_LENGTH) {
            throw new RuntimeException('Telegram-Nachricht ist zu lang.');
        }

        $payload = http_build_query([
            'chat_id' => $chatId,
            'text' => $text,
            'disable_web_page_preview' => 'true',
        ]);

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $payload,
                'timeout' => (int) Env::get('TELEGRAM_TIMEOUT_SECONDS', '10'),
                'ignore_errors' => true,
            ],
        ]);

        $url = 'https://api.telegram.org/bot' . (string) Env::get('TELEGRAM_BOT_TOKEN') . '/sendMessage';
        $response = @file_get_contents($url, false, $context);

        if ($response === false) {
            throw new RuntimeException('Telegram API konnte nicht erreicht werden.');
        }

        $decoded = json_decode($response, true);
        if (!is_array($decoded) || ($decoded['ok'] ?? false) !== true) {
            $description = is_array($decoded) && isset($decoded['description'])
                ? (string) $decoded['description']
                : 'Unbekannte Telegram API-Antwort.';
            throw new RuntimeException('Telegram Versand fehlgeschlagen: ' . $description);
        }
    }

    private function chatIdFromUser(array $user): string
    {
        $chatId = trim((string) ($user['telegram_chat_id'] ?? ''));

        if (!$this->isValidChatId($chatId)) {
            throw new RuntimeException('Benutzer hat keine gueltige Telegram Chat-ID.');
        }

        return $chatId;
    }

    private function isValidChatId(string $chatId): bool
    {
        return preg_match('/^-?\d{5,20}$/', $chatId) === 1;
    }

    private function maintenanceMessages(array $user, array $candidates, string $today): array
    {
        $headerLines = [
            'OpenHausakte Wartungserinnerung',
            '',
            'Hallo ' . $this->displayName($user) . ',',
            'folgende Wartungen sind faellig oder bald faellig (Stand ' . $today . '):',
            '',
        ];
        $footerLines = [
            '',
            'Diese Nachricht wurde von OpenHausakte erzeugt. Telegram-Erinnerungen koennen unter Einstellungen deaktiviert werden.',
        ];

        $appUrl = rtrim((string) Env::get('APP_URL', ''), '/');
        $messages = [];
        $currentLines = $headerLines;

        foreach ($candidates as $candidate) {
            $candidateLines = [
                sprintf(
                    '- [%s] %s / %s / %s: %s (faellig am %s)',
                    ($candidate['notification_type'] ?? '') === 'due' ? 'Faellig' : 'Demnaechst',
                    (string) $candidate['object_name'],
                    (string) $candidate['room_name'],
                    (string) $candidate['asset_name'],
                    (string) $candidate['title'],
                    (string) $candidate['next_due_at']
                ),
            ];

            if ($appUrl !== '') {
                $candidateLines[] = '  ' . $appUrl . '/assets/show?id=' . (int) $candidate['asset_id'];
            }

            $candidateLines[] = '';
            $previewLines = array_merge($currentLines, $candidateLines, $footerLines);

            if (mb_strlen(implode("\n", $previewLines)) > self::MAX_MESSAGE_LENGTH && $currentLines !== $headerLines) {
                $messages[] = implode("\n", array_merge($currentLines, $footerLines));
                $currentLines = $headerLines;
            }

            $currentLines = array_merge($currentLines, $candidateLines);
        }

        $messages[] = implode("\n", array_merge($currentLines, $footerLines));

        return $messages;
    }

    private function testText(array $user): string
    {
        return implode("\n", [
            'OpenHausakte Telegram-Test',
            '',
            'Diese Testnachricht bestaetigt, dass OpenHausakte den konfigurierten Telegram-Bot erreichen kann.',
            'Benutzer: ' . $this->displayName($user),
            'Zeitpunkt: ' . date('c'),
            'APP_URL: ' . (string) Env::get('APP_URL', ''),
            '',
            'Wenn diese Nachricht angekommen ist, koennen Wartungserinnerungen per Telegram versendet werden.',
        ]);
    }

    private function displayName(array $user): string
    {
        $name = trim((string) ($user['display_name'] ?? ''));

        return $name !== '' ? $name : (string) ($user['email'] ?? 'Benutzer');
    }
}
