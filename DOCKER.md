# DOCKER.md – Container-Architektur OpenHausakte

## Ziel

OpenHausakte muss per Docker Compose reproduzierbar gestartet werden können.

## Dienste

### web

Nginx oder Apache.

Bevorzugt:

- Nginx
- Port 8080 lokal auf Container-Port 80
- leitet PHP an `php-fpm` weiter

### app

PHP-FPM Container.

Empfohlen:

- PHP 8.3 oder aktuelle stabile PHP-8-Version
- Composer
- benötigte Extensions:
  - pdo_mysql
  - bcmath
  - curl
  - mbstring
  - intl optional
  - gd
  - exif
  - zip
  - fileinfo
  - session
  - opcache

### db

MariaDB.

Empfohlen:

- MariaDB 10.11 LTS oder kompatibel
- eigenes Volume für Daten
- nicht öffentlich exponieren

### scheduler

Optionaler Reminder-Container fuer Wartungsbenachrichtigungen.

- nutzt dasselbe PHP-Image wie `app`
- wird nur ueber das Compose-Profil `scheduler` gestartet
- fuehrt regelmaessig `php app/bin/send-maintenance-reminders.php` aus
- Intervall ueber `REMINDER_SCHEDULER_INTERVAL_SECONDS` steuerbar
- validiert das Intervall auf mindestens 60 Sekunden und versucht nach fehlgeschlagenen Laeufen nach 300 Sekunden erneut

### pkws-connect

Optionaler Monitoring-Dienst mit eigenem Compose-Overlay und Profil. Das lokal bereitgestellte Image läuft mit UID `10001`, einem privaten Zustandsverzeichnis und dem technischen App-Check im internen Docker-Netz. Einrichtung und Freigabe stehen in [PK-WS Connect](docs/PKWS_CONNECT.md).

## Docker Compose Zielstruktur

Beispiel-Ziel:

```yaml
services:
  web:
    image: nginx:alpine
    ports:
      - "${APP_PORT:-8080}:80"
    volumes:
      - ./app:/var/www/html
      - ./docker/nginx/default.conf:/etc/nginx/conf.d/default.conf:ro
    depends_on:
      - app

  app:
    build:
      context: ./docker/php
    volumes:
      - ./app:/var/www/html
      - app_storage:/var/www/html/storage
    env_file:
      - .env
    depends_on:
      - db

  db:
    image: mariadb:10.11
    environment:
      MYSQL_DATABASE: ${DB_DATABASE:-openhausakte}
      MYSQL_USER: ${DB_USERNAME:-openhausakte}
      MYSQL_PASSWORD: ${DB_PASSWORD:-openhausakte}
      MYSQL_ROOT_PASSWORD: ${DB_ROOT_PASSWORD:-rootpassword}
    volumes:
      - db_data:/var/lib/mysql

volumes:
  db_data:
  app_storage:
```

Codex soll die finale Datei selbst erzeugen und auf Funktionsfähigkeit prüfen.

## .env.example

Muss enthalten:

```env
APP_NAME=OpenHausakte
APP_ENV=dev
APP_DEBUG=true
APP_URL=http://localhost:8080
APP_PORT=8080
APP_VERSION=0.1.0-pl1-rc1
APP_BUILD=release-candidate
APP_TIMEZONE=Europe/Berlin
SESSION_COOKIE_SECURE=false

DB_HOST=db
DB_PORT=3306
DB_DATABASE=openhausakte
DB_USERNAME=openhausakte
DB_PASSWORD=change_me
DB_ROOT_PASSWORD=change_root_me

ADMIN_EMAIL=admin@example.local
ADMIN_PASSWORD=change_admin_password

MAIL_ENABLED=false
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM=openhausakte@example.local
MAIL_FROM_NAME=OpenHausakte
MAIL_ENCRYPTION=tls
MAIL_TIMEOUT_SECONDS=10

TELEGRAM_ENABLED=false
TELEGRAM_BOT_TOKEN=
TELEGRAM_TIMEOUT_SECONDS=10

WEB_PUSH_ENABLED=false
WEB_PUSH_VAPID_PUBLIC_KEY=
WEB_PUSH_VAPID_PRIVATE_KEY=
WEB_PUSH_SUBJECT=
WEB_PUSH_TIMEOUT_SECONDS=10

REMINDER_SCHEDULER_INTERVAL_SECONDS=86400

LEGAL_IMPRINT_ENABLED=true
LEGAL_OPERATOR_NAME=
LEGAL_OPERATOR_LEGAL_FORM=
LEGAL_OPERATOR_ADDRESS=
LEGAL_OPERATOR_EMAIL=
LEGAL_OPERATOR_PHONE=
LEGAL_OPERATOR_REPRESENTED_BY=
LEGAL_OPERATOR_REGISTER=
LEGAL_OPERATOR_VAT_ID=
LEGAL_RESPONSIBLE_CONTENT=
LEGAL_PRIVACY_CONTACT=
LEGAL_PRIVACY_EMAIL=
```

