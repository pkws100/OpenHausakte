# FILEMAP.md – Zielstruktur OpenHausakte

Codex soll diese Struktur als Orientierung verwenden.

```text
openhausakte/
├── README.md
├── LEGAL.md
├── docker-compose.yml
├── .env.example
├── .gitignore
├── composer.json
├── phpunit.xml.dist
├── PROJECT.md
├── AGENTS.md
├── TASKS.md
├── DATABASE.md
├── FEATURES.md
├── UI_FLOW.md
├── SECURITY.md
├── DOCKER.md
├── ACCEPTANCE_CRITERIA.md
├── FILEMAP.md
├── PROJECT_STATUS.md
├── VERSION
├── backups/
│   └── (lokale Backup-Ausgabe, per .gitignore ausgeschlossen)
│
├── docs/
│   ├── DEPLOYMENT_CHECKLIST.md
│   ├── MOBILE_UPLOAD_ACCEPTANCE.md
│   ├── PRODUCTIVE_PILOT_RUNBOOK.md
│   └── RELEASE_NOTES.md
│
├── scripts/
│   ├── backup.sh
│   ├── deploy-ionos.sh
│   ├── restore.sh
│   ├── test-restore.sh
│   ├── smoke-pwa-shell.sh
│   ├── smoke-local.sh
│   └── test-local-quality.sh
│
├── app/
│   ├── public/
│   │   ├── index.php
│   │   ├── favicon.ico
│   │   ├── manifest.json
│   │   ├── service-worker.js
│   │   ├── offline.html
│   │   └── assets/
│   │       ├── css/
│   │       │   └── app.css
│   │       ├── js/
│   │       │   ├── app.js
│   │       │   └── statistics.js
│   │       ├── vendor/
│   │       │   └── chart.umd.min.js
│   │       └── icons/
│   │           ├── icon-16.png
│   │           ├── icon-32.png
│   │           ├── apple-touch-icon-180.png
│   │           ├── icon-192.png
│   │           ├── icon-512.png
│   │           ├── icon-maskable-512.png
│   │           └── badge-96.png
│   │
│   ├── src/
│   │   ├── Core/
│   │   │   ├── App.php
│   │   │   ├── Router.php
│   │   │   ├── Controller.php
│   │   │   ├── Database.php
│   │   │   ├── View.php
│   │   │   ├── Auth.php
│   │   │   ├── Authorization.php
│   │   │   ├── AppVersion.php
│   │   │   ├── Csrf.php
│   │   │   ├── LegalContent.php
│   │   │   ├── UploadManager.php
│   │   │   └── QrCodeService.php
│   │   │
│   │   ├── Controllers/
│   │   │   ├── AuthController.php
│   │   │   ├── CaptureController.php
│   │   │   ├── DashboardController.php
│   │   │   ├── LegalController.php
│   │   │   ├── ObjectController.php
│   │   │   ├── RoomController.php
│   │   │   ├── AssetController.php
│   │   │   ├── DocumentController.php
│   │   │   ├── MaintenanceController.php
│   │   │   ├── PushController.php
│   │   │   ├── EventController.php
│   │   │   ├── QrController.php
│   │   │   ├── SearchController.php
│   │   │   ├── StorageController.php
│   │   │   ├── StatisticsController.php
│   │   │   └── UserController.php
│   │   │
│   │   ├── Repositories/
│   │   │   ├── ObjectRepository.php
│   │   │   ├── RoomRepository.php
│   │   │   ├── AssetRepository.php
│   │   │   ├── DocumentRepository.php
│   │   │   ├── MaintenanceRepository.php
│   │   │   ├── EventRepository.php
│   │   │   ├── NotificationRepository.php
│   │   │   ├── WebPushSubscriptionRepository.php
│   │   │   └── UserRepository.php
│   │   │
│   │   └── Services/
│   │       ├── DocumentScanService.php
│   │       ├── ExportService.php
│   │       ├── ImageThumbnailService.php
│   │       ├── ObjectBundleService.php
│   │       ├── MailService.php
│   │       ├── StorageUsageService.php
│   │       ├── StatisticsService.php
│   │       ├── TelegramService.php
│   │       ├── WebPushService.php
│   │       └── SearchService.php
│   │
│   ├── templates/
│   │   ├── layout.php
│   │   ├── partials/
│   │   │   ├── header.php
│   │   │   ├── nav.php
│   │   │   ├── flash.php
│   │   │   └── footer.php
│   │   │
│   │   ├── auth/
│   │   │   ├── login.php
│   │   │   └── password.php
│   │   │
│   │   ├── users/
│   │   │   ├── index.php
│   │   │   ├── form.php
│   │   │   └── reset_password.php
│   │   │
│   │   ├── dashboard/
│   │   │   └── index.php
│   │   │
│   │   ├── capture/
│   │   │   └── index.php
│   │   │
│   │   ├── legal/
│   │   │   ├── imprint.php
│   │   │   └── privacy.php
│   │   │
│   │   ├── objects/
│   │   │   ├── index.php
│   │   │   ├── show.php
│   │   │   ├── permissions.php
│   │   │   ├── print.php
│   │   │   ├── import.php
│   │   │   └── form.php
│   │   │
│   │   ├── rooms/
│   │   │   ├── index.php
│   │   │   ├── print.php
│   │   │   └── form.php
│   │   │
│   │   ├── assets/
│   │   │   ├── index.php
│   │   │   ├── show.php
│   │   │   ├── print.php
│   │   │   ├── form.php
│   │   │   └── quick_create.php
│   │   │
│   │   ├── documents/
│   │   │   └── list.php
│   │   │
│   │   ├── maintenance/
│   │   │   ├── index.php
│   │   │   ├── rule_form.php
│   │   │   ├── complete_form.php
│   │   │   └── event_form.php
│   │   │
│   │   ├── search/
│   │   │   └── results.php
│   │   │
│   │   ├── storage/
│   │   │   └── overview.php
│   │   ├── statistics/
│   │   │   └── index.php
│   │   │
│   │   ├── qr/
│   │   │   └── print.php
│   │   │
│   │   └── errors/
│   │       ├── 403.php
│   │       ├── 404.php
│   │       └── 500.php
│   │
│   ├── database/
│   │   ├── migrations/
│   │   │   ├── 001_create_users.sql
│   │   │   ├── 002_create_core_tables.sql
│   │   │   ├── 003_create_documents_maintenance_events.sql
│   │   │   ├── 004_create_tags_settings.sql
│   │   │   ├── 005_add_rooms_is_active.sql
│   │   │   ├── 006_add_assets_is_active.sql
│   │   │   ├── 007_add_asset_events_is_active.sql
│   │   │   ├── 008_add_asset_documents_fields.sql
│   │   │   ├── 009_ensure_maintenance_rules_fields.sql
│   │   │   ├── 010_add_maintenance_events_title.sql
│   │   │   ├── 011_add_object_thumbnail_fields.sql
│   │   │   ├── 012_add_user_management.sql
│   │   │   ├── 013_set_user_role_default.sql
│   │   │   ├── 014_add_user_theme_preference.sql
│   │   │   ├── 015_add_maintenance_notifications.sql
│   │   │   ├── 016_add_telegram_notifications.sql
│   │   │   └── 017_add_web_push_notifications.sql
│   │   └── seeds/
│   │
│   ├── storage/
│   │   ├── uploads/
│   │   ├── cache/
│   │   ├── exports/
│   │   └── logs/
│   │
│   └── bin/
│       ├── migrate.php
│       ├── seed.php
│       ├── healthcheck.php
│       ├── generate-vapid-keys.php
│       ├── send-maintenance-reminders.php
│       └── send-test-email.php
│
├── docker/
│   ├── nginx/
│   │   └── default.conf
│   └── php/
│       └── Dockerfile
│
└── tests/
    └── Unit/
```

