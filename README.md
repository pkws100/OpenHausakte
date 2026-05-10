# OpenHausakte

OpenHausakte ist ein Mobile-First, self-hosted MVP zur Dokumentation von Gebaeuden, Raeumen, Geraeten, Dokumenten und Wartungshistorien.

Der Fokus liegt auf einer kleinen, stabilen lokalen Installation per Docker. Keine Cloud-Pflicht, kein ERP, keine allgemeine Hausverwaltungsplattform.

## Funktionsumfang

Der aktuelle MVP-Stand umfasst:

- Login/Logout, Passwortaenderung, geschuetzte Routen und CSRF-Schutz
- einfache Admin-Benutzerverwaltung mit globalen Rollen und Objektzuweisungen
- Objekt-, Raum- und Geraeteverwaltung mit Archivierung
- Objekt-Thumbnails mit geschuetzter Auslieferung und Bildnormalisierung
- Raumfotos, Geraete-Hauptfotos und Typenschildfotos mit geschuetzter Auslieferung und Bildnormalisierung
- Raum- und Geraete-Dokumente mit sicherem Upload, Bildnormalisierung, Download und Archivierung
- Geraete-Timeline, Wartungsregeln, Wartung-erledigen-Workflow und Dashboard-Faelligkeiten
- automatische Timeline-Ereignisse fuer Geraeteanlage, Geraeteaenderungen, Dokumentuploads und Wartungen
- geschuetzte QR-Codes fuer Raeume und Geraete mit Druckansicht
- einfache globale Suche fuer aktive Objekte, Raeume und Geraete
- druckbare HTML-Akten fuer Geraete, Raeume und Objekte; PDF-Dateien koennen ueber die Browserfunktion "Als PDF speichern" erzeugt werden
- geschuetzter ZIP-Export fuer einzelne Objektakten
- PWA-Minimum mit Manifest, Icons, Service Worker und Offline-Hinweisseite ohne Offline-Datensynchronisierung
- manuelles Backup/Restore, isolierter Restore-Test und Deployment-Checkliste

Noch nicht umgesetzt sind unter anderem ein optionaler serverseitiger PDF-Export, echte Offline-Erfassung mit spaeterer Synchronisierung, Push-Benachrichtigungen und externe Integrationen. Fuer `v0.1.0-mvp` ist der serverseitige PDF-Export kein Blocker; die MVP-Exportloesung besteht aus HTML-Druckakten, Browserfunktion "Als PDF speichern" und Objekt-ZIP-Export. Offene Punkte sind in `TASKS.md` und `PROJECT_STATUS.md` dokumentiert.

## Stack

- PHP 8.3 mit PHP-FPM
- Nginx
- MariaDB 10.11
- Docker Compose
- Composer
- Mobile-First CSS und Vanilla JavaScript

## Lokale Installation

Voraussetzungen:

- Docker
- Docker Compose

Start:

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php app/bin/migrate.php
docker compose exec app php app/bin/seed.php
```

Die Weboberflaeche ist danach standardmaessig erreichbar unter:

```text
http://localhost:8080
```

Danach kann der initiale Admin aus `.env` verwendet werden:

```text
E-Mail: admin@example.local
Passwort: change_admin_password
```

Bitte diese Werte vor einem echten Betrieb in `.env` aendern.

Nach dem Login koennen Admins unter `Benutzer` weitere Konten anlegen, globale Rollen vergeben und Objektzugriffe pflegen. Es gibt keine oeffentliche Registrierung und keinen E-Mail-Passwortreset.

## Konfiguration

Wichtige Werte liegen in `.env`.

```env
APP_PORT=8080
APP_URL=http://localhost:8080
APP_VERSION=0.1.0-pl1-rc1
APP_BUILD=release-candidate
SESSION_COOKIE_SECURE=false
DB_DATABASE=openhausakte
DB_USERNAME=openhausakte
DB_PASSWORD=change_me
DB_ROOT_PASSWORD=change_root_me
ADMIN_EMAIL=admin@example.local
ADMIN_PASSWORD=change_admin_password
UPLOAD_MAX_MB=20
```

`.env` darf nicht versioniert werden. Als Vorlage dient `.env.example`.
`APP_VERSION` und `APP_BUILD` koennen pro Deployment gesetzt werden, damit lokale und VPS-Staende in der Fusszeile unterscheidbar sind.
`APP_URL` ist die kanonische Adresse der Installation und wird fuer QR-Code-Ziele verwendet. Lokal passt z. B. `http://localhost:8080`; bei lokaler Entwicklung auf Port `8081` entsprechend `http://localhost:8081`.

