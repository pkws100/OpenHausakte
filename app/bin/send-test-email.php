<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use OpenHausakte\Core\Logger;
use OpenHausakte\Services\MailService;

$options = parseOptions($argv);

if ($options['help']) {
    echo usage();
    exit(0);
}

if ($options['to'] === null || !filter_var($options['to'], FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Bitte eine gueltige Empfaengeradresse mit --to=mail@example.tld angeben.\n");
    exit(1);
}

$mailer = new MailService();

if (!$mailer->isEnabled()) {
    fwrite(STDERR, "SMTP-Test nicht gesendet: MAIL_ENABLED ist aktuell auf false gesetzt.\n");
    exit(1);
}

try {
    $mailer->sendTestEmail($options['to'], $options['name'] ?? '');
} catch (\Throwable $throwable) {
    Logger::exception($throwable);
    fwrite(STDERR, 'SMTP-Test fehlgeschlagen: ' . $throwable->getMessage() . PHP_EOL);
    exit(1);
}

echo 'SMTP-Test-E-Mail wurde an ' . $options['to'] . " gesendet.\n";
exit(0);

function parseOptions(array $argv): array
{
    $options = [
        'to' => null,
        'name' => null,
        'help' => false,
    ];

    foreach (array_slice($argv, 1) as $argument) {
        if ($argument === '--help' || $argument === '-h') {
            $options['help'] = true;
            continue;
        }

        if (str_starts_with($argument, '--to=')) {
            $options['to'] = substr($argument, 5);
            continue;
        }

        if (str_starts_with($argument, '--name=')) {
            $options['name'] = substr($argument, 7);
            continue;
        }

        fwrite(STDERR, 'Unbekannte Option: ' . $argument . PHP_EOL);
        exit(1);
    }

    return $options;
}

function usage(): string
{
    return <<<TXT
OpenHausakte SMTP-Test

Usage:
  php app/bin/send-test-email.php --to=mail@example.tld [--name="Name"]

Optionen:
  --to=...      Empfaengeradresse fuer die Test-E-Mail.
  --name=...    Optionaler Anzeigename des Empfaengers.

Voraussetzung:
  MAIL_ENABLED=true und gueltige MAIL_*-SMTP-Werte in .env.

TXT;
}
