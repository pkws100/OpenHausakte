<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use OpenHausakte\Core\Logger;
use OpenHausakte\Repositories\NotificationRepository;
use OpenHausakte\Services\MailService;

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
$dryRun = (bool) $options['dry_run'];
$mailEnabled = $mailer->isEnabled();
$limit = $options['limit'];
$remaining = $limit;
$totalCandidates = 0;
$totalSent = 0;
$hadError = false;

echo 'OpenHausakte Wartungserinnerungen fuer ' . $today . PHP_EOL;
echo 'Modus: ' . ($dryRun ? 'Dry-Run' : ($mailEnabled ? 'SMTP-Versand' : 'MAIL_ENABLED=false, nur Log/Ausgabe')) . PHP_EOL;

try {
    if (!$dryRun && $mailEnabled) {
        $mailer->ensureConfigured();
    }

    $users = $notifications->maintenanceEmailUsers($options['user_id']);
    if ($users === []) {
        echo "Keine aktiven Benutzer mit aktivierten E-Mail-Erinnerungen gefunden.\n";
        exit(0);
    }

    foreach ($users as $user) {
        if ($remaining !== null && $remaining <= 0) {
            break;
        }

        $email = (string) ($user['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo sprintf(
                "- %s: uebersprungen, keine gueltige E-Mail-Adresse.\n",
                userLabel($user)
            );
            continue;
        }

        $userLimit = $remaining;
        $candidates = $notifications->reminderCandidatesForUser($user, $today, $userLimit);
        $alreadySent = $notifications->sentCountForUserWindow($user, $today);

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

        if ($dryRun || !$mailEnabled) {
            continue;
        }

        try {
            $mailer->sendMaintenanceReminder($user, $candidates, $today);
            $logged = $notifications->logSent((int) $user['id'], $candidates);
            $totalSent += $logged;
            echo sprintf("  Versand ok, Logeintraege: %d\n", $logged);
        } catch (Throwable $throwable) {
            $hadError = true;
            $notifications->logFailed((int) $user['id'], $candidates, $throwable->getMessage());
            Logger::exception($throwable);
            fwrite(STDERR, sprintf("  Versand fehlgeschlagen fuer %s: %s\n", userLabel($user), $throwable->getMessage()));
        }
    }

    if (!$dryRun && !$mailEnabled) {
        Logger::info('maintenance reminder mail disabled', [
            'date' => $today,
            'candidate_count' => $totalCandidates,
        ]);
    }
} catch (Throwable $throwable) {
    Logger::exception($throwable);
    fwrite(STDERR, 'Fehler: ' . $throwable->getMessage() . PHP_EOL);
    exit(1);
}

echo sprintf(
    "Fertig. Kandidaten: %d, versendete Logeintraege: %d\n",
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

        fwrite(STDERR, 'Unbekannte Option: ' . $argument . PHP_EOL);
        exit(1);
    }

    return $options;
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
        return $email;
    }

    return $name . ' <' . $email . '>';
}

function usage(): string
{
    return <<<TXT
OpenHausakte Wartungserinnerungen

Usage:
  php app/bin/send-maintenance-reminders.php [--dry-run] [--date=YYYY-MM-DD] [--user-id=ID] [--limit=N]

Optionen:
  --dry-run        Zeigt Kandidaten ohne E-Mail-Versand und ohne notification_log-Writes.
  --date=...      Pruefdatum, Standard ist heute.
  --user-id=...   Optional nur einen Benutzer pruefen.
  --limit=...     Optional maximale Anzahl neuer Einzel-Erinnerungen.

TXT;
}