## Startbefehle

README muss enthalten:

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php app/bin/migrate.php
docker compose exec app php app/bin/seed.php
```

Oder, wenn Composer bereits im Build läuft, entsprechend angepasst.

## Persistenz

Persistente Daten:

- MariaDB-Daten
- Uploads/Dokumente
- optional Logs

## Backup und Restore

Die MVP-Grundlage nutzt manuelle Scripts, keine Cloud-Sicherung, kein S3 und keinen Cronjob.

Backup erstellen:

```bash
bash scripts/backup.sh
```

Das Backup enthaelt:

- `database.sql` aus dem MariaDB-Container
- `storage.tar.gz` mit `app/storage`
- nicht-sensitive Konfigurationsdateien wie `.env.example`, `docker-compose.yml`, `docker/`, `VERSION`, `composer.json` und `composer.lock`
- `manifest.txt` mit Zeitstempel, Git-Hash und Hinweisen

`.env` wird bewusst nicht mitgesichert, weil dort Secrets stehen. Betreiber muessen `.env` separat sicher verwahren.

Restore zuerst pruefen:

```bash
bash scripts/restore.sh --dry-run backups/openhausakte-YYYYmmdd-HHMMSS.tar.gz
```

Restore ausfuehren:

```bash
bash scripts/restore.sh --yes backups/openhausakte-YYYYmmdd-HHMMSS.tar.gz
```

Restore-Test in isolierter Umgebung:

```bash
bash scripts/test-restore.sh backups/openhausakte-YYYYmmdd-HHMMSS.tar.gz
```

## Browser-Push

Browser-Push fuer Wartungserinnerungen ist optional und standardmaessig deaktiviert. Vor Aktivierung:

```bash
docker compose exec app php app/bin/generate-vapid-keys.php
```

Die ausgegebenen VAPID-Werte in `.env` uebernehmen, `WEB_PUSH_SUBJECT` als `mailto:admin@example.de` oder HTTPS-URL setzen und danach `WEB_PUSH_ENABLED=true` aktivieren. Browser-Push ist optional, standardmaessig deaktiviert und keine Voraussetzung fuer die MVP-Abnahme. Im Produktivbetrieb muss `APP_URL` auf die oeffentliche HTTPS-Adresse zeigen; lokale `localhost`-Tests sind fuer Browser-Smokes erlaubt. Der optionale Scheduler kann danach wie bisher per Compose-Profil `scheduler` die Kanaele E-Mail, Telegram und Browser-Push verarbeiten.

Der Test startet ein separates Compose-Projekt `openhausakte_restore_test` mit eigenen Volumes und standardmaessig `APP_PORT=18081`, spielt das Backup dort ein und prueft Datenbank, Storage, Login und zentrale Detailseiten. Bei belegtem Port:

```bash
TEST_APP_PORT=18082 bash scripts/test-restore.sh backups/openhausakte-YYYYmmdd-HHMMSS.tar.gz
```

Mit `--keep` bleiben Testcontainer und Testvolumes zur manuellen Kontrolle erhalten. Ohne `--keep` werden sie am Ende mit `docker compose -p openhausakte_restore_test down -v` entfernt.

Der Restore ist destruktiv und ersetzt Datenbank sowie `app/storage` durch den Backup-Stand. Waehrend Backup und Restore sollen keine Uploads oder schreibenden Aktionen in der App laufen.

## Reverse Proxy

MVP muss lokal laufen. Für Produktivbetrieb hinter Reverse Proxy dokumentieren:

- HTTPS erforderlich
- `APP_ENV=prod`, `APP_DEBUG=false` und bei HTTPS `SESSION_COOKIE_SECURE=true` setzen
- `APP_URL` korrekt auf die oeffentliche HTTPS-Adresse setzen, z. B. `https://hausakte.example.de`
- Betreiberangaben fuer `/impressum` und `/datenschutz` ueber `LEGAL_*` in `.env` setzen und vor oeffentlichem Betrieb fachlich/rechtlich pruefen; die mitgelieferten Texte sind Vorlagen, keine Rechtsberatung.
- Fuer optionale Telegram-Erinnerungen `TELEGRAM_BOT_TOKEN` nur in `.env` speichern, `TELEGRAM_ENABLED=true` setzen und in den Benutzer-Einstellungen Chat-IDs pflegen.
- Fuer automatische Wartungserinnerungen optional `COMPOSE_PROFILES=scheduler` setzen; ohne Profil startet kein Reminder-Container und der CLI-Lauf bleibt manuell.
- QR-Codes verwenden `APP_URL` als kanonische Zielbasis; nach Domainwechsel muessen gedruckte QR-Etiketten neu erzeugt werden
- Reverse Proxy sollte `X-Forwarded-Proto` und `X-Forwarded-Host` setzen; die gebuendelte Nginx-Konfiguration reicht eingehende Forwarded-Header an PHP weiter. Produktiv bleiben `APP_URL` und `SESSION_COOKIE_SECURE=true` Pflicht.
- Uploadlimit im Reverse Proxy auf mindestens 50 MB setzen. Die App akzeptiert maximal 20 MB je Datei; Geraeteformulare koennen Hauptfoto und Typenschildfoto gemeinsam senden.
- Datenbank nicht exponieren

