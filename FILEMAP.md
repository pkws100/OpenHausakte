# FILEMAP.md – Zielstruktur OpenHausakte

Codex soll diese Struktur als Orientierung verwenden.

```text
openhausakte/
├── README.md
├── docker-compose.yml
├── .env.example
├── .gitignore
├── composer.json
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
│   └── DEPLOYMENT_CHECKLIST.md
│
├── scripts/
│   ├── backup.sh
│   ├── restore.sh
│   └── test-restore.sh
│
├── app/
│   ├── public/
│   │   ├── index.php
│   │   ├── manifest.json
│   │   ├── service-worker.js
│   │   └── assets/
│   │       ├── css/
│   │       │   └── app.css
│   │       ├── js/
│   │       │   └── app.js
│   │       └── icons/
│   │
│   ├── src/
│   │   ├── Core/
│   │   │   ├── App.php
│   │   │   ├── Router.php
│   │   │   ├── Controller.php
│   │   │   ├── Database.php
│   │   │   ├── View.php
│   │   │   ├── Auth.php
│   │   │   ├── AppVersion.php
│   │   │   ├── Csrf.php
│   │   │   ├── UploadManager.php
│   │   │   ├── QrCodeService.php
│   │   │   └── PdfService.php
│   │   │
│   │   ├── Controllers/
│   │   │   ├── AuthController.php
│   │   │   ├── DashboardController.php
│   │   │   ├── ObjectController.php
│   │   │   ├── RoomController.php
│   │   │   ├── AssetController.php
│   │   │   ├── DocumentController.php
│   │   │   ├── MaintenanceController.php
│   │   │   ├── EventController.php
│   │   │   ├── QrController.php
│   │   │   ├── SearchController.php
│   │   │   └── ExportController.php
│   │   │
│   │   ├── Models/
│   │   │   ├── User.php
│   │   │   ├── ObjectEntity.php
│   │   │   ├── Room.php
│   │   │   ├── Asset.php
│   │   │   ├── Document.php
│   │   │   ├── MaintenanceRule.php
│   │   │   ├── MaintenanceEvent.php
│   │   │   └── AssetEvent.php
│   │   │
│   │   ├── Repositories/
│   │   │   ├── UserRepository.php
│   │   │   ├── ObjectRepository.php
│   │   │   ├── RoomRepository.php
│   │   │   ├── AssetRepository.php
│   │   │   ├── DocumentRepository.php
│   │   │   ├── MaintenanceRepository.php
│   │   │   └── EventRepository.php
│   │   │
│   │   └── Services/
│   │       ├── MaintenanceScheduler.php
│   │       ├── TimelineService.php
│   │       ├── ExportService.php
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
│   │   │   └── login.php
│   │   │
│   │   ├── dashboard/
│   │   │   └── index.php
│   │   │
│   │   ├── objects/
│   │   │   ├── index.php
│   │   │   ├── show.php
│   │   │   ├── print.php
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
│   │   │   └── 011_add_object_thumbnail_fields.sql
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
│       └── healthcheck.php
│
├── docker/
│   ├── nginx/
│   │   └── default.conf
│   └── php/
│       └── Dockerfile
│
└── tests/
    ├── Unit/
    └── Feature/
```

## Hinweise

- Diese Struktur darf vereinfacht werden, wenn Codex gute Gründe dokumentiert.
- Keine zentralen Dateien mit mehreren tausend Zeilen erzeugen.
- Wiederverwendbare Logik gehört in Services/Core/Repositories.
- Templates sollen einfach bleiben.
- `SearchController`, `SearchService` und `templates/search/results.php` bilden die einfache globale Suche fuer Objekte, Raeume und Geraete.
- `ExportService` erzeugt den geschuetzten ZIP-Export fuer Objektakten unter `app/storage/exports` und normalisiert ZIP-Pfade aus Nutzerdaten vor dem Schreiben.
