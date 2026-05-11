<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use OpenHausakte\Core\Database;
use OpenHausakte\Core\Env;
use OpenHausakte\Core\Logger;
use OpenHausakte\Repositories\NotificationRepository;
use OpenHausakte\Services\MailService;
use OpenHausakte\Services\TelegramService;

$configuredTimezone = (string) Env::get('APP_TIMEZONE', 'UTC');
if (!@date_default_timezone_set($configuredTimezone)) {
    date_default_timezone_set('UTC');
}

$options = parseOptions($argv);

if ($options['help']) {
    echo usage();
    exit(0);
}

$today = $options['date'] ?? date('Y-m-d');
if (!isValidDate($today)) {
    fwrite(STDERR, "Ungueltiges Datum. Erwartet wird YYYY-MM-DD.\n");
    exit(1);
}

$notifications = new NotificationRepository();
$mailer = new MailService();
$telegram = new TelegramService();
$dryRun = (bool) $options['dry_run'];
$limit = $options['limit'];
$remaining = $limit;
$totalCandidates = 0;
$totalSent = 0;
$hadError = false;
$channels = channelsForOption($options['channel']);

echo 'OpenHausakte Wartungserinnerungen fuer ' . $today . PHP_EOL;
echo 'Modus: ' . ($dryRun ? 'Dry-Run' : 'Versand nach aktivierten Kanaelen') . PHP_EOL;
echo 'Kanaele: ' . implode(', ', $channels) . PHP_EOL;

try {
    foreach ($channels as $channel) {
        if ($remaining !== null && $remaining <= 0) {
            break;
        }

        $enabled = channelEnabled($channel, $mailer, $telegram);
        echo PHP_EOL . 'Kanal: ' . $channel . ' (' . ($enabled ? 'aktiv' : 'global deaktiviert') . ')' . PHP_EOL;

        if (!$dryRun && !$enabled) {
            Logger::info('maintenance reminder channel disabled', [
                'date' => $today,
                'channel' => $channel,
            ]);
            echo "Kanal global deaktiviert, keine Kandidaten geladen.\n";
            continue;
        }

        $lockName = null;
        if (!$dryRun) {
            $lockName = 'oha:reminders:' . $channel . ':' . $today;
            if (!acquireChannelLock($lockName)) {
                $hadError = true;
                fwrite(STDERR, 'Kanal ' . $channel . " wird bereits von einem anderen Lauf verarbeitet.\n");
                continue;
            }
        }

        try {
            if (!$dryRun && $enabled) {
                ensureChannelConfigured($channel, $mailer, $telegram);
            }

            $users = $notifications->maintenanceUsersForChannel($channel, $options['user_id']);
            if ($users === []) {
                echo 'Keine aktiven Benutzer mit aktivierten ' . channelLabel($channel) . "-Erinnerungen gefunden.\n";
                continue;
            }

            foreach ($users as $user) {
                if ($remaining !== null && $remaining <= 0) {
                    break;
                }

                if (!validTargetForChannel($channel, $user)) {
                    echo sprintf(
                        "- %s: uebersprungen, Ziel fuer %s fehlt oder ist ungueltig.\n",
                        userLabel($user),
                        channelLabel($channel)
                    );
                    continue;
                }

                $userLimit = $remaining;
                $candidates = $notifications->reminderCandidatesForUser($user, $today, $userLimit, $channel);
                $alreadySent = $notifications->sentCountForUserWindow($user, $today, $channel);

                if ($candidates === []) {
                    echo sprintf("- %s: keine neuen Erinnerungen, bereits gesendet im Fenster: %d\n", userLabel($user), $alreadySent);
                    continue;
                }

                $totalCandidates += count($candidates);
                if ($remaining !== null) {
                    $remaining -= count($candidates);
                }

                echo sprintf(
                    "- %s: %d neue Erinnerung(en), bereits gesendet im Fenster: %d\n",
                    userLabel($user),
                    count($candidates),
                    $alreadySent
                );

                foreach ($candidates as $candidate) {
                    echo sprintf(
                        "  [%s] %s / %s / %s: %s, faellig am %s\n",
                        (string) $candidate['notification_type'],
                        (string) $candidate['object_name'],
                        (string) $candidate['room_name'],
                        (string) $candidate['asset_name'],
                        (string) $candidate['title'],
                        (string) $candidate['next_due_at']
                    );
                }

                if ($dryRun || !$enabled) {
                    continue;
                }

                try {
                    sendChannelReminder($channel, $user, $candidates, $today, $mailer, $telegram);
                    $logged = $notifications->logSent((int) $user['id'], $candidates);
                    $totalSent += $logged;
                    echo sprintf("  Versand ok, Logeintraege: %d\n", $logged);
                } catch (Throwable $throwable) {
                    $hadError = true;
                    $notifications->logFailed((int) $user['id'], $candidates, $throwable->getMessage());
                    Logger::exception($throwable);
                    fwrite(STDERR, sprintf("  Versand fehlgeschlagen fuer %s via %s: %s\n", userLabel($user), $channel, $throwable->getMessage()));
                }
            }

        } finally {
            if ($lockName !== null) {
                releaseChannelLock($lockName);
            }
        }
    }
} catch (Throwable $throwable) {
    Logger::exception($throwable);
    fwrite(STDERR, 'Fehler: ' . $throwable->getMessage() . PHP_EOL);
    exit(1);
}