## Hinweise

- Diese Struktur darf vereinfacht werden, wenn Codex gute Gründe dokumentiert.
- Keine zentralen Dateien mit mehreren tausend Zeilen erzeugen.
- Wiederverwendbare Logik gehört in Services/Core/Repositories.
- Templates sollen einfach bleiben.
- Karten fuer Objekte, Raeume und Geraete nutzen die gemeinsamen CSS-Klassen `entity-card-main` und `entity-thumbnail`; fehlende Fotos werden als HTML/CSS-Platzhalter mit Initiale dargestellt.
- `ImageThumbnailService` erzeugt kleine geschuetzte JPEG-Thumbnail-Varianten unter `app/storage/cache/thumbnails`, die Kartenansichten ueber bestehende Foto-Routen mit `variant=thumb` laden.
- Die Objektliste nutzt native `details`/`summary`-Karten fuer eingeklappte Aktionen und sortiert per whitelisted `sort`-Query in `ObjectRepository`.
- Dashboard-Kennzahlen verlinken auf berechtigungsgefilterte Drilldowns: `/objects`, `/rooms/overview`, `/assets/overview` und `/maintenance?filter=...`; die Uebersichten werden von `RoomController::overview()` und `AssetController::overview()` gerendert.
- `CaptureController` und `templates/capture/index.php` stellen den geschuetzten Erfassungsassistenten unter `/capture` bereit. Der Assistent validiert Schreibrechte, fragt Objekt-/Raum-/Geraetekontext ab und leitet in bestehende Objekt-, Raum-, Geraete- und Dokumentformulare weiter; er speichert selbst keine Daten.
- `DocumentScanService` erzeugt aus Raum- und Geraetedokument-Scan-Uploads ein farbig optimiertes, OCR-vorbereitetes JPEG mit 2000 px Maximal-Kante und JPEG-Qualitaet 78 beziehungsweise 70 als Fallback.
- `StorageController`, `templates/storage/overview.php` und `StorageUsageService` berechnen die Dashboard-Speicheruebersicht und den Speicher-Drilldown fuer aktive, berechtigte Upload-Dateien aus Dokumenten, Objekt-Thumbnails, Raumfotos sowie Geraete-Haupt- und Typenschildfotos.
- `SearchController`, `SearchService` und `templates/search/results.php` bilden die einfache globale Suche fuer Objekte, Raeume und Geraete.
- `ExportService` erzeugt den geschuetzten ZIP-Export fuer Objektakten unter `app/storage/exports` und normalisiert ZIP-Pfade aus Nutzerdaten vor dem Schreiben.
- `ObjectBundleService` erzeugt importfaehige Objekt-Bundles und importiert sie fuer Admins mit Manifest-/JSON-/Dateivalidierung, erlaubten ZIP-Eintraegen, temporaerem Entpacken, neuen IDs und neuen QR-Tokens.
- `Authorization`, `UserController`, `UserRepository`, `ObjectController`, `templates/users/*` und `templates/objects/permissions.php` bilden die Benutzerverwaltung mit Admin-Vollzugriff und eingeschraenkter Manager-Teamverwaltung fuer eigene Objektzugriffe.
- `NotificationRepository`, `MailService`, `TelegramService`, `WebPushService`, `WebPushSubscriptionRepository`, `PushController`, `app/bin/send-maintenance-reminders.php`, `app/bin/send-test-email.php` und `app/bin/generate-vapid-keys.php` bilden die serverseitige Wartungsbenachrichtigungsbasis fuer E-Mail, Telegram und Browser-Push. Der optionale Docker-Scheduler wird nur ueber das Compose-Profil `scheduler` gestartet.
- `LegalController`, `LegalContent` und `templates/legal/*` bilden die oeffentlichen Impressum-/Datenschutz-Grundlagen aus `LEGAL_*`-Werten; `LEGAL.md` dokumentiert die Betreiberverantwortung und den Vorlagencharakter ohne Rechtsberatung.
- `phpunit.xml.dist` und `tests/Unit/*` bilden die erste automatisierte Unit-Test-Schicht fuer externe-Dienst-freie Kernlogik; `scripts/smoke-pwa-shell.sh` prueft die oeffentlichen PWA-/Service-Worker-App-Shell-Assets, `scripts/smoke-local.sh` prueft zentrale HTTP-/CSRF-Flows mit temporaeren Testdaten und `scripts/test-local-quality.sh` buendelt das lokale Qualitaets-Gate vor Commit oder Deployment.
