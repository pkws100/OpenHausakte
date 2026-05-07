# PROJECT_STATUS.md – Arbeitsstand OpenHausakte

Diese Datei muss von Codex während der Entwicklung fortlaufend gepflegt werden.

## Aktueller Status

OpenHausakte wird als kleines, stabiles, Mobile-First, self-hosted MVP gebaut. Ziel ist eine lokale Docker-Webanwendung fuer Gebaeude, Raeume, Geraete, Dokumente und Wartungshistorien. Der Scope bleibt bewusst begrenzt: keine ERP-Funktionen, keine Cloud-SaaS-Plattform, keine KI/OCR-Funktionen und keine externen SaaS-Abhaengigkeiten im MVP.

Das Docker-Grundgeruest, die Projektstruktur, die Datenbankverbindung, idempotente Migrationen, Admin-Seed, Grundrouting mit Controller-Basis, Fehlerseiten, Logging sowie Login/Logout und Passwortaenderung mit CSRF-Schutz sind umgesetzt und getestet. Die fachlichen CRUD-Flows, Uploads, Wartungen, Timeline, Suche, QR-Links und PDF-Export sind noch offen.

## Letzte Änderung

2026-05-07 19:20 Europe/Berlin: Migrationen, Admin-Seed, Login/Logout, CSRF-Schutz und geschuetztes Dashboard ergaenzt. Migrationen, Seed und Login-Flow wurden im laufenden Docker-Setup getestet.

2026-05-07 19:24 Europe/Berlin: Git-Repository initialisiert und aktueller MVP-Grundstand als Commit `1b81569` eingecheckt. `.env` und generierte Vendor-Dateien bleiben durch `.gitignore` ausgeschlossen.

2026-05-07 19:32 Europe/Berlin: Grundsystem um kleine App-/Router-/Controller-Struktur, zentrale Fehlerbehandlung, 500-Fehlerseite und JSONL-Logging nach `app/storage/logs/app.log` erweitert.

2026-05-07 19:58 Europe/Berlin: Passwortaenderung fuer eingeloggte Benutzer mit CSRF-Schutz, aktueller Passwortpruefung, Mindestlaenge und `password_hash()` umgesetzt.

## Erledigt

- [x] Projektidee definiert
- [x] MVP-Grenzen festgelegt
- [x] Zielstack definiert
- [x] Datenmodell grob definiert
- [x] UI-Flows definiert
- [x] Security-Anforderungen definiert
- [x] Docker-Zielbild definiert
- [x] Abnahmekriterien definiert
- [x] Projektstruktur erzeugt
- [x] Docker-Grundgeruest erstellt
- [x] `.env.example` erstellt
- [x] Composer initialisiert
- [x] minimale Startseite erstellt
- [x] Docker-Start lokal getestet
- [x] Datenbankverbindung implementiert
- [x] Migrationen implementiert und ausgefuehrt
- [x] Admin-Seed implementiert und ausgefuehrt
- [x] Login/Logout implementiert
- [x] CSRF-Schutz fuer Login/Logout implementiert
- [x] geschuetzte Route `/dashboard` getestet
- [x] Git-Repository initialisiert
- [x] aktueller Grundstand als Checkpoint eingecheckt
- [x] Controller-Grundlage erstellt
- [x] Fehlerseiten 403/404/500 erstellt
- [x] Logging-Grundlage erstellt
- [x] Passwortaenderung fuer eingeloggten Benutzer implementiert

## Geänderte Dateien

- `docker-compose.yml`
- `.env.example`
- `.gitignore`
- `composer.json`
- `composer.lock`
- `docker/php/Dockerfile`
- `docker/nginx/default.conf`
- `app/public/index.php`
- `app/public/assets/css/app.css`
- `app/public/assets/js/app.js`
- `app/public/manifest.json`
- `app/public/service-worker.js`
- `app/src/Controllers/AuthController.php`
- `app/src/Controllers/DashboardController.php`
- `app/src/Core/App.php`
- `app/src/Core/Auth.php`
- `app/src/Core/Controller.php`
- `app/src/Core/Csrf.php`
- `app/src/Core/Database.php`
- `app/src/Core/Env.php`
- `app/src/Core/Logger.php`
- `app/src/Core/Router.php`
- `app/src/Core/Session.php`
- `app/src/Core/View.php`
- `app/database/migrations/001_create_users.sql`
- `app/database/migrations/002_create_core_tables.sql`
- `app/database/migrations/003_create_documents_maintenance_events.sql`
- `app/database/migrations/004_create_tags_settings.sql`
- `app/bin/migrate.php`
- `app/bin/seed.php`
- `app/bin/healthcheck.php`
- `app/templates/layout.php`
- `app/templates/auth/password.php`
- `app/templates/auth/login.php`
- `app/templates/dashboard/index.php`
- `app/templates/errors/403.php`
- `app/templates/errors/404.php`
- `app/templates/errors/500.php`
- `app/storage/uploads/.gitkeep`
- `app/storage/cache/.gitkeep`
- `app/storage/exports/.gitkeep`
- `app/storage/logs/.gitkeep`
- `README.md`
- `TASKS.md`
- `PROJECT_STATUS.md`

