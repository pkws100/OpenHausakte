<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Controller;
use OpenHausakte\Core\Csrf;
use OpenHausakte\Core\Logger;
use OpenHausakte\Core\Session;
use OpenHausakte\Repositories\WebPushSubscriptionRepository;
use OpenHausakte\Services\WebPushService;
use Throwable;

final class PushController extends Controller
{
    private const PUSH_TEST_COOLDOWN_SECONDS = 60;

    public function __construct(
        private readonly WebPushService $webPush = new WebPushService(),
        private readonly WebPushSubscriptionRepository $subscriptions = new WebPushSubscriptionRepository()
    )
    {
    }

    public function publicKey(): void
    {
        $user = Auth::requireLogin();

        $publicKey = $this->webPush->publicKey();
        $this->json([
            'enabled' => $this->webPush->isConfigured(),
            'publicKey' => $publicKey,
            'activeSubscriptionCount' => $this->webPush->activeSubscriptionCount((int) $user['id']),
        ]);
    }

    public function subscribe(): void
    {
        $user = Auth::requireLogin();

        if (!$this->validateJsonCsrf()) {
            $this->json(['ok' => false, 'message' => 'CSRF-Token fehlt oder ist ungueltig.'], 403);
            return;
        }

        if (!$this->webPush->isConfigured()) {
            $this->json(['ok' => false, 'message' => 'Browser-Push ist auf dem Server nicht aktiviert.'], 503);
            return;
        }

        $payload = $this->jsonPayload();
        if ($payload === null || !isset($payload['endpoint'], $payload['keys']) || !is_array($payload['keys'])) {
            $this->json(['ok' => false, 'message' => 'Push-Subscription ist ungueltig.'], 400);
            return;
        }

        if (!$this->subscriptions->upsertForUser((int) $user['id'], $payload, $_SERVER['HTTP_USER_AGENT'] ?? null)) {
            $this->json(['ok' => false, 'message' => 'Push-Subscription konnte nicht gespeichert werden.'], 400);
            return;
        }

        Logger::info('web push subscription stored', [
            'user_id' => (int) $user['id'],
        ]);
        $this->json([
            'ok' => true,
            'message' => 'Browser-Push wurde fuer dieses Geraet aktiviert.',
            'activeSubscriptionCount' => $this->webPush->activeSubscriptionCount((int) $user['id']),
        ]);
    }

    public function unsubscribe(): void
    {
        $user = Auth::requireLogin();

        if (!$this->validateJsonCsrf()) {
            $this->json(['ok' => false, 'message' => 'CSRF-Token fehlt oder ist ungueltig.'], 403);
            return;
        }

        $payload = $this->jsonPayload();
        $endpoint = is_array($payload) ? (string) ($payload['endpoint'] ?? '') : '';
        if ($endpoint === '') {
            $this->json(['ok' => false, 'message' => 'Push-Endpoint fehlt.'], 400);
            return;
        }

        $this->subscriptions->deactivateForUserEndpoint((int) $user['id'], $endpoint);
        Logger::info('web push subscription deactivated', [
            'user_id' => (int) $user['id'],
        ]);
        $this->json([
            'ok' => true,
            'message' => 'Browser-Push wurde fuer dieses Geraet deaktiviert.',
            'activeSubscriptionCount' => $this->webPush->activeSubscriptionCount((int) $user['id']),
        ]);
    }

    public function test(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $lastAttemptAt = (int) ($_SESSION['web_push_test_attempted_at'] ?? 0);
        $secondsSinceLastAttempt = time() - $lastAttemptAt;
        if ($lastAttemptAt > 0 && $secondsSinceLastAttempt < self::PUSH_TEST_COOLDOWN_SECONDS) {
            $remainingSeconds = self::PUSH_TEST_COOLDOWN_SECONDS - $secondsSinceLastAttempt;
            Session::flash('danger', 'Bitte vor dem naechsten Push-Test noch ' . $remainingSeconds . ' Sekunden warten.');
            $this->redirect('/settings');
            return;
        }

        $_SESSION['web_push_test_attempted_at'] = time();

        try {
            $this->webPush->sendTestNotification($user);
        } catch (Throwable $throwable) {
            Logger::exception($throwable);
            Session::flash('danger', 'Browser-Push-Test fehlgeschlagen. Pruefe Serverkonfiguration und ob dieses Geraet aktiviert ist.');
            $this->redirect('/settings');
            return;
        }

        Session::flash('success', 'Browser-Push-Test wurde gesendet.');
        $this->redirect('/settings');
    }

    private function validateJsonCsrf(): bool
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

        return Csrf::validate(is_string($token) ? $token : null);
    }

    private function jsonPayload(): ?array
    {
        $raw = file_get_contents('php://input');
        if (!is_string($raw) || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function json(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