echo sprintf(
    PHP_EOL . "Fertig. Kandidaten: %d, versendete Logeintraege: %d\n",
    $totalCandidates,
    $totalSent
);

exit($hadError ? 1 : 0);

function parseOptions(array $argv): array
{
    $options = [
        'dry_run' => false,
        'date' => null,
        'user_id' => null,
        'limit' => null,
        'channel' => 'all',
        'help' => false,
    ];

    foreach (array_slice($argv, 1) as $argument) {
        if ($argument === '--dry-run') {
            $options['dry_run'] = true;
            continue;
        }

        if ($argument === '--help' || $argument === '-h') {
            $options['help'] = true;
            continue;
        }

        if (str_starts_with($argument, '--date=')) {
            $options['date'] = substr($argument, 7);
            continue;
        }

        if (str_starts_with($argument, '--user-id=')) {
            $value = filter_var(substr($argument, 10), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($value === false) {
                fwrite(STDERR, "Ungueltige user-id.\n");
                exit(1);
            }
            $options['user_id'] = (int) $value;
            continue;
        }

        if (str_starts_with($argument, '--limit=')) {
            $value = filter_var(substr($argument, 8), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($value === false) {
                fwrite(STDERR, "Ungueltiges Limit.\n");
                exit(1);
            }
            $options['limit'] = (int) $value;
            continue;
        }

        if (str_starts_with($argument, '--channel=')) {
            $channel = strtolower(substr($argument, 10));
            if (!in_array($channel, ['all', NotificationRepository::CHANNEL_EMAIL, NotificationRepository::CHANNEL_TELEGRAM], true)) {
                fwrite(STDERR, "Ungueltiger Kanal. Erlaubt sind all, email oder telegram.\n");
                exit(1);
            }
            $options['channel'] = $channel;
            continue;
        }

        fwrite(STDERR, 'Unbekannte Option: ' . $argument . PHP_EOL);
        exit(1);
    }

    return $options;
}

function channelsForOption(string $channel): array
{
    if ($channel === 'all') {
        return [NotificationRepository::CHANNEL_EMAIL, NotificationRepository::CHANNEL_TELEGRAM];
    }

    return [$channel];
}

function channelEnabled(string $channel, MailService $mailer, TelegramService $telegram): bool
{
    return $channel === NotificationRepository::CHANNEL_TELEGRAM
        ? $telegram->isEnabled()
        : $mailer->isEnabled();
}

function ensureChannelConfigured(string $channel, MailService $mailer, TelegramService $telegram): void
{
    if ($channel === NotificationRepository::CHANNEL_TELEGRAM) {
        $telegram->ensureConfigured();
        return;
    }

    $mailer->ensureConfigured();
}

function sendChannelReminder(
    string $channel,
    array $user,
    array $candidates,
    string $today,
    MailService $mailer,
    TelegramService $telegram
): void {
    if ($channel === NotificationRepository::CHANNEL_TELEGRAM) {
        $telegram->sendMaintenanceReminder($user, $candidates, $today);
        return;
    }

    $mailer->sendMaintenanceReminder($user, $candidates, $today);
}

function validTargetForChannel(string $channel, array $user): bool
{
    if ($channel === NotificationRepository::CHANNEL_TELEGRAM) {
        return preg_match('/^-?\d{5,20}$/', trim((string) ($user['telegram_chat_id'] ?? ''))) === 1;
    }

    return filter_var((string) ($user['email'] ?? ''), FILTER_VALIDATE_EMAIL) !== false;
}

function channelLabel(string $channel): string
{
    return $channel === NotificationRepository::CHANNEL_TELEGRAM ? 'Telegram' : 'E-Mail';
}

function acquireChannelLock(string $lockName): bool
{
    $statement = Database::connection()->prepare('SELECT GET_LOCK(:lock_name, 0)');
    $statement->execute(['lock_name' => $lockName]);

    return (int) $statement->fetchColumn() === 1;
}

function releaseChannelLock(string $lockName): void
{
    $statement = Database::connection()->prepare('SELECT RELEASE_LOCK(:lock_name)');
    $statement->execute(['lock_name' => $lockName]);
}

function isValidDate(string $date): bool
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    return $parsed instanceof DateTimeImmutable && $parsed->format('Y-m-d') === $date;
}

function userLabel(array $user): string
{
    $name = trim((string) ($user['display_name'] ?? ''));
    $email = (string) ($user['email'] ?? '');

    if ($name === '') {
        return $email !== '' ? $email : 'Benutzer #' . (int) ($user['id'] ?? 0);
    }

    if ($email === '') {
        return $name;
    }

    return $name . ' <' . $email . '>';
}

function usage(): string
{
    return <<<TXT
OpenHausakte Wartungserinnerungen

Usage:
  php app/bin/send-maintenance-reminders.php [--dry-run] [--date=YYYY-MM-DD] [--user-id=ID] [--limit=N] [--channel=all|email|telegram]

Optionen:
  --dry-run        Zeigt Kandidaten ohne Versand und ohne notification_log-Writes.
  --date=...      Pruefdatum, Standard ist heute.
  --user-id=...   Optional nur einen Benutzer pruefen.
  --limit=...     Optional maximale Anzahl neuer Einzel-Erinnerungen ueber alle Kanaele.
  --channel=...   all, email oder telegram. Standard ist all.

TXT;
}
