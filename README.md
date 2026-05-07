# OpenHausakte

OpenHausakte ist ein Mobile-First, self-hosted MVP zur Dokumentation von Gebaeuden, Raeumen, Geraeten, Dokumenten und Wartungshistorien.

Der Fokus liegt auf einer kleinen, stabilen lokalen Installation per Docker. Keine Cloud-Pflicht, kein ERP, keine allgemeine Hausverwaltungsplattform.

## Stack

- PHP 8.3 mit PHP-FPM
- Nginx
- MariaDB 10.11
- Docker Compose
- Composer
- Mobile-First CSS und spaeter Vanilla JavaScript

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

## Konfiguration

Wichtige Werte liegen in `.env`.

```env
APP_PORT=8080
APP_VERSION=0.1.0-dev
APP_BUILD=local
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

## Persistenz

Docker-Volumes speichern:

- MariaDB-Daten
- Uploads, Exporte, Cache und Logs unter `app/storage`

## Backup-Hinweis

Beispiel fuer ein Datenbankbackup:

```bash
docker compose exec db mariadb-dump -u openhausakte -p openhausakte > backup.sql
```

Beispiel fuer ein Storage-Backup:

```bash
tar -czf openhausakte-storage-backup.tar.gz ./app/storage
```

## Produktivbetrieb

Fuer einen oeffentlichen Betrieb:

- HTTPS ueber Reverse Proxy nutzen
- `APP_URL` korrekt setzen
- starke Secrets in `.env` verwenden
- Datenbank nicht oeffentlich exponieren
- Uploadlimit auch im Reverse Proxy beachten

## Entwicklungsstand

Der aktuelle Arbeitsstand wird in `PROJECT_STATUS.md` gepflegt. Offene Aufgaben stehen in `TASKS.md`.
