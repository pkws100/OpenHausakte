<?php

declare(strict_types=1);

namespace OpenHausakte\Services;

use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use OpenHausakte\Core\Env;
use OpenHausakte\Repositories\WebPushSubscriptionRepository;
use RuntimeException;

final class WebPushService
{
    public function __construct(private readonly WebPushSubscriptionRepository $subscriptions = new WebPushSubscriptionRepository())
    {
    }

    public function isEnabled(): bool
    {
        return Env::bool('WEB_PUSH_ENABLED', false);
    }

    public function publicKey(): ?string
    {
        return Env::get('WEB_PUSH_VAPID_PUBLIC_KEY');
    }

    public function isConfigured(): bool
    {
        try {
            $this->ensureConfigured();
            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    public function ensureConfigured(): void
    {
        if (!$this->isEnabled()) {
            throw new RuntimeException('WEB_PUSH_ENABLED ist aktuell auf false gesetzt.');
        }

        if ($this->publicKey() === null || Env::get('WEB_PUSH_VAPID_PRIVATE_KEY') === null) {
            throw new RuntimeException('WEB_PUSH_VAPID_PUBLIC_KEY und WEB_PUSH_VAPID_PRIVATE_KEY muessen gesetzt sein.');
        }

        $this->subject();
        $this->timeout();
    }

    public function activeSubscriptionCount(int $userId): int
    {
        return $this->subscriptions->activeCountForUser($userId);
    }

    public function sendMaintenanceReminder(array $user, array $candidates, string $today): void
    {
        if ($candidates === []) {
            return;
        }

        $this->sendToUser(
            (int) $user['id'],
            $this->maintenancePayload($candidates, $today)
        );
    }

    public function sendTestNotification(array $user): void
    {
        $this->sendToUser((int) $user['id'], [
            'title' => 'OpenHausakte Push-Test',
            'body' => 'Browser-Push ist fuer dieses Geraet aktiv. Zeitpunkt: ' . date('H:i'),
            'url' => '/settings',
            'tag' => 'openhausakte-push-test-' . (int) $user['id'],
        ]);
    }

    private function sendToUser(int $userId, array $payload): void
    {
        $this->ensureConfigured();

        $subscriptions = $this->subscriptions->activeForUser($userId);
        if ($subscriptions === []) {
            throw new RuntimeException('Benutzer hat keine aktive Browser-Push-Subscription.');
        }

        $webPush = new WebPush($this->auth(), [
            'TTL' => 86400,
            'urgency' => 'normal',
            'batchSize' => 25,
        ], $this->timeout());
        $encodedPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($encodedPayload)) {
            throw new RuntimeException('Push-Payload konnte nicht serialisiert werden.');
        }

        foreach ($subscriptions as $subscription) {
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint' => (string) $subscription['endpoint'],
                    'publicKey' => (string) $subscription['public_key'],
                    'authToken' => (string) $subscription['auth_token'],
                    'contentEncoding' => (string) $subscription['content_encoding'],
                ]),
                $encodedPayload
            );
        }

        $successCount = 0;
        $lastError = null;
        $subscriptionByEndpoint = [];
        foreach ($subscriptions as $subscription) {
            $subscriptionByEndpoint[(string) $subscription['endpoint']] = $subscription;
        }

        foreach ($webPush->flush() as $report) {
            $endpoint = $report->getEndpoint();
            $subscription = $subscriptionByEndpoint[$endpoint] ?? null;
            $subscriptionId = (int) ($subscription['id'] ?? 0);

            if ($report->isSuccess()) {
                $successCount++;
                if ($subscriptionId > 0) {
                    $this->subscriptions->markSuccess($subscriptionId);
                }
                continue;
            }

            $lastError = $report->getReason();
            if ($subscriptionId > 0) {
                $this->subscriptions->markFailure($subscriptionId, $report->isSubscriptionExpired());
            }
        }

        if ($successCount === 0) {
            throw new RuntimeException('Browser-Push-Versand fehlgeschlagen: ' . ($lastError ?: 'kein aktiver Push-Dienst erreichbar.'));
        }
    }

    private function maintenancePayload(array $candidates, string $today): array
    {
        $dueCount = count(array_filter($candidates, static fn (array $candidate): bool => ($candidate['notification_type'] ?? '') === 'due'));
        $count = count($candidates);
        $first = $candidates[0] ?? [];
        $title = $dueCount > 0
            ? sprintf('OpenHausakte: %d faellige Wartung%s', $dueCount, $dueCount === 1 ? '' : 'en')
            : sprintf('OpenHausakte: %d anstehende Wartung%s', $count, $count === 1 ? '' : 'en');

        if ($count === 1) {
            $body = sprintf(
                '%s / %s: %s am %s',
                (string) ($first['room_name'] ?? ''),
                (string) ($first['asset_name'] ?? ''),
                (string) ($first['title'] ?? 'Wartung'),
                (string) ($first['next_due_at'] ?? $today)
            );
            $url = '/assets/show?id=' . (int) ($first['asset_id'] ?? 0);
        } else {
            $body = sprintf('%d Wartungen faellig oder demnaechst faellig. Tippen zum Oeffnen.', $count);
            $url = '/maintenance';
        }

        return [
            'title' => $title,
            'body' => $body,
            'url' => $url,
            'tag' => 'openhausakte-maintenance-' . $today,
        ];
    }

    private function auth(): array
    {
        return [
            'VAPID' => [
                'subject' => $this->subject(),
                'publicKey' => (string) Env::get('WEB_PUSH_VAPID_PUBLIC_KEY'),
                'privateKey' => (string) Env::get('WEB_PUSH_VAPID_PRIVATE_KEY'),
            ],
        ];
    }

    private function subject(): string
    {
        $subject = trim((string) Env::get('WEB_PUSH_SUBJECT', ''));
        if ($subject !== '' && (str_starts_with($subject, 'mailto:') || str_starts_with($subject, 'https://'))) {
            return $subject;
        }

        $mailFrom = Env::get('MAIL_FROM');
        if ($mailFrom !== null && filter_var($mailFrom, FILTER_VALIDATE_EMAIL)) {
            return 'mailto:' . $mailFrom;
        }

        $appUrl = Env::get('APP_URL');
        if ($appUrl !== null && str_starts_with($appUrl, 'https://')) {
            return rtrim($appUrl, '/');
        }

        throw new RuntimeException('WEB_PUSH_SUBJECT muss mailto: oder eine HTTPS-URL sein.');
    }

    private function timeout(): int
    {
        $timeout = filter_var(Env::get('WEB_PUSH_TIMEOUT_SECONDS', '10'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 60]]);
        if ($timeout === false) {
            throw new RuntimeException('WEB_PUSH_TIMEOUT_SECONDS muss eine Zahl zwischen 1 und 60 sein.');
        }

        return (int) $timeout;
    }
}
