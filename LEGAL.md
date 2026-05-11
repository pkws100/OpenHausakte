# LEGAL.md – Impressum und Datenschutz

OpenHausakte ist ein Open-Source-Projekt fuer self-hosted Installationen. Das Projekt stellt technische Grundlagen fuer Impressum und Datenschutz bereit, betreibt aber keine einzelne Installation fuer Dritte.

Betreiber einer OpenHausakte-Instanz sind selbst verantwortlich fuer:

- vollstaendige und richtige Impressumsangaben
- passende Datenschutzinformationen fuer den konkreten Einsatzfall
- sichere Konfiguration von `APP_URL`, HTTPS, Sessions, SMTP und Reverse Proxy
- Benutzerkonten, Rollen, Objektberechtigungen und Zugriffsschutz
- Backups, Restore-Tests und sichere Aufbewahrung von `.env`
- rechtskonformen Betrieb in ihrem privaten, betrieblichen oder kundenbezogenen Kontext

Die mitgelieferten Seiten `/impressum` und `/datenschutz` sind technische Platzhalter und Vorlagen. Sie sind keine Rechtsberatung, nicht rechtlich geprueft und bieten keine Garantie, dass sie fuer jeden Einsatzfall ausreichen.

Vor produktivem oder oeffentlichem Betrieb sollten Betreiber mindestens:

- `LEGAL_OPERATOR_*` und `LEGAL_PRIVACY_*` in `.env` setzen
- die Inhalte von `/impressum` und `/datenschutz` fachlich und rechtlich pruefen
- `APP_ENV=prod`, `APP_DEBUG=false`, eine korrekte oeffentliche `APP_URL` und HTTPS verwenden
- `SESSION_COOKIE_SECURE=true` setzen, wenn die Installation per HTTPS erreichbar ist
- SMTP nur mit korrekten Zugangsdaten und gewolltem Versand aktivieren
- Backups und Restore-Tests regelmaessig durchfuehren
- Benutzerrechte und Objektfreigaben nach Importen oder Benutzerwechseln pruefen

OpenHausakte fuehrt keine Tracking- oder Marketing-Cookies ein. Die App nutzt technisch notwendige Session- und Sicherheitsmechanismen fuer Login, CSRF-Schutz und geschuetzte Bereiche. Deshalb enthaelt das Projekt keinen Cookie-Banner.