## Persistenz

Docker-Volumes speichern:

- MariaDB-Daten
- Uploads, Exporte, Cache und Logs unter `app/storage`

## Backup und Restore

OpenHausakte bringt einfache manuelle Scripts fuer Docker-Compose-Installationen mit. Sie sichern die MariaDB-Datenbank, `app/storage` und nicht-sensitive Projektkonfiguration in ein Zeitstempel-Verzeichnis unter `backups/`.

Backup erstellen:

```bash
bash scripts/backup.sh
```

Das Script erzeugt z. B.:

```text
backups/openhausakte-YYYYmmdd-HHMMSS/
backups/openhausakte-YYYYmmdd-HHMMSS.tar.gz
```

Restore zuerst gefahrlos pruefen:

```bash
bash scripts/restore.sh --dry-run backups/openhausakte-YYYYmmdd-HHMMSS.tar.gz
```

Restore ausfuehren:

```bash
bash scripts/restore.sh --yes backups/openhausakte-YYYYmmdd-HHMMSS.tar.gz
```

Restore in isolierter Testumgebung pruefen:

```bash
bash scripts/test-restore.sh backups/openhausakte-YYYYmmdd-HHMMSS.tar.gz
```

Der Test nutzt ein eigenes Docker-Compose-Projekt mit separaten Volumes und standardmaessig Port `18081`. Falls der Port belegt ist:

```bash
TEST_APP_PORT=18082 bash scripts/test-restore.sh backups/openhausakte-YYYYmmdd-HHMMSS.tar.gz
```

Mit `--keep` bleiben die Testcontainer zur manuellen Pruefung stehen. Fuer eine vollstaendige Sichtbarkeitspruefung sollte das Backup mindestens ein aktives Objekt, einen Raum, ein Geraet und ein Dokument enthalten.

Wichtig:

- `.env` wird bewusst nicht mitgesichert, weil dort Secrets stehen. Diese Datei separat sicher verwahren.
- Waehrend Backup und Restore keine Uploads oder schreibenden Aktionen in der App ausfuehren.
- Restore ist destruktiv: Datenbank und `app/storage` werden durch den Stand aus dem Backup ersetzt.

## Produktivbetrieb

Fuer einen oeffentlichen Betrieb:

- HTTPS ueber Reverse Proxy nutzen
- `APP_URL` auf die oeffentliche HTTPS-Adresse setzen, z. B. `https://hausakte.example.de`
- `APP_ENV=prod`, `APP_DEBUG=false` und bei HTTPS `SESSION_COOKIE_SECURE=true` setzen
- starke Secrets in `.env` verwenden
- Datenbank nicht oeffentlich exponieren
- Uploadlimit auch im Reverse Proxy beachten
- Reverse Proxy sollte `X-Forwarded-Proto` und `X-Forwarded-Host` setzen; QR-Codes verwenden trotzdem vorrangig `APP_URL`

Eine kompakte Release- und Deployment-Checkliste liegt unter `docs/DEPLOYMENT_CHECKLIST.md`.
Der Ablauf fuer den kontrollierten Produktiv-Pilot auf einem echten HTTPS-Docker-Host liegt unter `docs/PRODUCTIVE_PILOT_RUNBOOK.md`.

Release-Notizen fuer den aktuellen Kandidatenstand liegen unter `docs/RELEASE_NOTES.md`.

## Entwicklungsstand

Der aktuelle Arbeitsstand wird in `PROJECT_STATUS.md` gepflegt. Offene Aufgaben stehen in `TASKS.md`.