Lokale, nicht zu versionierende Datei:

- `.env` wurde aus `.env.example` erzeugt und fuer den Test auf `APP_PORT=8081` gesetzt, weil `8080` lokal belegt war.

## Offen

- [ ] Mobile-First-Layout fuer fachliche App-Seiten ausbauen
- [ ] Dashboard, Objekte, Raeume, Geraete, Uploads, Wartungen, Timeline, QR-Links, Suche und PDF-Export umsetzen
- [ ] Akzeptanzkriterien Punkt fuer Punkt pruefen

## Bekannte Risiken / Probleme

- Lokaler Port `8080` war beim Test bereits belegt. Testlauf erfolgte deshalb auf `http://localhost:8081`.
- Das initiale Admin-Passwort nutzt in der lokalen `.env` noch den Beispielwert `change_admin_password`; vor echtem Betrieb aendern.
- Fachliche CRUD-Flows und Uploads sind noch nicht implementiert; das Projekt darf noch nicht als fertig bezeichnet werden.
- Upload- und Dokumentensicherheit muessen in den naechsten Schritten zentral und konsequent umgesetzt werden.
- PDF-Export darf erst als sichtbare Funktion erscheinen, wenn ein echter Export implementiert und getestet ist.

## Entscheidungen

- Stack: PHP 8.3, MariaDB 10.11, Docker Compose, Nginx, PHP-FPM, Composer, Mobile-First CSS, Vanilla JS.
- Projektstruktur folgt `FILEMAP.md`.
- Root-`composer.json` bleibt im Projektroot; der App-Container arbeitet im Projektroot `/var/www/html`.
- Nginx liefert ausschliesslich `app/public` aus.
- Upload-/Storage-Daten liegen unter `app/storage` und werden zusaetzlich ueber ein Docker-Volume persistiert.
- OPcache wird im Dockerfile vorerst nicht selbst kompiliert, weil der MVP-Start dadurch unnoetig schwer wurde. Das kann spaeter fuer Produktivbetrieb ergaenzt werden.
- Migrationen werden in `schema_migrations` protokolliert und beim erneuten Start uebersprungen.
- Der Admin-Seed liest `ADMIN_EMAIL` und `ADMIN_PASSWORD` aus `.env` und speichert Passwoerter mit `password_hash()`.
- Git wurde im Projektordner initialisiert; `.env` und `vendor/` werden nicht eingecheckt.
- Phase 1 nutzt jetzt eine bewusst kleine Router-/Controller-Struktur statt eines schweren Frameworks.
- Fehler werden serverseitig in `app/storage/logs/app.log` als JSON-Lines protokolliert; die 500-Seite zeigt keine Stacktraces.
- Passwortaenderungen bleiben Teil der einfachen lokalen Benutzerverwaltung; es wird keine komplexe Rollen- oder Benutzerverwaltung vorgezogen.

## Testprotokoll

- 2026-05-07 19:10 Europe/Berlin
  - Bereich: Docker-Konfiguration
  - Befehl: `docker compose config`
  - Ergebnis: erfolgreich
  - Offene Fehler: keine

- 2026-05-07 19:15 Europe/Berlin
  - Bereich: Docker-Build und Containerstart
  - Befehl: `docker compose up -d --build`, danach wegen belegtem Port `8080` mit lokalem `APP_PORT=8081` erneut `docker compose up -d`
  - Ergebnis: `web`, `app` und `db` laufen; Web erreichbar auf `http://localhost:8081`
  - Offene Fehler: `8080` lokal belegt, dokumentiert

- 2026-05-07 19:15 Europe/Berlin
  - Bereich: Composer
  - Befehl: `docker compose exec -T app composer install --no-interaction`
  - Ergebnis: erfolgreich, `composer.lock` erzeugt, keine Pakete zu installieren
  - Offene Fehler: keine

- 2026-05-07 19:15 Europe/Berlin
  - Bereich: Webantwort
  - Befehl: `curl -i --max-time 10 http://localhost:8081/`
  - Ergebnis: HTTP 200, minimale OpenHausakte-Startseite ausgeliefert
  - Offene Fehler: keine