## Release- und Deployment-Checkliste

Eine Schritt-fuer-Schritt-Checkliste fuer Erstinstallation, Updates, Backup, Restore-Test, Healthchecks und Smoke-Tests liegt unter:

```text
docs/DEPLOYMENT_CHECKLIST.md
```

Release-Notizen fuer den aktuellen Kandidatenstand liegen unter:

```text
docs/RELEASE_NOTES.md
```

## IONOS-Deployment per Script

Fuer den aktuellen IONOS-/Juno-Zielhost ersetzt `scripts/deploy-ionos.sh` den frueheren langen `rsync && ssh`-Einzeiler:

```bash
bash scripts/deploy-ionos.sh
```

Das Script erwartet standardmaessig den SSH-Host `ionos-vps` und den Zielpfad `/srv/docker/sites/openhausakte`. Abweichungen koennen vor dem Aufruf gesetzt werden:

```bash
OPENHAUSAKTE_DEPLOY_HOST=ionos-vps \
OPENHAUSAKTE_DEPLOY_ROOT=/srv/docker/sites/openhausakte \
bash scripts/deploy-ionos.sh
```

Der Ablauf sichert vor dem Transfer `.env`, `compose.yml` und den Server-Code, synchronisiert den lokalen Stand ohne `.env`, Root-`vendor`, `node_modules` und `app/storage`, setzt `APP_BUILD` auf den lokalen Git-Hash, baut die Container, fuehrt Composer/Migration/Lint/Healthcheck aus und prueft zentrale HTTPS-Routen. Oeffentliche PWA-App-Shell-Assets wie `/service-worker.js`, `/offline.html`, Icons und `/assets/vendor/chart.umd.min.js` werden nach dem Deployment ebenfalls gegen `APP_URL` geprueft. Der `web`-Container wird nach dem Build gezielt mit `--force-recreate` neu erstellt, damit Nginx-Routen wie die exakte `/storage/overview`-Ausnahme nicht mit alter Container-Konfiguration weiterlaufen.

Das Script bricht bei einem schmutzigen lokalen Git-Stand ab. Nur fuer bewusste Notfaelle kann `OPENHAUSAKTE_DEPLOY_ALLOW_DIRTY=1` gesetzt werden.

## Lokales Qualitaets-Gate

Vor einem Rollout auf einen VPS oder firmeneigenen Docker-Host sollte lokal ausgefuehrt werden:

```bash
bash scripts/test-local-quality.sh
```

Das Gate nutzt den lokalen Docker-Stack, fuehrt Migrationen zweimal aus, prueft `composer lint`, `composer test`, JavaScript-Syntax, Backup-/Restore-Script-Syntax, den PWA-App-Shell-Smoke, einen HTTP-/CSRF-Smoke mit temporaeren Testdaten und `git diff --check`. Externe Zustellung fuer SMTP, Telegram und Browser-Push wird dabei nicht erzwungen; Telegram und Browser-Push sind optionale Zusatzkanaele und bleiben separate Zielhost-Smokes mit echten Betreiber-Secrets.

## Healthcheck optional

Später sinnvoll:

- Web-Healthcheck
- DB-Healthcheck
- App-Healthcheck

Nicht zwingend für MVP.
