<?php

declare(strict_types=1);

namespace OpenHausakte\Repositories;

use OpenHausakte\Core\Database;
use PDO;

final class WebPushSubscriptionRepository
{
    public function upsertForUser(int $userId, array $subscription, ?string $userAgent = null): bool
    {
        $endpoint = trim((string) ($subscription['endpoint'] ?? ''));
        $publicKey = trim((string) ($subscription['keys']['p256dh'] ?? ''));
        $authToken = trim((string) ($subscription['keys']['auth'] ?? ''));
        $contentEncoding = $this->normalizeContentEncoding($subscription['contentEncoding'] ?? null);

        if (!$this->isValidSubscriptionParts($endpoint, $publicKey, $authToken)) {
            return false;
        }

        $statement = Database::connection()->prepare(
            'INSERT INTO web_push_subscriptions (
                user_id, endpoint_hash, endpoint, public_key, auth_token, content_encoding,
                user_agent, is_active, failure_count, last_seen_at, created_at, updated_at
            ) VALUES (
                :user_id, :endpoint_hash, :endpoint, :public_key, :auth_token, :content_encoding,
                :user_agent, 1, 0, NOW(), NOW(), NOW()
            )
            ON DUPLICATE KEY UPDATE
                user_id = VALUES(user_id),
                endpoint = VALUES(endpoint),
                public_key = VALUES(public_key),
                auth_token = VALUES(auth_token),
                content_encoding = VALUES(content_encoding),
                user_agent = VALUES(user_agent),
                is_active = 1,
                failure_count = 0,
                last_seen_at = NOW(),
                updated_at = NOW()'
        );

        return $statement->execute([
            'user_id' => $userId,
            'endpoint_hash' => self::endpointHash($endpoint),
            'endpoint' => $endpoint,
            'public_key' => $publicKey,
            'auth_token' => $authToken,
            'content_encoding' => $contentEncoding,
            'user_agent' => $userAgent === null ? null : mb_substr($userAgent, 0, 255),
        ]);
    }

    public function deactivateForUserEndpoint(int $userId, string $endpoint): bool
    {
        $endpoint = trim($endpoint);
        if ($endpoint === '') {
            return false;
        }

        $statement = Database::connection()->prepare(
            'UPDATE web_push_subscriptions
            SET is_active = 0, updated_at = NOW()
            WHERE user_id = :user_id AND endpoint_hash = :endpoint_hash'
        );

        return $statement->execute([
            'user_id' => $userId,
            'endpoint_hash' => self::endpointHash($endpoint),
        ]);
    }

    public function activeForUser(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT *
            FROM web_push_subscriptions
            WHERE user_id = :user_id AND is_active = 1
            ORDER BY last_seen_at DESC, id DESC'
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function activeCountForUser(int $userId): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COUNT(*)
            FROM web_push_subscriptions
            WHERE user_id = :user_id AND is_active = 1'
        );
        $statement->execute(['user_id' => $userId]);

        return (int) $statement->fetchColumn();
    }

    public function markSuccess(int $id): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE web_push_subscriptions
            SET failure_count = 0,
                last_success_at = NOW(),
                updated_at = NOW()
            WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
    }

    public function markFailure(int $id, bool $deactivate = false): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE web_push_subscriptions
            SET failure_count = failure_count + 1,
                last_failure_at = NOW(),
                is_active = CASE WHEN :deactivate = 1 THEN 0 ELSE is_active END,
                updated_at = NOW()
            WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'deactivate' => $deactivate ? 1 : 0,
        ]);
    }

    public static function endpointHash(string $endpoint): string
    {
        return hash('sha256', trim($endpoint));
    }

    private function normalizeContentEncoding(mixed $value): string
    {
        $encoding = strtolower(trim((string) $value));

        return in_array($encoding, ['aes128gcm', 'aesgcm'], true) ? $encoding : 'aes128gcm';
    }

    private function isValidSubscriptionParts(string $endpoint, string $publicKey, string $authToken): bool
    {
        if (!filter_var($endpoint, FILTER_VALIDATE_URL) || !str_starts_with($endpoint, 'https://')) {
            return false;
        }

        if (strlen($endpoint) > 4000 || strlen($publicKey) < 40 || strlen($publicKey) > 255) {
            return false;
        }

        return strlen($authToken) >= 12 && strlen($authToken) <= 255;
    }
}