- 2026-05-07 19:15 Europe/Berlin
  - Bereich: PHP-Syntax und Healthcheck
  - Befehl: `docker compose exec -T app php -l app/public/index.php && docker compose exec -T app php app/bin/healthcheck.php`
  - Ergebnis: keine Syntaxfehler, Healthcheck gibt `ok` aus
  - Offene Fehler: keine

- 2026-05-07 19:18 Europe/Berlin
  - Bereich: Migrationen
  - Befehl: `docker compose exec -T app php app/bin/migrate.php`
  - Ergebnis: vier Migrationen erfolgreich ausgefuehrt; erneuter Lauf ueberspringt bereits ausgefuehrte Migrationen
  - Offene Fehler: keine

- 2026-05-07 19:18 Europe/Berlin
  - Bereich: Seed
  - Befehl: `docker compose exec -T app php app/bin/seed.php`
  - Ergebnis: Admin `admin@example.local` erstellt, Standardkategorien angelegt; erneuter Lauf erkennt bestehenden Admin und bleibt idempotent
  - Offene Fehler: lokales Admin-Passwort ist noch Beispielwert

- 2026-05-07 19:19 Europe/Berlin
  - Bereich: PHP-Syntax
  - Befehl: `docker compose exec -T app php -l app/public/index.php && find app/src app/bin -name '*.php' -print0 | xargs -0 -n1 docker compose exec -T app php -l`
  - Ergebnis: keine Syntaxfehler
  - Offene Fehler: keine

- 2026-05-07 19:19 Europe/Berlin
  - Bereich: Login und Zugriffsschutz
  - Befehl: Login per `curl` mit CSRF-Cookie gegen `/login`, danach Abruf `/dashboard`; zusaetzlich `/dashboard` ohne Cookie
  - Ergebnis: erfolgreicher Login liefert `302 Location: /dashboard`, Dashboard zeigt angemeldeten Admin, unautorisierter Dashboard-Abruf leitet nach `/login`
  - Offene Fehler: keine

- 2026-05-07 19:20 Europe/Berlin
  - Bereich: Docker-Neustart
  - Befehl: `docker compose restart && docker compose ps && curl -s -i --max-time 10 http://localhost:8081/login`
  - Ergebnis: `web`, `app` und `db` starten erneut; Login-Seite antwortet mit HTTP 200
  - Offene Fehler: keine

- 2026-05-07 19:24 Europe/Berlin
  - Bereich: Versionsstand
  - Befehl: `git init`, `git add .`, `git commit -m "Initial OpenHausakte MVP foundation"`
  - Ergebnis: Git-Repository im Projektordner angelegt; Commit `1b81569` erstellt; `.env` und `vendor/` sind ignoriert
  - Offene Fehler: keine

- 2026-05-07 19:50 Europe/Berlin
  - Bereich: Grundsystem, Routing und Fehlerbehandlung
  - Befehl: `docker compose exec -T app composer lint`
  - Ergebnis: keine PHP-Syntaxfehler in App-, Template- und Bin-Dateien
  - Offene Fehler: keine

- 2026-05-07 19:50 Europe/Berlin
  - Bereich: HTTP-Routing
  - Befehl: `curl -i http://localhost:8081/login`, `curl -i http://localhost:8081/does-not-exist`
  - Ergebnis: Login-Seite antwortet mit HTTP 200; unbekannte Route antwortet mit HTTP 404 und Fehlerlayout
  - Offene Fehler: keine

- 2026-05-07 19:50 Europe/Berlin
  - Bereich: Logging
  - Befehl: `docker compose exec -T app php -r 'require "vendor/autoload.php"; \OpenHausakte\Core\Logger::info("logging smoke test", ["area" => "phase1"]);'`
  - Ergebnis: Logeintrag wurde in `app/storage/logs/app.log` geschrieben; Laufzeitlogs sind per `.gitignore` ausgeschlossen
  - Offene Fehler: keine

- 2026-05-07 19:50 Europe/Berlin
  - Bereich: Login und geschuetztes Dashboard nach Router-Refactor
  - Befehl: Login per `curl` mit CSRF-Cookie gegen `/login`, danach Abruf `/dashboard`
  - Ergebnis: erfolgreicher Login liefert `302 Location: /dashboard`; Dashboard zeigt angemeldeten Admin
  - Offene Fehler: keine

- 2026-05-07 19:52 Europe/Berlin
  - Bereich: Passwortaenderung
  - Befehl: Login per `curl`, POST `/account/password` mit CSRF von `change_admin_password` auf temporaeres Testpasswort, Login mit temporaerem Passwort, danach Rueckwechsel auf `change_admin_password`
  - Ergebnis: beide Passwortwechsel liefern `302 Location: /dashboard`; anschliessender Login mit dem dokumentierten Beispielpasswort ist wieder erfolgreich
  - Offene Fehler: keine
