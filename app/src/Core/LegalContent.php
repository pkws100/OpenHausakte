<?php

declare(strict_types=1);

namespace OpenHausakte\Core;

final class LegalContent
{
    /**
     * @return array{enabled: bool, fields: array<int, array{label: string, value: string}>, has_operator_details: bool}
     */
    public static function imprint(): array
    {
        $fields = [
            ['label' => 'Name / Betreiber', 'value' => self::value('LEGAL_OPERATOR_NAME')],
            ['label' => 'Rechtsform', 'value' => self::value('LEGAL_OPERATOR_LEGAL_FORM')],
            ['label' => 'Anschrift', 'value' => self::value('LEGAL_OPERATOR_ADDRESS')],
            ['label' => 'E-Mail', 'value' => self::value('LEGAL_OPERATOR_EMAIL')],
            ['label' => 'Telefon', 'value' => self::value('LEGAL_OPERATOR_PHONE')],
            ['label' => 'Vertreten durch', 'value' => self::value('LEGAL_OPERATOR_REPRESENTED_BY')],
            ['label' => 'Register / Registernummer', 'value' => self::value('LEGAL_OPERATOR_REGISTER')],
            ['label' => 'Umsatzsteuer-ID', 'value' => self::value('LEGAL_OPERATOR_VAT_ID')],
            ['label' => 'Verantwortlich fuer Inhalte', 'value' => self::value('LEGAL_RESPONSIBLE_CONTENT')],
        ];

        return [
            'enabled' => Env::bool('LEGAL_IMPRINT_ENABLED', true),
            'fields' => $fields,
            'has_operator_details' => self::hasValues($fields),
        ];
    }

    /**
     * @return array{contact: string, email: string, has_contact: bool, categories: array<int, string>}
     */
    public static function privacy(): array
    {
        $contact = self::value('LEGAL_PRIVACY_CONTACT');
        $email = self::value('LEGAL_PRIVACY_EMAIL');

        return [
            'contact' => $contact,
            'email' => $email,
            'has_contact' => $contact !== '' || $email !== '',
            'categories' => [
                'Benutzerkonten mit E-Mail-Adresse, Anzeigename, Rolle, Aktivstatus und Einstellungen.',
                'Login- und Sessiondaten fuer Anmeldung, CSRF-Schutz und geschuetzte Bereiche.',
                'Rollen und Objektberechtigungen fuer Zugriff auf Objekte, Raeume, Geraete und Dokumente.',
                'Objekte, Raeume, Geraete, Stammdaten, QR-Tokens und technische Lebensakten.',
                'Dokumente, Bilder, Belege und Uploads, die Betreiber oder Benutzer in der Instanz speichern.',
                'Wartungsdaten, Wartungsregeln, erledigte Wartungen und Ereignisse in der Timeline.',
                'E-Mail- und SMTP-Funktionen fuer Test-E-Mails sowie Wartungsbenachrichtigungen, sofern aktiviert.',
                'Backups und Restore-Archive, die Datenbank und Storage-Inhalte enthalten koennen.',
                'Server-Logs, Container-Logs und Reverse-Proxy-Logs, soweit sie beim Betreiber vorhanden sind.',
            ],
        ];
    }

    /**
     * @param array<int, array{label: string, value: string}> $fields
     */
    private static function hasValues(array $fields): bool
    {
        foreach ($fields as $field) {
            if ($field['value'] !== '') {
                return true;
            }
        }

        return false;
    }

    private static function value(string $key): string
    {
        return trim((string) Env::get($key, ''));
    }
}
