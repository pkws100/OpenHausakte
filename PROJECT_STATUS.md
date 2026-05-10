# PROJECT_STATUS.md – Arbeitsstand OpenHausakte

Diese Datei muss von Codex während der Entwicklung fortlaufend gepflegt werden.

## Aktueller Status

OpenHausakte wird als kleines, stabiles, Mobile-First, self-hosted MVP gebaut. Ziel ist eine lokale Docker-Webanwendung fuer Gebaeude, Raeume, Geraete, Dokumente und Wartungshistorien. Der Scope bleibt bewusst begrenzt: keine ERP-Funktionen, keine Cloud-SaaS-Plattform, keine KI/OCR-Funktionen und keine externen SaaS-Abhaengigkeiten im MVP.

Das Docker-Grundgeruest, die Projektstruktur, die Datenbankverbindung, idempotente Migrationen, Admin-Seed, Grundrouting mit Controller-Basis, Fehlerseiten, Logging sowie Login/Logout und Passwortaenderung mit CSRF-Schutz sind umgesetzt und getestet. Eine kleine Admin-Benutzerverwaltung mit globalen Rollen, Objektzuweisungen, deaktivierbaren Benutzern, Admin-Passwort-Reset und Schutz des letzten aktiven Admins ist umgesetzt. Objekt-, Raum- und Geraeteverwaltung, optionale Objekt-Thumbnails mit automatischer Verkleinerung, EXIF-Ausrichtung und Bilddimension-Schutz, Raumfotos, Geraete-Hauptfotos, Typenschildfotos, manuelle und automatische Geraete-Ereignisse mit Timeline, geschuetzte Raum- und Geraete-Dokumente mit sicherem Upload/Download und Bildnormalisierung, Geraete-Wartungsregeln mit Dashboard-Uebersicht sowie der Workflow "Wartung erledigen" mit Wartungshistorie und Timeline-Ereignis sind als Mobile-First-Flows umgesetzt. Eine einfache globale Suche fuer aktive Objekte, Raeume und Geraete ist umgesetzt und beruecksichtigt bei Geraeten auch die Inventarnummer. Nicht-Admin-Zugriffe auf Objekte, Raeume, Geraete, Dokumente, Wartungen, QR-Ziele, Druckakten, Suche und ZIP-Export laufen ueber explizite Objektberechtigungen. HEAD-Requests werden zentral wie GET geroutet und ohne Response-Body ausgeliefert; geschuetzte Datei-, Foto- und Thumbnail-Routen behandeln HEAD ebenfalls ohne Dateibody. Eine sichtbare Versionsanzeige mit Build-Hinweis nach Login sowie ein kleiner Tablet-Layout-Fix fuer Login, Dashboard und Formulare sind umgesetzt. Das Dashboard zeigt neben Wartungsfaelligkeiten einfache Objekt-/Raum-/Geraete-Kennzahlen, Schnellaktionen und zuletzt geaenderte Geraete. Geschuetzte QR-Codes fuer Raeume und Geraete inklusive Druckansicht sind umgesetzt und fuer Deployment/Reverse Proxy ueber `APP_URL` gehaertet. Geschuetzte, browserdruckbare Objektakten, Raumakten und Geraeteakten fuer einzelne aktive Datensaetze sind umgesetzt; PDF-Dateien koennen ueber die Browserfunktion "Als PDF speichern" erzeugt werden. Zusaetzlich kann eine einzelne aktive Objektakte als ZIP mit Textakten, aktiver Raum-/Geraetestruktur, Raum-/Geraetefotos und aktiven Raum-/Geraete-Dokumenten exportiert werden. Eine manuelle Backup-/Restore-Grundlage fuer Datenbank, Storage und nicht-sensitive Konfiguration ist per Docker-kompatiblen Scripts umgesetzt und ein isolierter Restore-Test gegen separate Compose-Volumes ist vorhanden; Restore-Archive werden vor dem Entpacken gegen unsichere Storage-Pfade und Link-Eintraege validiert. Das PWA-Minimum mit Manifest, PNG-Icons, Apple-Touch-Icon, Service Worker und Offline-Hinweisseite ist umgesetzt, echte Offline-Erfassung/Synchronisierung bleibt bewusst ausserhalb von Produktivlinie 1. Eine Release- und Deployment-Checkliste fuer Installation, Updates, Reverse Proxy, Backup/Restore, Healthchecks, PWA-Smoke-Tests und Zielserver-Smoke-Tests ist dokumentiert; das Produktiv-Pilot-Runbook beschreibt den naechsten Zielhost-Probelauf auf VPS oder firmeneigenem Docker-Host. Der lokale Stand ist als Release-Kandidat `v0.1.0-pl1-rc1` vorbereitet. Optionaler serverseitiger PDF-Export bleibt ein spaeterer Ausbaupunkt.

## Letzte Änderung

2026-05-10 Europe/Berlin: Produktiv-Pilot-Release-Kandidat vorbereitet. `VERSION`, `.env.example`, README und Release Notes wurden auf `0.1.0-pl1-rc1` gesetzt; `docs/PRODUCTIVE_PILOT_RUNBOOK.md` beschreibt Zielhost, produktive `.env`, Deployment-Smoke, Backup/Restore, Smartphone-Abnahme, Pilotfreigabe und Rollback. Echte Zielhost- und Smartphone-Tests bleiben bewusst offen, bis ein HTTPS-Docker-Host vorhanden ist.

2026-05-10 Europe/Berlin: Produktiv-Pilot-Release-Kandidat lokal verifiziert. Docker-Build, Composer-Install, PHP-Lint, Migration, Seed, Healthcheck, PWA-HTTP-Smoke, eingeloggter CSRF-Smoke, Backup, Dry-Run-Restore und isolierter Restore-Test waren erfolgreich. Der lokale Stand ist bereit zum Commit und Tag `v0.1.0-pl1-rc1`.

2026-05-07 19:20 Europe/Berlin: Migrationen, Admin-Seed, Login/Logout, CSRF-Schutz und geschuetztes Dashboard ergaenzt. Migrationen, Seed und Login-Flow wurden im laufenden Docker-Setup getestet.

2026-05-07 19:24 Europe/Berlin: Git-Repository initialisiert und aktueller MVP-Grundstand als Commit `1b81569` eingecheckt. `.env` und generierte Vendor-Dateien bleiben durch `.gitignore` ausgeschlossen.

2026-05-07 19:32 Europe/Berlin: Grundsystem um kleine App-/Router-/Controller-Struktur, zentrale Fehlerbehandlung, 500-Fehlerseite und JSONL-Logging nach `app/storage/logs/app.log` erweitert.

2026-05-07 19:58 Europe/Berlin: Passwortaenderung fuer eingeloggte Benutzer mit CSRF-Schutz, aktueller Passwortpruefung, Mindestlaenge und `password_hash()` umgesetzt.

2026-05-07 20:03 Europe/Berlin: Objekt- und Raumverwaltung umgesetzt. Objekte und Raeume koennen angelegt, bearbeitet, angezeigt und per CSRF-geschuetztem POST archiviert werden. Raum-Loeschen nutzt eine neue idempotente Migration fuer `rooms.is_active`.

2026-05-07 20:11 Europe/Berlin: Geraete-/Asset-Verwaltung umgesetzt. Geraete koennen innerhalb eines aktiven Raums angelegt, gelistet, angezeigt, bearbeitet und per CSRF-geschuetztem POST archiviert werden. `assets.is_active` wurde per idempotenter Migration ergaenzt.

2026-05-07 20:51 Europe/Berlin: Manuelle Geraete-Ereignisse und Timeline umgesetzt. Ereignisse koennen am Geraet angelegt, im Geraetedetail chronologisch angezeigt, bearbeitet und per CSRF-geschuetztem POST archiviert werden. `asset_events.is_active` wurde per idempotenter Migration ergaenzt.

2026-05-07 22:19 Europe/Berlin: Geraete-Dokumentenverwaltung umgesetzt. Dokumente koennen am Geraet hochgeladen, im Geraetedetail gelistet, ueber eine geschuetzte Route angezeigt/heruntergeladen und per CSRF-geschuetztem POST archiviert werden. `documents.asset_id` und `documents.is_active` wurden per idempotenter Migration ergaenzt.

2026-05-07 22:40 Europe/Berlin: Wartungsregeln fuer Geraete umgesetzt. Regeln koennen am Geraet angelegt, im Geraetedetail angezeigt, bearbeitet und per CSRF-geschuetztem POST archiviert werden. Das Dashboard zeigt aktive faellige Wartungen und demnaechst faellige Wartungen der naechsten 30 Tage.

2026-05-07 23:12 Europe/Berlin: Workflow "Wartung erledigen" umgesetzt. Aktive Wartungsregeln koennen per geschuetztem Formular erledigt werden; dabei werden `last_done_at` und `next_due_at` aktualisiert, ein Wartungsereignis gespeichert und ein Timeline-Eintrag am Geraet erzeugt.

2026-05-07 23:28 Europe/Berlin: Infrastruktur-Fix fuer HEAD-Requests umgesetzt. HEAD wird zentral wie GET geroutet, der Response-Body wird unterdrueckt, und geschuetzte Routen behalten ihr GET-Verhalten mit Redirect nach `/login`.

2026-05-07 23:42 Europe/Berlin: Versionsanzeige und Tablet-Layout-Fix umgesetzt. Die Fusszeile zeigt vor Login `OpenHausakte v0.1.0-dev` und nach Login zusaetzlich den Build-Hinweis; Login, Dashboard und Formular-Panels wurden fuer Tablet-Breiten sauberer zentriert und verbreitert.

2026-05-08 00:00 Europe/Berlin: QR-Codes fuer Raeume und Geraete umgesetzt. QR-Links bleiben Login-pflichtig, fuehren auf interne Detail-/Listenrouten, werden lokal als SVG erzeugt und koennen ueber einfache Druckansichten ausgegeben werden. Redirect-Back nach Login fuer sichere interne GET-/HEAD-Ziele wurde ergaenzt.

2026-05-08 00:17 Europe/Berlin: Deployment- und QR-Link-Stabilitaet gehaertet. `APP_URL` bleibt die kanonische Basis fuer QR-Ziele, der Fallback beruecksichtigt Forwarded-Header hinter Reverse Proxy, und Nginx reicht relevante Host-/Proto-Header an PHP-FPM weiter.

2026-05-08 02:11 Europe/Berlin: Review-Runde fuer QR-Deployment-Haertung durchgefuehrt. Der Review-Agent fand drei Sicherheits-/Robustheitsbefunde; `APP_URL` scheitert nun bei Fehlkonfiguration geschlossen, Host-Fallbacks werden strenger validiert, und Nginx reicht keine rohen clientgesetzten Forwarded-Header mehr durch.

2026-05-08 20:05 Europe/Berlin: Druckbare Geraeteakte fuer einzelne aktive Geraete umgesetzt. `/assets/print?id=...` zeigt Stammdaten, Dokumente, Timeline, Wartungsregeln, die vollstaendige Wartungshistorie sowie QR-Code/Link zur Geraeteseite und bleibt loginpflichtig.

2026-05-08 20:20 Europe/Berlin: Druckbare Raumakte fuer einzelne aktive Raeume umgesetzt. `/rooms/print?id=...` zeigt Raumdaten, QR-Code/Link zur Raum-Geraeteliste, aktive Geraete mit Links zu Geraeteakten sowie faellige und demnaechst faellige Wartungen im Raum.

2026-05-08 20:36 Europe/Berlin: Optionale Objekt-Thumbnails umgesetzt. Objekte koennen beim Anlegen und Bearbeiten ein JPG/PNG/WEBP-Thumbnail erhalten; die Objektliste zeigt geschuetzte Thumbnails oder einen neutralen Platzhalter.

2026-05-08 21:01 Europe/Berlin: Automatische Verkleinerung fuer Objekt-Thumbnails umgesetzt und getestet. JPG/PNG/WEBP-Eingaben werden auf maximal 1600 px Kantenlaenge normalisiert und als JPEG gespeichert, damit grosse Smartphone-Fotos nicht mehr am 5-MB-Speicherlimit scheitern.

2026-05-08 22:41 Europe/Berlin: EXIF-Ausrichtung fuer Objekt-Thumbnails umgesetzt. JPEGs mit Orientation-Metadaten, z. B. iPhone-Fotos, werden vor dem Skalieren gedreht/gespiegelt und danach als normalisierte JPEG-Datei ohne falsche 90-Grad-Darstellung gespeichert.

2026-05-08 23:08 Europe/Berlin: Bildnormalisierung fuer Geraete-Dokumentuploads umgesetzt. Neue JPG/JPEG-, PNG- und WEBP-Dokumentbilder werden zentral ausgerichtet, verkleinert und als JPEG gespeichert; PDFs bleiben unveraendert.

2026-05-08 23:08 Europe/Berlin: Druckbare Raumakte erneut verifiziert. Die bestehende Route `/rooms/print?id=...` erfuellt die geforderten Inhalte und Schutzregeln; es waren keine Code- oder Struktur-Nachzuege noetig.

2026-05-08 23:25 Europe/Berlin: UI-, Workflow- und Code-Review-Findings zur Bildnormalisierung behoben. Ergaenzt wurden Bilddimension-Schutz vor GD-Decoding, Cleanup bei Dokument-DB-Fehlern, atomare Objekt-Updates mit Thumbnail-Metadaten, klarere Dokumentanzeige fuer optimierte JPGs und mobile Umbrueche fuer lange Dokumentnamen.

2026-05-08 23:30 Europe/Berlin: Druckbare Objektakte fuer einzelne aktive Objekte umgesetzt. `/objects/print?id=...` zeigt Objektdaten inklusive Thumbnail, aktive Raeume, aktive Geraete mit Links zu Raum-/Geraeteakten sowie faellige und demnaechst faellige Wartungen im Objekt.

2026-05-08 23:24 Europe/Berlin: Manuelle Backup-/Restore-Grundlage umgesetzt. `scripts/backup.sh` erzeugt Datenbankdump, Storage-Archiv, nicht-sensitive Konfigurationskopien, Manifest und Gesamtarchiv; `scripts/restore.sh` validiert Backups per Dry-Run und stellt Datenbank/Storage nur nach explizitem `--yes` wieder her.

2026-05-08 23:33 Europe/Berlin: Isolierter Restore-Test umgesetzt und ausgefuehrt. `scripts/test-restore.sh` stellt ein Backup in einem separaten Compose-Projekt mit eigenen Volumes wieder her, prueft Datenbank, Storage, Login, Dashboard, Objekt/Raum/Geraet/Dokument-Zugriffe und vergleicht Hauptdatenbank-Counts vor/nach dem Test.

2026-05-08 23:37 Europe/Berlin: Release- und Deployment-Checkliste ergaenzt. `docs/DEPLOYMENT_CHECKLIST.md` dokumentiert Erstinstallation, `.env`, `APP_URL`, Build/Start, Migration/Seed, Reverse Proxy/HTTPS, Backup vor Updates, Restore-Test, Healthchecks und Smoke-Tests.

2026-05-08 23:48 Europe/Berlin: Einfache globale Suche umgesetzt. `/search?q=...` durchsucht aktive, zugreifbare Objekte, Raeume und Geraete, zeigt Ergebnisse gruppiert als Mobile-First-Karten und ist ueber Header sowie Dashboard erreichbar.

2026-05-08 23:54 Europe/Berlin: UI-, Workflow- und Code-Review fuer die globale Suche nachgezogen. Code- und Workflow-Review meldeten keine Findings; das UI-Finding zur abgeschnittenen Header-Suche auf Smartphone-Breite wurde per CSS-Fix behoben.

2026-05-09 00:02 Europe/Berlin: Mobile-First-UI-/Usability-Review fuer zentrale MVP-Flows durchgefuehrt. Geprueft wurden Login, Dashboard, Objekt-/Raum-/Geraete-Flows, Dokumentupload, Ereignis-/Wartungsformulare, Suche, QR-Druckansichten und Druckakten auf Smartphone/Tablet; kleine CSS-Fixes fuer Touch-Flaechen in der Header-Navigation und stabile, nicht viewportbasierte H1-Groessen wurden umgesetzt.

2026-05-09 09:10 Europe/Berlin: ZIP-Export fuer einzelne aktive Objektakten umgesetzt. `/objects/export?id=...` erzeugt loginpflichtig ein temporaeres ZIP unter `app/storage/exports`, liefert es als Download aus und entfernt die temporaere Datei danach. Exportiert werden Objektstammdaten, aktive Raeume, aktive Geraete, aktive Geraete-Dokumente, Timeline und Wartungshistorie; archivierte Objekte liefern 404, archivierte Raeume/Geraete/Dokumente werden nicht aufgenommen.

2026-05-09 09:18 Europe/Berlin: UI-, Workflow- und Code-Review fuer den Objektakten-ZIP-Export durchgefuehrt und Findings behoben. Die mobile Objektansicht zeigt die Primaeraktion `Raum anlegen` wieder zuerst; HEAD-Requests auf den Export setzen nur Header und lesen die ZIP-Datei nicht mehr in den Ausgabe-Puffer; ZIP-Schreib-/Close-Fehler werden erkannt und temporaere Exportdateien werden robuster entfernt.

2026-05-09 10:12 Europe/Berlin: MVP-Release-Kandidaten-Check begonnen und Doku-Konsistenzfixes umgesetzt. `FILEMAP.md` wurde auf die tatsaechliche MVP-Struktur abgeglichen, README/Deployment-Doku erwaehnen den aktuellen Funktionsumfang inklusive Objekt-ZIP-Export, und `docs/RELEASE_NOTES.md` dokumentiert den Kandidatenstand.

2026-05-09 10:18 Europe/Berlin: MVP-Release-Kandidaten-Check technisch ausgefuehrt. Build, PHP-Lint, Script-Syntax, Login, Suche, QR-Link, Dokumentdownload, Druckakten, Objekt-ZIP-Export, Backup, isolierter Restore-Test, HEAD-Routen und CSRF-Smoke waren erfolgreich.

2026-05-09 11:30 Europe/Berlin: MVP-/Abnahmedokumente an die Export-Produktentscheidung angepasst. Fuer `v0.1.0-mvp` ersetzen geschuetzte HTML-Druckakten, Browserfunktion "Als PDF speichern" und Objekt-ZIP-Export den urspruenglich geplanten serverseitigen PDF-Export. Serverseitiger PDF-Export ist kein Pflichtpunkt und kein Release-Hindernis fuer `v0.1.0-mvp`, sondern bleibt optionaler spaeterer Ausbau.

2026-05-10 Europe/Berlin: Feldtest-Haertung vor Testserver-Deployment umgesetzt. HEAD fuer geschuetzte Datei-/Thumbnail-Routen wurde ohne Dateibody abgesichert, Restore-Storage-Archive werden vor dem Entpacken gegen unsichere Pfade und Links validiert, Nginx erhaelt den Host inklusive Port im Forwarded-Fallback, Suche findet Geraete nun auch ueber Inventarnummer, kleine UI-Labels wurden geschaerft und das Dashboard zeigt einfache Objekt-/Raum-/Geraete-Kennzahlen.

2026-05-10 Europe/Berlin: Benutzerverwaltung und Objektberechtigungen umgesetzt. Der MVP-Stand wurde als Tag `v0.1.0-mvp` gesichert; Admins koennen Benutzer anlegen, bearbeiten, deaktivieren und Passwoerter zuruecksetzen. Nicht-Admins sehen nur explizit zugewiesene aktive Objekte; `readonly` bleibt lesend, `manager` und `editor` duerfen Fachdaten in zugewiesenen Objekten pflegen.

2026-05-10 Europe/Berlin: UI-, Workflow- und Code-Review der Benutzerverwaltung nachgezogen und Findings behoben. Der letzte aktive Admin wird nun transaktional gegen parallele Herabstufung/Deaktivierung geschuetzt, Readonly-Oberflaechen zeigen keine Schreibaktionen oder schreibenden Leerzustandstexte, erzwungene Passwortaenderung fuehrt danach zum urspruenglich angefragten Ziel zurueck, HEAD auf Objekt-ZIP-Export erzeugt kein temporaeres ZIP mehr und der Rollen-Default wurde per Migration auf `editor` gehaertet.

2026-05-10 Europe/Berlin: Login-Redirect-Haertung umgesetzt. Formular-POST-Redirects nutzen nun `303 See Other`, damit Browser nach erfolgreichen POST-Aktionen, insbesondere Login, verlaesslich per GET zur Zielseite wechseln.

2026-05-10 Europe/Berlin: Produktivlinie-1-Haertung umgesetzt. Ergaenzt wurden Raumfoto-Upload, Geraete-Hauptfoto, Typenschildfoto, Raumdokumente, automatische Geraete-Timeline-Ereignisse fuer Anlage/Aenderung/Dokumentupload, Dashboard-Schnellaktionen, zuletzt geaenderte Geraete, PWA-Minimum mit Manifest/Icons/Service Worker/Offline-Hinweisseite, Security-Header und konfigurierbares `SESSION_COOKIE_SECURE`. Objekt-ZIP-Export enthaelt nun auch Raumdokumente sowie Raum-/Geraetefotos. `scripts/test-restore.sh` akzeptiert den gehaerteten Login-Redirect `303`.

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
- [x] ZIP-Export fuer einzelne Objektakte implementiert
- [x] aktueller Grundstand als Checkpoint eingecheckt
- [x] Controller-Grundlage erstellt
- [x] Fehlerseiten 403/404/500 erstellt
- [x] Logging-Grundlage erstellt
- [x] Passwortaenderung fuer eingeloggten Benutzer implementiert
- [x] Objektliste, Objektanlage, Objektbearbeitung und Objektarchivierung implementiert
- [x] Objekt-Detailseite mit aktiven Raeumen implementiert
- [x] optionale Objekt-Thumbnails mit geschuetzter Auslieferung implementiert
- [x] automatische Verkleinerung fuer Objekt-Thumbnails implementiert
- [x] EXIF-Ausrichtung fuer Objekt-Thumbnails implementiert
- [x] Raumliste je Objekt, Raumanlage, Raumbearbeitung und Raumarchivierung implementiert
- [x] Geraeteliste je Raum, Geraeteanlage, Geraetebearbeitung und Geraetearchivierung implementiert
- [x] Geraete-Detailseite mit Stammdaten implementiert
- [x] manuelle Geraete-Ereignisse und Timeline im Geraetedetail implementiert
- [x] Geraete-Dokumente mit sicherem Upload, Liste, geschuetztem Download und Archivierung implementiert
- [x] Bildnormalisierung fuer Geraete-Dokumentuploads implementiert
- [x] Review-Findings zu Upload-Haertung und Dokumentanzeige behoben
- [x] Geraete-Wartungsregeln mit Intervall, berechneter Faelligkeit, Geraetedetail-Liste und Dashboard-Uebersicht implementiert
- [x] Wartung als erledigt markieren, Wartungshistorie speichern und Timeline-Ereignis erzeugen implementiert
- [x] HEAD-Requests fuer GET-Routen ohne Response-Body unterstuetzt
- [x] sichtbare Versionsanzeige fuer lokale/VPS-Staende implementiert
- [x] Tablet-Layout fuer Login, Dashboard und Formulare geprueft und angepasst
- [x] Mobile-First-UI-/Usability-Review fuer zentrale MVP-Flows durchgefuehrt
- [x] geschuetzte QR-Codes fuer Raeume implementiert
- [x] geschuetzte QR-Codes fuer Geraete implementiert
- [x] QR-Druckansichten fuer Raeume und Geraete implementiert
- [x] QR-Ziel-URLs fuer Deployment und Reverse Proxy gehaertet
- [x] druckbare Geraeteakte fuer einzelnes aktives Geraet implementiert
- [x] druckbare Raumakte fuer einzelnen aktiven Raum implementiert
- [x] druckbare Objektakte fuer einzelnes aktives Objekt implementiert
- [x] einfache globale Suche fuer aktive Objekte, Raeume und Geraete implementiert
- [x] manuelle Backup-/Restore-Scripts fuer Datenbank und Storage implementiert
- [x] isolierten Restore-Test fuer Backup-Archive implementiert
- [x] Release- und Deployment-Checkliste dokumentiert
- [x] Release-Notizen fuer MVP-Release-Kandidat dokumentiert
- [x] Produktiv-Pilot-Runbook fuer echten Docker-Host dokumentiert
- [x] Release-Kandidat `v0.1.0-pl1-rc1` lokal vorbereitet
- [x] Release-Kandidaten-Check technisch ausgefuehrt
- [x] MVP-/Abnahmedokumente fuer Export-Produktentscheidung aktualisiert
- [x] Feldtest-Haertung fuer Testserver-Deployment umgesetzt
- [x] Restore-Archivvalidierung gegen Pfad-Traversal und Links ergaenzt
- [x] HEAD-Dateirouten fuer Dokumente und Objekt-Thumbnails gehaertet
- [x] Git-Tag `v0.1.0-mvp` fuer den vorherigen MVP-Stand gesetzt
- [x] Benutzerverwaltung mit globalen Rollen und Objektzuweisungen umgesetzt
- [x] Objektberechtigungen fuer Nicht-Admin-Zugriffe umgesetzt
- [x] Admin-Passwort-Reset mit erzwungener Passwortaenderung umgesetzt
- [x] Schutz vor Deaktivierung/Herabstufung des letzten aktiven Admins umgesetzt
- [x] Review-Findings zur Benutzerverwaltung und Rechte-UI behoben
- [x] Login-/Formular-Redirects fuer Browser-Kompatibilitaet auf 303 gehaertet
- [x] Produktivlinie-1-Haertung umgesetzt
- [x] Raumfoto-Upload mit geschuetzter Auslieferung umgesetzt
- [x] Geraete-Hauptfoto und Typenschildfoto mit geschuetzter Auslieferung umgesetzt
- [x] Raumdokumente umgesetzt
- [x] automatische Timeline-Ereignisse fuer Geraeteanlage, Geraeteaenderung und Dokumentupload umgesetzt
- [x] Dashboard-Schnellaktionen und zuletzt geaenderte Geraete umgesetzt
- [x] PWA-Minimum mit Manifest, Icons, Service Worker und Offline-Hinweisseite umgesetzt
- [x] Abnahmekriterien fuer Produktivlinie 1 technisch geprueft und dokumentiert

## Geänderte Dateien

- `docker-compose.yml`
- `.env.example`
- `.gitignore`
- `docs/DEPLOYMENT_CHECKLIST.md`
- `docs/PRODUCTIVE_PILOT_RUNBOOK.md`
- `docs/RELEASE_NOTES.md`
- `scripts/backup.sh`
- `scripts/restore.sh`
- `scripts/test-restore.sh`
- `composer.json`
- `composer.lock`
- `DATABASE.md`
- `DOCKER.md`
- `VERSION`
- `docker/php/Dockerfile`
- `docker/nginx/default.conf`
- `FILEMAP.md`
- `app/public/index.php`
- `app/public/assets/css/app.css`
- `app/public/assets/js/app.js`
- `app/public/manifest.json`
- `app/public/service-worker.js`
- `app/public/offline.html`
- `app/public/assets/icons/icon-192.png`
- `app/public/assets/icons/icon-512.png`
- `app/public/assets/icons/icon-maskable-512.png`
- `app/src/Controllers/AuthController.php`
- `app/src/Controllers/AssetController.php`
- `app/src/Controllers/DashboardController.php`
- `app/src/Controllers/DocumentController.php`
- `app/src/Controllers/EventController.php`
- `app/src/Controllers/MaintenanceController.php`
- `app/src/Controllers/ObjectController.php`
- `app/src/Controllers/QrController.php`
- `app/src/Controllers/RoomController.php`
- `app/src/Controllers/SearchController.php`
- `app/src/Controllers/UserController.php`
- `app/src/Core/App.php`
- `app/src/Core/AppVersion.php`
- `app/src/Core/Auth.php`
- `app/src/Core/Authorization.php`
- `app/src/Core/Controller.php`
- `app/src/Core/Csrf.php`
- `app/src/Core/Database.php`
- `app/src/Core/Env.php`
- `app/src/Core/Logger.php`
- `app/src/Core/QrCodeService.php`
- `app/src/Core/Router.php`
- `app/src/Core/Session.php`
- `app/src/Core/UploadManager.php`
- `app/src/Core/View.php`
- `app/src/Repositories/DocumentRepository.php`
- `app/src/Repositories/MaintenanceRepository.php`
- `app/src/Repositories/ObjectRepository.php`
- `app/src/Repositories/RoomRepository.php`
- `app/src/Repositories/AssetRepository.php`
- `app/src/Repositories/EventRepository.php`
- `app/src/Repositories/UserRepository.php`
- `app/src/Services/ExportService.php`
- `app/src/Services/SearchService.php`
- `app/database/migrations/001_create_users.sql`
- `app/database/migrations/002_create_core_tables.sql`
- `app/database/migrations/003_create_documents_maintenance_events.sql`
- `app/database/migrations/004_create_tags_settings.sql`
- `app/database/migrations/005_add_rooms_is_active.sql`
- `app/database/migrations/006_add_assets_is_active.sql`
- `app/database/migrations/007_add_asset_events_is_active.sql`
- `app/database/migrations/008_add_asset_documents_fields.sql`
- `app/database/migrations/009_ensure_maintenance_rules_fields.sql`
- `app/database/migrations/010_add_maintenance_events_title.sql`
- `app/database/migrations/011_add_object_thumbnail_fields.sql`
- `app/database/migrations/012_add_user_management.sql`
- `app/database/migrations/013_set_user_role_default.sql`
- `app/bin/migrate.php`
- `app/bin/seed.php`
- `app/bin/healthcheck.php`
- `app/templates/layout.php`
- `app/templates/auth/password.php`
- `app/templates/auth/login.php`
- `app/templates/users/index.php`
- `app/templates/users/form.php`
- `app/templates/users/reset_password.php`
- `app/templates/dashboard/index.php`
- `app/templates/maintenance/complete_form.php`
- `app/templates/maintenance/rule_form.php`
- `app/templates/assets/index.php`
- `app/templates/assets/show.php`
- `app/templates/assets/print.php`
- `app/templates/assets/form.php`
- `app/templates/asset_events/form.php`
- `app/templates/documents/form.php`
- `app/templates/objects/index.php`
- `app/templates/objects/show.php`
- `app/templates/objects/print.php`
- `app/templates/objects/form.php`
- `app/templates/qr/print.php`
- `app/templates/search/results.php`
- `app/templates/rooms/index.php`
- `app/templates/rooms/print.php`
- `app/templates/rooms/form.php`
- `app/templates/errors/403.php`
- `app/templates/errors/404.php`
- `app/templates/errors/500.php`
- `app/storage/uploads/.gitkeep`
- `app/storage/cache/.gitkeep`
- `app/storage/exports/.gitkeep`
- `app/storage/logs/.gitkeep`
- `README.md`
- `VERSION`
- `PROJECT.md`
- `FEATURES.md`
- `ACCEPTANCE_CRITERIA.md`
- `TASKS.md`
- `PROJECT_STATUS.md`

Lokale, nicht zu versionierende Datei:

- `.env` wurde aus `.env.example` erzeugt und fuer den Test auf `APP_PORT=8081` gesetzt, weil `8080` lokal belegt war.

## Offen

- [ ] Objektfoto optional unterstuetzen
- [ ] optional Foto/Dokument direkt beim Wartung-erledigen-Workflow hochladen
- [ ] Timeline filterbar machen, falls einfach moeglich
- [ ] ZIP-Export fuer einzelne Geraete vorbereiten oder dokumentieren
- [ ] optionalen serverseitigen PDF-Export spaeter umsetzen
- [ ] Kamera-/Dateiupload und PWA-Installation auf echten iOS-/Android-Geraeten per HTTPS-Zielsystem testen
- [ ] einfache PHPUnit-Tests fuer Kernlogik ergaenzen

## Bekannte Risiken / Probleme

- Lokaler Port `8080` war beim Test bereits belegt. Testlauf erfolgte deshalb auf `http://localhost:8081`.
- Das initiale Admin-Passwort nutzt in der lokalen `.env` noch den Beispielwert `change_admin_password`; vor echtem Betrieb aendern.
- Serverseitiger PDF-Export ist noch nicht implementiert, aber kein Pflichtpunkt fuer `v0.1.0-mvp`. Die MVP-Exportloesung besteht aus HTML-Druckakten, Browserfunktion "Als PDF speichern" und Objekt-ZIP-Export.
- Geraete-Dokumente, Raumdokumente, Raumfotos, Geraete-Haupt-/Typenschildfotos, Objekt-Thumbnails und automatische Dokument-Timeline-Ereignisse sind umgesetzt.
- Neue Geraete-Dokumentbilder werden normalisiert; bereits vorhandene hochgeladene Bilddateien bleiben unveraendert.
- Sehr grosse Bildabmessungen werden vor GD-Decoding abgelehnt, damit komprimierte Riesenbilder nicht den PHP-Speicher erschoepfen.
- Wartungserledigung und Wartungshistorie sind umgesetzt; optionale Foto-/Dokumentanhaenge direkt beim Wartungserledigen bleiben offen.
- Eine separate Raumdetailseite bleibt bewusst nicht noetig; Raum-QR-Codes fuehren im MVP auf die bestehende Geraeteliste mit Raumfoto, QR-Code, Raumdokumenten und Geraeten.
- Echte Offline-Erfassung, Upload-Queue und spaetere Synchronisierung sind nicht Teil von Produktivlinie 1; die PWA zeigt offline nur eine Hinweisseite und cached statische App-Shell-Dateien.
- Serverseitiger PDF-Export darf erst als sichtbare Funktion erscheinen, wenn er echt implementiert und getestet ist.
- Die druckbaren Objekt-, Raum- und Geraeteakten nutzen bewusst die Browser-Druckfunktion und sind zusammen mit dem Objekt-ZIP-Export die MVP-Exportloesung. Der ZIP-Export ist aktuell auf einzelne Objektakten begrenzt.
- Restore ist bewusst destruktiv und ersetzt Datenbank sowie `app/storage`; deshalb fuehrt `scripts/restore.sh` den Vorgang nur mit `--yes` aus.
- `scripts/restore.sh` validiert `storage.tar.gz` vor Dry-Run und Restore: akzeptiert werden nur Eintraege unter `app/storage/`; absolute Pfade, `..`, Backslashes, unerwartete Top-Level-Ziele sowie Symlinks/Hardlinks werden abgelehnt.
- `.env` wird nicht automatisch gesichert, weil dort Secrets stehen; Betreiber muessen `.env` separat sicher verwahren.
- Der isolierte Restore-Test nutzt eigene Compose-Container und -Volumes. Standardprojekt ist `openhausakte_restore_test`, Standardport `18081`; die Hauptdatenbank wird nicht wiederhergestellt oder ueberschrieben.
- Die Release-/Deployment-Checkliste bleibt bewusst Dokumentation. Es wurden keine neuen Deployment-Scripts, UI-Funktionen, Cloud-Backups oder Cronjobs eingefuehrt.
- Release-Kandidaten-Empfehlung: Nach der dokumentierten Export-Produktentscheidung ist der fehlende serverseitige PDF-Export kein Hinderungsgrund fuer `v0.1.0-mvp`. Ein Tag kann empfohlen werden, sofern der abschliessende Abgleich gegen die uebrigen Abnahmekriterien keine anderen Blocker zeigt.
- Produktiv-Pilot-Freigabe: `v0.1.0-pl1-rc1` ist lokal technisch geprueft und als Kandidat fuer den Zielhost-Probelauf vorbereitet. Die Freigabe fuer echte Kundendaten erfolgt erst nach bestandenem HTTPS-Zielhost-Smoke, Backup/Restore-Test auf Zielhost und iOS-/Android-Smartphone-Abnahme.
- Benutzerverwaltung bleibt bewusst klein: keine oeffentliche Registrierung, kein E-Mail-Passwortreset, keine 2FA/OAuth/LDAP und keine SaaS-Mandantenfaehigkeit.
- Nicht-Admins brauchen explizite Objektzuweisungen. Wenn ein Benutzer keine Zuweisung hat, sieht er keine Objekte.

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
- HEAD-Requests werden in `App` zentral als GET geroutet; der erzeugte Body wird verworfen, damit Statuscode und Header wie bei GET bleiben.
- Versionsdaten kommen aus `APP_VERSION`, sonst aus `VERSION`; der Build-Hinweis kommt aus `APP_BUILD`, sonst aus dem kurzen Git-Hash, sonst `unbekannt`.
- Der Build-Hinweis ist nur nach Login sichtbar, damit technische Details nicht unnoetig auf der oeffentlichen Login-Seite stehen.
- Login bleibt als fokussiertes Panel kompakt; Formulare und Dashboard nutzen auf Tablet-Breiten mehr Platz, ohne die Mobile-First-Kartenstruktur umzubauen.
- Fehler werden serverseitig in `app/storage/logs/app.log` als JSON-Lines protokolliert; die 500-Seite zeigt keine Stacktraces.
- Passwortaenderungen bleiben Teil der einfachen lokalen Benutzerverwaltung; es wird keine komplexe Rollen- oder Benutzerverwaltung vorgezogen.
- Globale Rolle ist die Obergrenze, Objektrolle kann nur einschraenken. `admin` darf alles; `readonly` darf lesen/downloaden/drucken/exportieren; `manager` und `editor` duerfen Fachdaten in zugewiesenen Objekten pflegen.
- `objects.owner_user_id` bleibt als Legacy-/Backfill-Feld erhalten, wird aber fuer neue Nicht-Admin-Berechtigungsentscheidungen nicht mehr als primaere Quelle genutzt.
- Admin-gesetzte Passwoerter setzen `must_change_password = 1`; der Benutzer muss nach dem naechsten Login sein Passwort selbst aendern.
- `objects` und `rooms` aus `002_create_core_tables.sql` bleiben die Basistabellen; `005_add_rooms_is_active.sql` ergaenzt nur Soft-Delete fuer Raeume.
- Objekt- und Raum-Loeschen archiviert Datensaetze statt sie hart zu loeschen. Beim Objektarchivieren werden zugehoerige aktive Raeume ebenfalls archiviert.
- `rooms.qr_token` wird fuer geschuetzte interne Raum-QR-Links genutzt; Ziel ist die bestehende Geraeteliste `/assets?room_id=...`.
- `assets` aus `002_create_core_tables.sql` bleibt die Basistabelle; `006_add_assets_is_active.sql` ergaenzt nur Soft-Delete fuer Geraete.
- Geraete-Loeschen archiviert Datensaetze statt sie hart zu loeschen und setzt zusaetzlich `status = archived`.
- `assets.qr_token` wird fuer geschuetzte interne Geraete-QR-Links genutzt; Ziel ist die Geraete-Detailseite `/assets/show?id=...`.
- `asset_events` aus `003_create_documents_maintenance_events.sql` bleibt die Basistabelle; `007_add_asset_events_is_active.sql` ergaenzt nur Soft-Delete fuer manuelle Geraete-Ereignisse.
- Ereignisse werden in diesem Schritt manuell gepflegt. Automatische Ereignisse bei Geraeteanlage, Dokumentupload oder Wartung bleiben offen.
- Fuer Ereigniskosten wird nur `cost_amount` verwendet; `cost_currency` bleibt in diesem Schritt leer.
- `documents` aus `003_create_documents_maintenance_events.sql` bleibt die Basistabelle; `008_add_asset_documents_fields.sql` ergaenzt nur `asset_id`, `is_active`, Index und Foreign Key fuer Geraete-Dokumente.
- Neue Geraete-Dokumente setzen sowohl `asset_id` als auch die bestehende polymorphe Zuordnung `related_type = asset` und `related_id = asset_id`.
- Uploads liegen unter `app/storage/uploads/documents/assets/{asset_id}` ausserhalb von `app/public` und werden nur ueber geschuetzte Controller-Routen ausgeliefert.
- Neue Geraete-Dokumentbilder aus JPG/JPEG, PNG und WEBP werden zentral normalisiert: Vorpruefung auf maximal 8000 px Breite/Hoehe und 36 Megapixel, EXIF-Ausrichtung bei JPEG, maximal 2400 px Kantenlaenge, weisser Hintergrund fuer Transparenz, JPEG-Qualitaet 85 und gespeicherte Datei unter 10 MB. PDF-Dokumente bleiben unveraendert und werden weiterhin als PDF gespeichert. Kuenftige Raum-/Geraetefoto-Flows sollen dieselbe zentrale Bildnormalisierung verwenden.
- Archivieren von Dokumenten setzt `documents.is_active = 0`; die Datei bleibt physisch erhalten.
- Das Docker-Compose-App-Startkommando legt Storage-Unterordner im benannten Volume an und setzt die Rechte auf `www-data`, damit PHP-FPM Uploads schreiben kann.
- `maintenance_rules` aus `003_create_documents_maintenance_events.sql` bleibt die Basistabelle; `009_ensure_maintenance_rules_fields.sql` sichert benoetigte Felder und Indizes idempotent ab.
- Wartungsregeln unterstuetzen `days`, `weeks`, `months` und `years`; `next_due_at` wird bei gesetztem `last_done_at` aus Intervall und letztem Datum berechnet, sonst aus manuellem `next_due_at` oder aus heutigem Datum plus Intervall.
- `maintenance_events` aus `003_create_documents_maintenance_events.sql` bleibt die Basistabelle; `010_add_maintenance_events_title.sql` ergaenzt nur den kurzen Titel fuer erledigte Wartungen.
- Wartungserledigungen werden in einer Transaktion gespeichert: `maintenance_events` wird angelegt, die Wartungsregel neu terminiert und ein `asset_events`-Eintrag mit `event_type = maintenance` erzeugt.
- `maintenance_events.done_by` und `cost_currency` bleiben in diesem Schritt leer, weil der eingeloggte Benutzer ueber `created_by_user_id` und die Kosten ueber `cost_amount` gespeichert werden.
- QR-Codes werden lokal mit `chillerlan/php-qrcode` als SVG erzeugt und nicht als Dateien gespeichert.
- `APP_URL` ist die kanonische Basis fuer QR-Code-Ziele; falls sie fehlt, nutzt der Fallback Request-Origin inklusive `X-Forwarded-Proto` und `X-Forwarded-Host`.
- QR-Links sind keine anonymen Freigabelinks; ohne Login greift der normale Auth-Schutz und sichere interne Ziel-URLs werden nach erfolgreichem Login fortgesetzt.
- Gedruckte QR-Codes verweisen auf die zur Druckzeit konfigurierte `APP_URL`; nach Domainwechsel muessen Etiketten neu erzeugt werden.
- Eine nicht leere, aber ungueltige `APP_URL` erzeugt keine stillschweigende Fallback-URL mehr, sondern bricht QR-Erzeugung als Konfigurationsfehler ab.
- Der Nginx-Container setzt Forwarded-Header fuer PHP aus seinen normalisierten Host-/Scheme-Werten; ein vorgelagerter Reverse Proxy soll Host und Scheme korrekt an Nginx uebergeben.
- Dieser Schritt setzt keine Benachrichtigungen, keine Kalenderintegration, keine PDF-Exporte, keine NFC-Funktion, keine Etikettendrucker-Integration und keine Wartungsanhaenge um.
- Die Geraeteakte-Druckansicht ist eine geschuetzte HTML-Druckseite fuer aktive Geraete. Archivierte Geraete werden ueber die bestehende aktive Asset-Pruefung nicht ausgeliefert und liefern 404. Fuer die Druckakte wird die erledigte Wartungshistorie vollstaendig und chronologisch ausgegeben; die normale Detailseite bleibt bei der kompakten Liste.
- Die Raumakte-Druckansicht ist eine geschuetzte HTML-Druckseite fuer aktive Raeume. Archivierte Raeume liefern 404, archivierte Geraete werden in der Raumakte nicht gelistet. "Demnaechst faellig" nutzt wie das Dashboard ein 30-Tage-Fenster.
- Die Objektakte-Druckansicht ist eine geschuetzte HTML-Druckseite fuer aktive Objekte. Archivierte Objekte liefern 404, archivierte Raeume und Geraete werden nicht gelistet. Da Objekte im MVP keinen eigenen QR-Token haben, enthaelt die Objektakte den geschuetzten Link zur Objektuebersicht statt eines oeffentlichen QR-/Freigabelinks.
- Der Objektakten-ZIP-Export ist ein geschuetzter Browser-Download fuer einzelne aktive Objekte. Er erzeugt temporaere ZIP-Dateien unter `app/storage/exports`, nutzt nur aktive Raeume, Geraete, Dokumente, Timeline-Ereignisse und Wartungsregeln, normalisiert alle ZIP-Pfade und uebernimmt Originaldateinamen nur als Metadaten. Fehlende physische Dokumentdateien werden in `README.txt` protokolliert statt den gesamten Export abzubrechen.
- Review-Fix fuer den Objektakten-ZIP-Export: HEAD-Requests erzeugen weiterhin die korrekten Download-Header, ueberspringen aber den Dateistream; temporaere Exportdateien werden per direktem Cleanup und Shutdown-Cleanup entfernt.
- Objekt-Thumbnails werden direkt an `objects` gespeichert, unter `app/storage/uploads/thumbnails/objects/{object_id}` ausserhalb von `app/public` abgelegt und nur ueber die geschuetzte Route `/objects/thumbnail?id=...` ausgeliefert. Erlaubt sind JPG/JPEG, PNG und WEBP; Eingaben werden vor dem GD-Decoding auf maximal 8000 px Breite/Hoehe und 36 Megapixel begrenzt, auf maximal 1600 px Kantenlaenge verkleinert, bei JPEGs anhand EXIF-Orientation korrekt ausgerichtet, auf weissem Hintergrund als JPEG mit Qualitaet 85 gespeichert und muessen danach unter 5 MB liegen. PDF, PHP und andere Dateitypen werden abgelehnt. Beim Ersetzen wird die vorherige Thumbnail-Datei entfernt.
- Backups werden manuell aus dem Projektroot erstellt und unter `backups/` abgelegt; das Verzeichnis ist per `.gitignore` ausgeschlossen. Ein Backup enthaelt `database.sql`, `storage.tar.gz`, nicht-sensitive Konfigurationsdateien und `manifest.txt`, aber keine `.env`.
- `scripts/restore.sh` leert beim Storage-Restore nur den Inhalt von `app/storage`, nicht den Docker-Volume-Mountpoint selbst. Das ist fuer gemountete Volumes noetig und wurde im isolierten Restore-Test validiert.
- `docs/DEPLOYMENT_CHECKLIST.md` ist die zentrale Betriebscheckliste fuer Releases; README und DOCKER verweisen nur kurz darauf, um Dopplungen klein zu halten.
- Die globale Suche bleibt bewusst eine einfache SQL-`LIKE`-Suche mit Prepared Statements, gruppierten Ergebnislisten und maximal 20 Treffern je Gruppe. Es gibt keine Volltext-Engine, keine externe Suche und keine KI-Suche im MVP.
- Der Mobile-First-UI-/Usability-Review bleibt ein Härtungsschritt: Es wurden nur kleine Bedienbarkeitsfixes an CSS/Textabstaenden umgesetzt, keine neuen Fachfeatures, Routen oder Datenbanktabellen.
- Datei- und Thumbnail-Routen setzen fuer HEAD dieselben relevanten Header wie GET, ueberspringen aber den Dateistream. Dadurch wird die zentrale HEAD-Logik nicht durch `readfile()`/`exit` umgangen.
- Die Dashboard-Kennzahlen bleiben bewusst einfache aktive Counts fuer Objekte, Raeume und Geraete im aktuellen Zugriffskontext; sie ersetzen keine Auswertungs- oder Reporting-Funktion.

## Testprotokoll

- 2026-05-10 Europe/Berlin
  - Bereich: Produktiv-Pilot-Release-Kandidat `v0.1.0-pl1-rc1`
  - Befehle: `git diff --check`, `bash -n scripts/backup.sh scripts/restore.sh scripts/test-restore.sh`, `node --check app/public/service-worker.js`, `node --check app/public/assets/js/app.js`, `docker compose up -d --build`, `docker compose exec -T app composer install --no-interaction`, `docker compose exec -T app composer run lint`, `docker compose exec -T app php app/bin/migrate.php`, `docker compose exec -T app php app/bin/seed.php`, `docker compose exec -T app php app/bin/healthcheck.php`, HTTP-Smoke per `curl` fuer `/login`, `/dashboard`, `/manifest.json`, `/service-worker.js`, `/offline.html`, eingeloggten POST ohne CSRF, `BACKUP_TIMESTAMP=pl1-rc1-20260510-123236 bash scripts/backup.sh`, `bash scripts/restore.sh --dry-run backups/openhausakte-pl1-rc1-20260510-123236.tar.gz`, `bash scripts/test-restore.sh backups/openhausakte-pl1-rc1-20260510-123236.tar.gz`
  - Ergebnis: Diff-Check sauber; Shell- und JavaScript-Syntax gueltig; Docker-Build erfolgreich; Composer-Abhaengigkeiten unveraendert installiert; PHP-Lint erfolgreich; 13 Migrationen wurden idempotent uebersprungen; Seed laeuft mit lokalem Beispielpasswort-Hinweis; Healthcheck `ok`; `/login`, Manifest, Service Worker und Offline-Seite liefern 200; `/dashboard` leitet ohne Login nach `/login`; eingeloggter POST ohne CSRF liefert 403; Dashboard zeigt `OpenHausakte v0.1.0-pl1-rc1`; Backup, Dry-Run-Restore und isolierter Restore-Test erfolgreich
  - Offene Fehler: keine lokal reproduzierbaren; Zielhost-Deploy, HTTPS-Secure-Cookie-Pruefung sowie echte iOS-/Android-Installation und Kamera-/Dateiupload bleiben offen, bis der echte Docker-Host bereitsteht

- 2026-05-10 Europe/Berlin
  - Bereich: Benutzerverwaltung Build, Migrationen und Syntax
  - Befehle: `git status --short`, `git tag v0.1.0-mvp`, `docker compose up -d --build`, `docker compose up -d --no-build`, `docker compose exec -T app composer lint`, `docker compose exec -T app php app/bin/migrate.php` zweimal, frische Testdatenbank mit allen Migrationen zweimal, `app/bin/seed.php`, `bash -n scripts/backup.sh scripts/restore.sh scripts/test-restore.sh`, `git diff --check`
  - Ergebnis: MVP-Stand wurde als `v0.1.0-mvp` getaggt; der Build-Versuch blieb in dieser Umgebung beim Docker-Image-Metadata-Lookup haengen und wurde kontrolliert abgebrochen; die bereits gebauten Container laufen per `docker compose up -d --no-build`; PHP-Lint erfolgreich; Migration `012_add_user_management.sql` lief auf bestehender DB und wurde beim zweiten Lauf uebersprungen; frische Testdatenbank migrierte 12 Migrationen und Seed legte einen aktiven Admin an; Script-Syntax und Diff-Check sauber
  - Offene Fehler: Docker-Build konnte wegen Metadata-Lookup-Haenger in dieser lokalen Sitzung nicht abschliessend bestaetigt werden; App-Container und alle fachlichen Smokes liefen gegen das bestehende Image erfolgreich

- 2026-05-10 Europe/Berlin
  - Bereich: Benutzerverwaltung und Berechtigungen
  - Befehle: CSRF-Login als Admin; `/users`, `/users/create`, `/users/edit`, `/users/deactivate`, `/users/reset-password`; temporaere Benutzer `readonly`, `editor` und deaktiviert angelegt; Objektzuweisung auf ein Testobjekt; direkte fremde Objekt-/Geraete-/Druck-/Export-URLs; Dokumentdownload; Suche; POST ohne CSRF; Test-Fixtures per DB-Cleanup entfernt
  - Ergebnis: Admin kann Benutzer anlegen, bearbeiten, deaktivieren und Passwoerter setzen; letzter aktiver Admin kann nicht deaktiviert oder herabgestuft werden; deaktivierter Benutzer kann sich nicht anmelden; `must_change_password` erzwingt `/account/password`; `readonly` sieht keine Admin-/Schreibaktionen, kann eigene Dokumente herunterladen und eigene Objektakte exportieren, aber fremde Daten nicht abrufen; `editor` kann in zugewiesenem Objekt eine Timeline-Notiz anlegen; Suche leakt keine fremden Geraete
  - Offene Fehler: keine

- 2026-05-10 01:11 Europe/Berlin
  - Bereich: Feldtest-Haertung Build, Syntax und Migrationen
  - Befehle: `docker compose up -d --build`, `docker compose exec -T app composer lint`, `docker compose exec -T app php app/bin/migrate.php`, `bash -n scripts/backup.sh scripts/restore.sh scripts/test-restore.sh`
  - Ergebnis: Container laufen; keine PHP-Syntaxfehler; vorhandene Migrationen wurden idempotent uebersprungen; Shell-Syntax der Backup-/Restore-Scripts ist gueltig
  - Offene Fehler: keine

- 2026-05-10 01:11 Europe/Berlin
  - Bereich: Feldtest-Haertung Routen und Smoke
  - Befehle: Login per CSRF; Dashboard per `curl`; temporaere Inventarnummer `CODX-FIELD-INV-001` fuer ein bestehendes Testgeraet gesetzt und wieder entfernt; `/search?q=CODX-FIELD-INV-001`; HEAD und GET fuer `/documents/download?id=15` und `/objects/thumbnail?id=3`; QR-Link fuer Geraet; Geraete-/Raum-/Objektakte; Objekt-ZIP-Export; POST `/objects/delete` ohne CSRF; HEAD auf `/login`, `/search`, Druckakten und Export
  - Ergebnis: Login erfolgreich; Dashboard zeigt Objekt-/Raum-/Geraete-Kennzahlen; Suche findet Geraet ueber Inventarnummer; HEAD fuer Dokument und Thumbnail liefert HTTP 200 mit relevanten Headern und ohne Body; GET liefert weiterhin Dateiinhalt; ohne Login bleiben Datei-/Thumbnail-Routen geschuetzt; QR, Druckakten und ZIP-Export funktionieren; POST ohne CSRF liefert 403; HEAD-Smokes liefern 0 Body-Bytes
  - Offene Fehler: keine

- 2026-05-10 01:11 Europe/Berlin
  - Bereich: Restore-Haertung und isolierter Restore-Test
  - Befehle: `BACKUP_TIMESTAMP=field-hardening-... bash scripts/backup.sh`, Archivpruefung per `tar -tzf`, `bash scripts/restore.sh --dry-run backups/openhausakte-field-hardening-....tar.gz`, manipulierte Storage-Archive mit Symlink und unerwartetem Top-Level per Dry-Run, `bash scripts/test-restore.sh backups/openhausakte-field-hardening-....tar.gz`, `git diff --check`
  - Ergebnis: gueltiges Backup wurde akzeptiert und enthaelt keine `.env`; manipulierte Storage-Archive wurden abgelehnt; isolierter Restore-Test gegen separate Compose-Volumes erfolgreich; Haupt-App bleibt erreichbar; Diff-Check sauber
  - Offene Fehler: keine

- 2026-05-09 00:02 Europe/Berlin
  - Bereich: Mobile-First-UI-/Usability-Review
  - Befehle/Tools: `docker compose up -d --build`, Playwright-Fallback ausserhalb des Repos mit Viewports `375x667`, `768x1024`, `1024x768`, `docker compose exec -T app composer lint`, CSRF-Login-Smoke per `curl`, Dokumentdownload, QR-Links, Druckakten, HEAD-Pruefungen und POST ohne CSRF
  - Ergebnis: erfolgreich; keine horizontalen Overflows in den geprueften Viewports, keine Browser-Console-Fehler, Suche/Dokumentdownload/QR-Link/Druckakten funktionieren weiter, HEAD `/login` ohne Login liefert 200, HEAD `/search` ohne Login redirectet erwartungsgemaess nach `/login`, angemeldete Druckakten liefern 200, POST ohne CSRF liefert 403
  - Offene Fehler: keine
  - Hinweis: Der Browser-Plugin-Node-REPL war in dieser Sitzung nicht als Tool verfuegbar; visuelle Pruefung lief daher mit lokalem Playwright in `/tmp`, ohne Repo-Dateien zu erzeugen.

- 2026-05-08 23:48 Europe/Berlin
  - Bereich: Einfache globale Suche
  - Befehle: `docker compose up -d --build`, `docker compose exec -T app composer lint`, CSRF-Login und Suchpruefungen per `curl`, `HEAD /search?q=...`, POST ohne CSRF gegen `/objects`
  - Ergebnis: erfolgreich; `/search` ohne Login leitet nach `/login`, aktive Test-Objekte/Raeume/Geraete wurden gefunden, archivierte Testdaten wurden nicht angezeigt, leere Suche zeigt eine Meldung, HEAD liefert 200 ohne Body-Pfad, POST ohne CSRF liefert 403
  - Offene Fehler: keine

- 2026-05-08 23:54 Europe/Berlin
  - Bereich: Review-Fix globale Suche
  - Befehle: UI-/Workflow-/Code-Agent-Review, `docker compose exec -T app composer lint`, `git diff --check`, CSRF-Login-Smoke per `curl`, `GET /search?q=test`, `HEAD /search?q=test`, POST ohne CSRF gegen `/objects`
  - Ergebnis: erfolgreich; mobiles Header-Suchfeld laeuft nicht mehr durch feste Maximalbreite aus dem Viewport, Search-Smoke liefert 200, HEAD liefert 200 und POST ohne CSRF liefert 403
  - Offene Fehler: keine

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

- 2026-05-07 20:03 Europe/Berlin
  - Bereich: Docker-Build und Containerstart
  - Befehl: `docker compose up -d --build`
  - Ergebnis: Image gebaut, Container `web`, `app` und `db` laufen weiter; Web erreichbar auf `http://localhost:8081`
  - Offene Fehler: keine

- 2026-05-07 20:03 Europe/Berlin
  - Bereich: Migrationen auf bestehender Datenbank
  - Befehl: `docker compose exec -T app php app/bin/migrate.php`, danach erneut derselbe Befehl
  - Ergebnis: `005_add_rooms_is_active.sql` wurde ausgefuehrt; erneuter Lauf ueberspringt alle fuenf Migrationen
  - Offene Fehler: keine

- 2026-05-07 20:03 Europe/Berlin
  - Bereich: Migrationen auf leerer Testdatenbank
  - Befehl: temporaere Datenbank `openhausakte_migration_test` erstellt, `DB_DATABASE=openhausakte_migration_test php app/bin/migrate.php` zweimal ausgefuehrt, Testdatenbank danach entfernt
  - Ergebnis: alle fuenf Migrationen laufen auf leerer Datenbank; zweiter Lauf ueberspringt alle Migrationen
  - Offene Fehler: keine

- 2026-05-07 20:03 Europe/Berlin
  - Bereich: PHP-Syntax
  - Befehl: `docker compose exec -T app composer lint`
  - Ergebnis: keine PHP-Syntaxfehler in App-, Template- und Bin-Dateien
  - Offene Fehler: keine

- 2026-05-07 20:03 Europe/Berlin
  - Bereich: Login, Zugriffsschutz und CSRF
  - Befehl: Login per `curl` mit CSRF-Cookie gegen `/login`; `/objects` ohne Login; POST `/objects` ohne CSRF
  - Ergebnis: Login erfolgreich mit `302 Location: /dashboard`; `/objects` ohne Login leitet nach `/login`; POST ohne CSRF liefert HTTP 403
  - Offene Fehler: keine

- 2026-05-07 20:03 Europe/Berlin
  - Bereich: Objekt-CRUD
  - Befehl: Objekt per `curl` anlegen, anzeigen, bearbeiten und per POST `/objects/delete` archivieren
  - Ergebnis: Anlegen und Bearbeiten liefern Redirect zur Detailseite; Detailseite zeigt das Objekt; Archivierung setzt `objects.is_active` auf `0`
  - Offene Fehler: keine

- 2026-05-07 20:03 Europe/Berlin
  - Bereich: Raum-CRUD
  - Befehl: Raum per `curl` im Testobjekt anlegen, in Raumliste pruefen, bearbeiten und per POST `/rooms/delete` archivieren
  - Ergebnis: Anlegen und Bearbeiten liefern Redirect zur Raumliste; Raumliste zeigt den Raum; Archivierung setzt `rooms.is_active` auf `0`
  - Offene Fehler: keine

- 2026-05-07 20:11 Europe/Berlin
  - Bereich: Docker-Build und Containerstart
  - Befehl: `docker compose up -d --build`
  - Ergebnis: Image gebaut, Container `web`, `app` und `db` laufen weiter; Web erreichbar auf `http://localhost:8081`
  - Offene Fehler: keine

- 2026-05-07 20:11 Europe/Berlin
  - Bereich: Migrationen auf bestehender Datenbank
  - Befehl: `docker compose exec -T app php app/bin/migrate.php`, danach erneut derselbe Befehl
  - Ergebnis: `006_add_assets_is_active.sql` wurde ausgefuehrt; erneuter Lauf ueberspringt alle sechs Migrationen
  - Offene Fehler: keine

- 2026-05-07 20:11 Europe/Berlin
  - Bereich: Migrationen auf leerer Testdatenbank
  - Befehl: temporaere Datenbank `openhausakte_migration_test` erstellt, `DB_DATABASE=openhausakte_migration_test php app/bin/migrate.php` zweimal ausgefuehrt, Testdatenbank danach entfernt
  - Ergebnis: alle sechs Migrationen laufen auf leerer Datenbank; zweiter Lauf ueberspringt alle Migrationen
  - Offene Fehler: keine

- 2026-05-07 20:11 Europe/Berlin
  - Bereich: PHP-Syntax
  - Befehl: `docker compose exec -T app composer lint`
  - Ergebnis: keine PHP-Syntaxfehler in App-, Template- und Bin-Dateien
  - Offene Fehler: keine

- 2026-05-07 20:11 Europe/Berlin
  - Bereich: Login, Zugriffsschutz und CSRF
  - Befehl: Login per `curl` mit CSRF-Cookie gegen `/login`; `/assets?room_id=1` ohne Login; POST `/assets` ohne CSRF
  - Ergebnis: Login erfolgreich mit `302 Location: /dashboard`; `/assets` ohne Login leitet nach `/login`; POST ohne CSRF liefert HTTP 403
  - Offene Fehler: keine

- 2026-05-07 20:11 Europe/Berlin
  - Bereich: Geraete-CRUD
  - Befehl: Testobjekt und Testraum per `curl` angelegt, Geraet per `curl` angelegt, in Geraeteliste und Detailseite geprueft, bearbeitet und per POST `/assets/delete` archiviert
  - Ergebnis: Anlegen und Bearbeiten liefern Redirect zur Detailseite; Liste und Detailseite zeigen das Geraet; Archivierung setzt `assets.is_active` auf `0` und `status` auf `archived`; Testobjekt und Testraum wurden danach ebenfalls archiviert
  - Offene Fehler: keine

- 2026-05-07 20:51 Europe/Berlin
  - Bereich: Versionsstand vor Timeline
  - Befehl: `git add ...`, `git commit -m "Add asset management"`
  - Ergebnis: Asset-Verwaltung als Commit `53bda6e` gesichert; Arbeitsbaum danach sauber
  - Offene Fehler: keine

- 2026-05-07 20:51 Europe/Berlin
  - Bereich: Docker-Build und Containerstart
  - Befehl: `docker compose up -d --build`
  - Ergebnis: Image gebaut, Container `web`, `app` und `db` laufen weiter; Web erreichbar auf `http://localhost:8081`
  - Offene Fehler: keine

- 2026-05-07 20:51 Europe/Berlin
  - Bereich: Migrationen auf bestehender Datenbank
  - Befehl: `docker compose exec -T app php app/bin/migrate.php`, danach erneut derselbe Befehl
  - Ergebnis: `007_add_asset_events_is_active.sql` wurde ausgefuehrt; erneuter Lauf ueberspringt alle sieben Migrationen
  - Offene Fehler: keine

- 2026-05-07 20:51 Europe/Berlin
  - Bereich: Migrationen auf leerer Testdatenbank
  - Befehl: temporaere Datenbank `openhausakte_migration_test` erstellt, `DB_DATABASE=openhausakte_migration_test php app/bin/migrate.php` zweimal ausgefuehrt, Testdatenbank danach entfernt
  - Ergebnis: alle sieben Migrationen laufen auf leerer Datenbank; zweiter Lauf ueberspringt alle Migrationen
  - Offene Fehler: keine

- 2026-05-07 20:51 Europe/Berlin
  - Bereich: PHP-Syntax
  - Befehl: `docker compose exec -T app composer lint`
  - Ergebnis: keine PHP-Syntaxfehler in App-, Template- und Bin-Dateien
  - Offene Fehler: keine

- 2026-05-07 20:51 Europe/Berlin
  - Bereich: Login, Zugriffsschutz und CSRF
  - Befehl: Login per `curl` mit CSRF-Cookie gegen `/login`; `/asset-events/new?asset_id=1` ohne Login; POST `/asset-events` ohne CSRF
  - Ergebnis: Login erfolgreich mit `302 Location: /dashboard`; Timeline-Formular ohne Login leitet nach `/login`; POST ohne CSRF liefert HTTP 403
  - Offene Fehler: keine

- 2026-05-07 20:51 Europe/Berlin
  - Bereich: Ereignis-CRUD und Timeline
  - Befehl: Testobjekt, Testraum und Testgeraet per `curl` angelegt, Ereignis per `curl` angelegt, im Geraetedetail geprueft, bearbeitet und per POST `/asset-events/delete` archiviert
  - Ergebnis: Anlegen und Bearbeiten liefern Redirect zur Geraete-Detailseite; Timeline zeigt das Ereignis und die Aenderung; Archivierung setzt `asset_events.is_active` auf `0`; Testobjekt, Testraum und Testgeraet wurden danach ebenfalls archiviert
  - Offene Fehler: keine

- 2026-05-07 22:19 Europe/Berlin
  - Bereich: Docker-Build, Containerstart und Storage-Rechte
  - Befehl: `docker compose up -d --build`, danach `docker compose ps` und Pruefung von `app/storage`
  - Ergebnis: Image gebaut, Container `web`, `app` und `db` laufen; Web erreichbar auf `http://localhost:8081`; Storage-Unterordner im benannten Volume gehoeren `www-data`
  - Offene Fehler: keine

- 2026-05-07 22:19 Europe/Berlin
  - Bereich: Migrationen auf bestehender Datenbank
  - Befehl: `docker compose exec -T app php app/bin/migrate.php`, danach erneut derselbe Befehl
  - Ergebnis: `008_add_asset_documents_fields.sql` wurde ausgefuehrt; erneuter Lauf ueberspringt alle acht Migrationen
  - Offene Fehler: keine

- 2026-05-07 22:19 Europe/Berlin
  - Bereich: Migrationen auf leerer Testdatenbank
  - Befehl: temporaere Datenbank `openhausakte_migration_test` erstellt, `DB_DATABASE=openhausakte_migration_test php app/bin/migrate.php` zweimal ausgefuehrt, Testdatenbank danach entfernt
  - Ergebnis: alle acht Migrationen laufen auf leerer Datenbank; zweiter Lauf ueberspringt alle Migrationen
  - Offene Fehler: keine

- 2026-05-07 22:19 Europe/Berlin
  - Bereich: PHP-Syntax
  - Befehl: `docker compose exec -T app composer lint`
  - Ergebnis: keine PHP-Syntaxfehler in App-, Template- und Bin-Dateien
  - Offene Fehler: keine

- 2026-05-07 22:19 Europe/Berlin
  - Bereich: Login, Zugriffsschutz und CSRF
  - Befehl: Login per `curl` mit CSRF-Cookie gegen `/login`; `/documents/new?asset_id=1` und `/documents/download?id=1` ohne Login; POST `/documents` ohne CSRF
  - Ergebnis: Login erfolgreich mit `302 Location: /dashboard`; Dokumentenrouten ohne Login leiten nach `/login`; POST ohne CSRF liefert HTTP 403
  - Offene Fehler: keine

- 2026-05-07 22:19 Europe/Berlin
  - Bereich: Dokumenten-Upload, Download und Archivierung
  - Befehl: Testobjekt, Testraum und Testgeraet per `curl` angelegt, PNG-Datei hochgeladen, Geraetedetail geprueft, Download geprueft, `.php`-Upload getestet, Dokument per POST `/documents/delete` archiviert
  - Ergebnis: erlaubter Upload liefert Redirect und erscheint im Geraetedetail; Download liefert HTTP 200 mit `Content-Type: image/png`; verbotener `.php`-Upload erzeugt keinen Dokumenteintrag; Archivierung setzt `documents.is_active` auf `0` und blendet das Dokument aus; Testobjekte wurden danach archiviert
  - Offene Fehler: keine

- 2026-05-07 22:40 Europe/Berlin
  - Bereich: Docker-Build und Containerstart
  - Befehl: `docker compose up -d --build`, danach `docker compose ps`
  - Ergebnis: Image gebaut, Container `web`, `app` und `db` laufen; Web erreichbar auf `http://localhost:8081`
  - Offene Fehler: keine

- 2026-05-07 22:40 Europe/Berlin
  - Bereich: Migrationen auf bestehender Datenbank
  - Befehl: `docker compose exec -T app php app/bin/migrate.php`, danach erneut derselbe Befehl
  - Ergebnis: `009_ensure_maintenance_rules_fields.sql` wurde ausgefuehrt; erneuter Lauf ueberspringt alle neun Migrationen
  - Offene Fehler: keine

- 2026-05-07 22:40 Europe/Berlin
  - Bereich: Migrationen auf leerer Testdatenbank
  - Befehl: temporaere Datenbank `openhausakte_migration_test` erstellt, `DB_DATABASE=openhausakte_migration_test php app/bin/migrate.php` zweimal ausgefuehrt, Testdatenbank danach entfernt
  - Ergebnis: alle neun Migrationen laufen auf leerer Datenbank; zweiter Lauf ueberspringt alle Migrationen
  - Offene Fehler: keine

- 2026-05-07 22:40 Europe/Berlin
  - Bereich: PHP-Syntax
  - Befehl: `docker compose exec -T app composer lint`
  - Ergebnis: keine PHP-Syntaxfehler in App-, Template- und Bin-Dateien
  - Offene Fehler: keine

- 2026-05-07 22:40 Europe/Berlin
  - Bereich: Login, Zugriffsschutz und CSRF
  - Befehl: Login per `curl` mit CSRF-Cookie gegen `/login`; `/maintenance-rules/new?asset_id=1` ohne Login; POST `/maintenance-rules` ohne CSRF
  - Ergebnis: Login erfolgreich mit `302 Location: /dashboard`; Wartungsformular ohne Login leitet nach `/login`; POST ohne CSRF liefert HTTP 403
  - Offene Fehler: keine

- 2026-05-07 22:40 Europe/Berlin
  - Bereich: Wartungsregel-CRUD und Dashboard
  - Befehl: Testobjekt, Testraum und Testgeraet per `curl` angelegt, Wartungsregel mit `last_done_at` angelegt, im Geraetedetail geprueft, bearbeitet, Dashboard geprueft und per POST `/maintenance-rules/delete` archiviert
  - Ergebnis: Anlegen berechnet `next_due_at` korrekt; Bearbeiten aktualisiert Titel, Intervall und manuelles `next_due_at`; Dashboard zeigt faellige und demnaechst faellige Wartungsregeln; Archivierung setzt `maintenance_rules.is_active` auf `0` und blendet die Regel aus; Testobjekt wurde danach archiviert
  - Offene Fehler: keine

- 2026-05-07 23:12 Europe/Berlin
  - Bereich: Docker-Build und Containerstart
  - Befehl: `docker compose up -d --build`
  - Ergebnis: Image gebaut, Container `web`, `app` und `db` laufen; Web erreichbar auf `http://localhost:8081`
  - Offene Fehler: keine

- 2026-05-07 23:12 Europe/Berlin
  - Bereich: Migrationen auf bestehender Datenbank
  - Befehl: `docker compose exec -T app php app/bin/migrate.php`, danach erneut derselbe Befehl
  - Ergebnis: `010_add_maintenance_events_title.sql` wurde ausgefuehrt; erneuter Lauf ueberspringt alle zehn Migrationen
  - Offene Fehler: keine

- 2026-05-07 23:12 Europe/Berlin
  - Bereich: Migrationen auf leerer Testdatenbank
  - Befehl: temporaere Datenbank `openhausakte_migration_test` erstellt, `DB_DATABASE=openhausakte_migration_test php app/bin/migrate.php` zweimal ausgefuehrt, Testdatenbank danach entfernt
  - Ergebnis: alle zehn Migrationen laufen auf leerer Datenbank; zweiter Lauf ueberspringt alle Migrationen
  - Offene Fehler: keine

- 2026-05-07 23:12 Europe/Berlin
  - Bereich: PHP-Syntax
  - Befehl: `docker compose exec -T app composer lint`
  - Ergebnis: keine PHP-Syntaxfehler in App-, Template- und Bin-Dateien
  - Offene Fehler: keine

- 2026-05-07 23:12 Europe/Berlin
  - Bereich: Login, Zugriffsschutz und CSRF
  - Befehl: Login per `curl` mit CSRF-Cookie gegen `/login`; `/maintenance-rules/complete?id=...` ohne Login; POST `/maintenance-rules/complete` ohne CSRF
  - Ergebnis: Login erfolgreich mit `302 Location: /dashboard`; Erledigen-Formular ohne Login leitet nach `/login`; POST ohne CSRF liefert HTTP 403
  - Offene Fehler: keine

- 2026-05-07 23:12 Europe/Berlin
  - Bereich: Wartung erledigen, Timeline und Dashboard
  - Befehl: Testobjekt, Testraum, Testgeraet und faellige Wartungsregel als Fixture angelegt; Wartung per `curl` mit Datum, Titel, Notiz und Kosten `12,34` erledigt; Datenbank, Geraetedetail und Dashboard geprueft
  - Ergebnis: `maintenance_rules.last_done_at` wurde auf `2026-05-07` gesetzt, `next_due_at` auf `2026-05-17` berechnet, `maintenance_events` und `asset_events` wurden erzeugt, Geraetedetail zeigt Wartungshistorie und Timeline-Ereignis, Dashboard zeigt die Regel nicht mehr als faellig und als demnaechst faellig; Testobjekt wurde danach archiviert
  - Offene Fehler: keine

- 2026-05-07 23:28 Europe/Berlin
  - Bereich: Docker-Build und Containerstart
  - Befehl: `docker compose up -d --build`
  - Ergebnis: Image gebaut, Container `web`, `app` und `db` laufen; Web erreichbar auf `http://localhost:8081`
  - Offene Fehler: keine

- 2026-05-07 23:28 Europe/Berlin
  - Bereich: PHP-Syntax
  - Befehl: `docker compose exec -T app composer lint`
  - Ergebnis: keine PHP-Syntaxfehler in App-, Template- und Bin-Dateien
  - Offene Fehler: keine

- 2026-05-07 23:28 Europe/Berlin
  - Bereich: HEAD-Routing
  - Befehl: `curl -I http://localhost:8081/`, `curl -I http://localhost:8081/login`, `curl -I http://localhost:8081/dashboard`, zusaetzlich Roh-HEAD auf `/login` zur Body-Pruefung
  - Ergebnis: HEAD `/` liefert `302 Location: /login` statt 404, HEAD `/login` liefert `200`, HEAD `/dashboard` liefert `302 Location: /login`, HEAD `/login` hat `0` Body-Bytes
  - Offene Fehler: keine

- 2026-05-07 23:28 Europe/Berlin
  - Bereich: Login- und CSRF-Regression
  - Befehl: Login-Seite per GET geladen, Login per POST mit CSRF gegen `/login`, geschuetztes Dashboard aufgerufen, POST `/objects` ohne CSRF getestet
  - Ergebnis: Login-Formular wird per GET ausgeliefert, Login-POST liefert `302 Location: /dashboard`, Dashboard ist danach mit HTTP 200 erreichbar, POST ohne CSRF liefert weiterhin HTTP 403
  - Offene Fehler: keine

- 2026-05-07 23:42 Europe/Berlin
  - Bereich: Docker-Build und Containerstart
  - Befehl: `docker compose up -d --build`
  - Ergebnis: Image gebaut, Container `web`, `app` und `db` laufen; Web erreichbar auf `http://localhost:8081`
  - Offene Fehler: keine

- 2026-05-07 23:42 Europe/Berlin
  - Bereich: PHP-Syntax
  - Befehl: `docker compose exec -T app composer lint`
  - Ergebnis: keine PHP-Syntaxfehler in App-, Template- und Bin-Dateien, inklusive `AppVersion`
  - Offene Fehler: keine

- 2026-05-07 23:42 Europe/Berlin
  - Bereich: Version, Login, CSRF und HEAD-Regression
  - Befehl: `curl`-Pruefung fuer `/login`, Login-POST mit CSRF, `/dashboard`, POST `/objects` ohne CSRF sowie `curl -I` fuer `/`, `/login` und `/dashboard`
  - Ergebnis: Login zeigt `OpenHausakte v0.1.0-dev` ohne Build-Hinweis; nach Login zeigt das Layout zusaetzlich `Build ...`; Dashboard liefert HTTP 200; POST ohne CSRF liefert HTTP 403; HEAD-Verhalten bleibt unveraendert korrekt
  - Offene Fehler: keine

- 2026-05-07 23:42 Europe/Berlin
  - Bereich: Rendered UI / Tablet-Layout
  - Befehl: Playwright-Fallback gegen `http://localhost:8081` mit Viewports `375x667`, `768x1024` und `1024x768`; Screenshots unter `/tmp/openhausakte-*.png`
  - Ergebnis: Login ist mobil und auf Tablet horizontal zentriert; Version ist vor Login sichtbar; Dashboard nutzt auf Tablet 720px Inhaltsbreite, Build-Hinweis ist nach Login vorhanden; keine horizontale Scrollbar; keine relevanten Console-Fehler
  - Offene Fehler: Browser-Plugin-Node-REPL war in dieser Sitzung nicht als Tool verfuegbar, daher Playwright-Fallback ausserhalb des Repos genutzt

- 2026-05-08 00:00 Europe/Berlin
  - Bereich: Docker-Build und Containerstart
  - Befehl: `docker compose up -d --build`
  - Ergebnis: Image gebaut, Container `web`, `app` und `db` laufen; Web erreichbar auf `http://localhost:8081`
  - Offene Fehler: keine

- 2026-05-08 00:00 Europe/Berlin
  - Bereich: PHP-Syntax
  - Befehl: `docker compose exec -T app composer lint`
  - Ergebnis: keine PHP-Syntaxfehler in App-, Template- und Bin-Dateien, inklusive QR-Controller, QR-Service und QR-Template
  - Offene Fehler: keine

- 2026-05-08 00:00 Europe/Berlin
  - Bereich: QR-Flows, Login und Zugriffsschutz
  - Befehl: Login per `curl` mit CSRF; Raumansicht `/assets?room_id=3`, Geraetedetail `/assets/show?id=2`, Druckansichten `/qr/room/print?id=3` und `/qr/asset/print?id=2`, QR-Token-Routen, ungueltiger Token und POST `/objects` ohne CSRF geprueft
  - Ergebnis: Login erfolgreich; Raum- und Geraeteseiten zeigen QR-Code-Abschnitte; beide Druckansichten zeigen Titel, SVG-QR-Code, Klartext und Link; eingeloggte QR-Links leiten auf die passende Zielseite; ungueltiger Token liefert HTTP 404; POST ohne CSRF liefert HTTP 403
  - Offene Fehler: keine

- 2026-05-08 00:00 Europe/Berlin
  - Bereich: QR-Redirect-Back und HEAD-Regression
  - Befehl: QR-Link ausgeloggt aufgerufen, danach mit derselben Session eingeloggt und Weiterleitung verfolgt; `curl -I http://localhost:8081/`, `/login`, `/dashboard` und `/qr/asset?token=...`
  - Ergebnis: Ausgeloggter QR-Link leitet nach `/login`; Login leitet danach sicher auf den urspruenglichen internen QR-Link und weiter zur Geraeteseite; HEAD `/`, `/dashboard` und QR-Link leiten nach `/login`, HEAD `/login` liefert HTTP 200
  - Offene Fehler: keine

- 2026-05-08 00:00 Europe/Berlin
  - Bereich: Rendered UI / QR-Code-Anzeige
  - Befehl: Playwright-Screenshot-Fallback mit eingeloggter Storage-State auf `/assets?room_id=3`, `/assets/show?id=2`, `/qr/asset/print?id=2` bei `768x1024` und Raumansicht bei `375x667`
  - Ergebnis: QR-Bloecke und Druckansicht rendern sichtbar mit SVG; Tablet- und Mobile-Screenshots zeigen keine offensichtliche horizontale Ueberdehnung; Screenshots liegen unter `/tmp/openhausakte-qr-*.png`
  - Offene Fehler: Browser-Plugin-Node-REPL war in dieser Sitzung nicht als Tool verfuegbar, daher Playwright-Fallback ausserhalb des Repos genutzt

- 2026-05-08 00:17 Europe/Berlin
  - Bereich: Docker-Build und Containerstart
  - Befehl: `docker compose up -d --build`
  - Ergebnis: Image gebaut, Container `web`, `app` und `db` laufen; Web erreichbar auf `http://localhost:8081`
  - Offene Fehler: keine

- 2026-05-08 00:17 Europe/Berlin
  - Bereich: PHP-Syntax
  - Befehl: `docker compose exec -T app composer lint`
  - Ergebnis: keine PHP-Syntaxfehler, inklusive gehaertetem `QrCodeService`
  - Offene Fehler: keine

- 2026-05-08 00:17 Europe/Berlin
  - Bereich: QR-Basis-URL und Reverse-Proxy-Fallback
  - Befehl: `QrCodeService::absoluteUrl()` im App-Container mit bestehender `.env`, mit `APP_URL=https://hausakte.example.test` und mit leerem `APP_URL` plus `X-Forwarded-Proto=https`/`X-Forwarded-Host=proxy.example.test`
  - Ergebnis: lokale `.env` erzeugt `http://localhost:8081/...`; gesetztes `APP_URL` erzeugt `https://hausakte.example.test/...` ohne `localhost`; Fallback mit Forwarded-Headern erzeugt `https://proxy.example.test/...`
  - Offene Fehler: keine

- 2026-05-08 00:17 Europe/Berlin
  - Bereich: QR-Flows, Login und CSRF
  - Befehl: Login per `curl` mit CSRF; Raumansicht und Geraetedetail geprueft; QR-Link fuer Raum und Geraet eingeloggt aufgerufen; ungueltiger Token und POST `/objects` ohne CSRF getestet
  - Ergebnis: Login erfolgreich; Raum- und Geraete-QR-Bloecke sichtbar; QR-Links leiten korrekt nach `/assets?room_id=3` und `/assets/show?id=2`; ungueltiger Token liefert HTTP 404; POST ohne CSRF liefert HTTP 403
  - Offene Fehler: keine

- 2026-05-08 00:17 Europe/Berlin
  - Bereich: Docker-Neustart und QR-Token-Stabilitaet
  - Befehl: `docker compose restart`, danach `assets.qr_token` fuer Testgeraet `id=2` aus der DB gelesen und denselben QR-Link erneut aufgerufen
  - Ergebnis: QR-Token blieb unveraendert und QR-Link leitete nach Neustart weiterhin korrekt auf `/assets/show?id=2`
  - Offene Fehler: keine

- 2026-05-08 00:17 Europe/Berlin
  - Bereich: QR-Redirect-Back und archivierte Datensaetze
  - Befehl: QR-Link ausgeloggt aufgerufen, Login mit derselben Session durchgefuehrt und Weiterleitung verfolgt; temporaere archivierte Raum-/Geraete-Fixtures angelegt und per QR aufgerufen; Fixtures danach entfernt
  - Ergebnis: Ausgeloggter QR-Link leitet nach `/login`, nach Login weiter zum urspruenglichen QR-Ziel und zur Geraeteseite; archivierter Raum-QR und archivierter Geraete-QR liefern HTTP 404
  - Offene Fehler: keine

- 2026-05-08 00:17 Europe/Berlin
  - Bereich: HEAD-Regression
  - Befehl: `curl -I http://localhost:8081/`, `/login`, `/dashboard` und `/qr/asset?token=...`
  - Ergebnis: HEAD `/`, `/dashboard` und QR-Link leiten nach `/login`; HEAD `/login` liefert HTTP 200
  - Offene Fehler: keine

- 2026-05-08 02:11 Europe/Berlin
  - Bereich: Agenten-Review und Fixes
  - Befehl: Review-Agent, UI-Agent und Workflow-Agent gestartet; Review-Agent-Befunde ausgewertet; UI-/Workflow-Agenten nach Timeout ohne Ergebnis geschlossen; technische UI-/Workflow-Pruefungen lokal erneut ausgefuehrt
  - Ergebnis: Review-Agent fand drei Befunde zu rohen Forwarded-Headern, fehlerhafter `APP_URL` und Hostvalidierung; alle drei wurden behoben. UI-/Workflow-Regressionspruefungen blieben gruen.
  - Offene Fehler: keine

- 2026-05-08 02:11 Europe/Berlin
  - Bereich: Regression nach Review-Fixes
  - Befehl: `docker compose up -d --build`, `docker compose exec -T app composer lint`, QR-Basis-URL-Tests, Login/QR/CSRF, `docker compose restart`, QR-Redirect-Back, archivierte QR-Fixtures und HEAD-Checks erneut ausgefuehrt
  - Ergebnis: Build und Lint erfolgreich; `APP_URL=https://hausakte.example.test` erzeugt kein `localhost`; ungueltige `APP_URL` wird abgelehnt; Forwarded-Fallback erzeugt HTTPS-Proxy-URL; QR-Flows, Redirect-Back, Neustart-Token-Stabilitaet, archivierte QR-404, HEAD und CSRF funktionieren weiterhin
  - Offene Fehler: keine

- 2026-05-08 20:05 Europe/Berlin
  - Bereich: Docker-Build und PHP-Syntax
  - Befehl: `docker compose up -d --build`, `docker compose exec -T app composer lint`
  - Ergebnis: Image gebaut, Container `web`, `app` und `db` laufen; keine PHP-Syntaxfehler, inklusive neuer Geraeteakten-Druckansicht
  - Offene Fehler: keine

- 2026-05-08 20:05 Europe/Berlin
  - Bereich: Geraeteakte-Druckansicht, Login und Inhalte
  - Befehl: Testobjekt, Testraum und Testgeraet mit Dokument, Timeline-Eintrag, Wartungsregel und zwei erledigten Wartungen temporaer angelegt; Login per `curl` mit CSRF; `/assets/print?id=...` abgerufen und Inhalte geprueft
  - Ergebnis: Login erfolgreich; Druckansicht liefert HTTP 200 und enthaelt Geraet, Objekt/Raum, Hersteller, Seriennummer, Dokumentliste, Timeline, Wartungsregel, zwei erledigte Wartungen sowie QR-Link zur Geraeteseite
  - Offene Fehler: keine

- 2026-05-08 20:05 Europe/Berlin
  - Bereich: Zugriffsschutz, HEAD und Archivierung
  - Befehl: `/assets/print?id=...` ohne Login, HEAD auf Druckansicht, POST `/objects` ohne CSRF, archiviertes Testgeraet per Druckansicht, danach Testdaten bereinigt; zusaetzlich HEAD `/`, `/login`, `/dashboard`
  - Ergebnis: Ausgeloggte Druckansicht leitet nach `/login`; HEAD auf Druckansicht liefert HTTP 200; POST ohne CSRF liefert HTTP 403; archiviertes Geraet liefert HTTP 404; HEAD `/` und `/dashboard` leiten nach `/login`, HEAD `/login` liefert HTTP 200
  - Offene Fehler: keine

- 2026-05-08 20:20 Europe/Berlin
  - Bereich: Docker-Build und PHP-Syntax
  - Befehl: `docker compose up -d --build`, `docker compose exec -T app composer lint`
  - Ergebnis: Image gebaut, Container `web`, `app` und `db` laufen; keine PHP-Syntaxfehler, inklusive neuer Raumakten-Druckansicht
  - Offene Fehler: keine

- 2026-05-08 20:20 Europe/Berlin
  - Bereich: Raumakte-Druckansicht, Login und Inhalte
  - Befehl: Testobjekt, Testraum, zwei aktive Testgeraete, ein archiviertes Testgeraet sowie faellige und demnaechst faellige Wartungen temporaer angelegt; Login per `curl` mit CSRF; `/rooms/print?id=...` und `/assets?room_id=...` abgerufen
  - Ergebnis: Login erfolgreich; Raumakte liefert HTTP 200 und enthaelt Raumdaten, Raum-QR-Link, aktive Geraete, Links zu Geraeteakten, naechste Wartung je Geraet und Raum-Wartungsuebersichten; der Button `Raumakte drucken` ist in der Raum-Geraeteliste sichtbar
  - Offene Fehler: keine

- 2026-05-08 20:20 Europe/Berlin
  - Bereich: Zugriffsschutz, HEAD, Archivierung und Fixture-Bereinigung
  - Befehl: `/rooms/print?id=...` ohne Login, HEAD auf Raumakte, POST `/objects` ohne CSRF, archivierter Testraum per Raumakte, Inhaltspruefung auf ausgeblendetes archiviertes Geraet, danach Testdaten bereinigt
  - Ergebnis: Ausgeloggte Raumakte leitet nach `/login`; HEAD auf Raumakte liefert HTTP 200; POST ohne CSRF liefert HTTP 403; archivierter Raum liefert HTTP 404; archiviertes Geraet und dessen Wartung erscheinen nicht; Test-Fixtures wurden vollstaendig entfernt
  - Offene Fehler: keine

- 2026-05-08 20:36 Europe/Berlin
  - Bereich: Docker-Build, PHP-Syntax und Migrationen
  - Befehl: `docker compose up -d --build`, `docker compose exec -T app composer lint`, `docker compose exec -T app php app/bin/migrate.php` zweimal
  - Ergebnis: Container laufen; keine PHP-Syntaxfehler; `011_add_object_thumbnail_fields.sql` wurde auf der bestehenden DB einmal ausgefuehrt und beim zweiten Lauf uebersprungen
  - Offene Fehler: keine

- 2026-05-08 20:36 Europe/Berlin
  - Bereich: Frische Migrationsdatenbank
  - Befehl: temporaere Datenbank `openhausakte_thumbnail_migration_test_*` erstellt, alle Migrationen zweimal mit `DB_DATABASE=... php app/bin/migrate.php` ausgefuehrt, Testdatenbank danach entfernt
  - Ergebnis: alle Migrationen inklusive `011_add_object_thumbnail_fields.sql` laufen auf leerer Datenbank; zweiter Lauf ueberspringt alle Migrationen
  - Offene Fehler: keine

- 2026-05-08 20:36 Europe/Berlin
  - Bereich: Objekt-Thumbnails, Uploadvalidierung und Zugriffsschutz
  - Befehl: Login per CSRF; Objekt ohne Thumbnail angelegt; Objekt mit PNG-Thumbnail angelegt; Objektliste und `/objects/thumbnail?id=...` geprueft; Thumbnail beim Bearbeiten ersetzt; PHP-Datei und zu grosse PNG-Datei abgelehnt; Thumbnail-Route ohne Login, POST `/objects` ohne CSRF und Container-Neustart geprueft
  - Ergebnis: Objektliste zeigt Platzhalter bzw. geschuetztes Thumbnail; Thumbnail-Route liefert angemeldet HTTP 200 mit `image/png`, ohne Login Redirect nach `/login`; Ersatz aktualisiert den gespeicherten Dateinamen und entfernt die alte Datei; verbotene/zu grosse Uploads erzeugen kein Objekt; POST ohne CSRF liefert HTTP 403; nach Container-Neustart bleibt das Thumbnail abrufbar
  - Offene Fehler: keine

- 2026-05-08 20:36 Europe/Berlin
  - Bereich: Fixture-Bereinigung
  - Befehl: Testobjekte `Thumb % Fixture` und zugehoerige Dateien unter `app/storage/uploads/thumbnails/objects` entfernt, danach DB- und Dateisystemzaehlung geprueft
  - Ergebnis: keine Thumbnail-Testobjekte und keine Test-Thumbnail-Dateien verblieben
  - Offene Fehler: keine

- 2026-05-08 21:01 Europe/Berlin
  - Bereich: Docker-Build, GD/WebP und PHP-Syntax
  - Befehl: `docker compose up -d --build`, `docker compose exec -T app php -r 'echo function_exists("imagecreatefromwebp") ? "webp-ok" : "webp-missing";'`, `docker compose exec -T app composer lint`
  - Ergebnis: Image mit GD/WebP-Unterstuetzung gebaut, Container `web`, `app` und `db` laufen; WebP-Funktion ist verfuegbar; finaler Lintlauf nach Bereinigung der Testdateien ohne PHP-Syntaxfehler
  - Offene Fehler: keine

- 2026-05-08 21:01 Europe/Berlin
  - Bereich: Migrationen
  - Befehl: `docker compose exec -T app php app/bin/migrate.php`
  - Ergebnis: keine neue Migration noetig; alle vorhandenen Migrationen inklusive `011_add_object_thumbnail_fields.sql` wurden uebersprungen
  - Offene Fehler: keine

- 2026-05-08 21:01 Europe/Berlin
  - Bereich: Automatische Thumbnail-Verkleinerung, Uploadvalidierung und Zugriffsschutz
  - Befehl: Login per CSRF; grosses JPG mit ca. 10 MB hochgeladen; WEBP hochgeladen; PHP-Datei und beschaedigtes JPG getestet; Thumbnail beim Bearbeiten ersetzt; `/objects/thumbnail?id=...` angemeldet und ohne Login geprueft; POST `/objects` ohne CSRF getestet; `docker compose restart` und erneuter Thumbnail-Abruf
  - Ergebnis: grosses JPG wurde als `image/jpeg` gespeichert, auf maximal 1600 px Kantenlaenge verkleinert und blieb unter 5 MB; WEBP wurde akzeptiert und als JPEG normalisiert; PHP-Datei und beschaedigtes JPG erzeugten kein aktives Objekt; Ersetzen wechselte den gespeicherten Dateinamen und entfernte die alte Datei; Thumbnail-Route liefert angemeldet HTTP 200 `image/jpeg`, ohne Login Redirect nach `/login`; POST ohne CSRF liefert HTTP 403; nach Container-Neustart blieb das Thumbnail abrufbar
  - Offene Fehler: keine

- 2026-05-08 21:01 Europe/Berlin
  - Bereich: Fixture-Bereinigung
  - Befehl: temporaere Testobjekte `Resize Thumb Test %`, zugehoerige Thumbnail-Dateien und lokal erzeugte Host-Testbilder entfernt
  - Ergebnis: Thumbnail-Testobjekte und Testdateien wurden entfernt
  - Offene Fehler: keine

- 2026-05-08 22:41 Europe/Berlin
  - Bereich: Docker-Build, EXIF/GD und PHP-Syntax
  - Befehl: `docker compose up -d --build`, `docker compose exec -T app php -r 'echo function_exists("exif_read_data") ? "exif-ok" : "exif-missing";'`, `docker compose exec -T app composer update --lock --no-scripts --no-interaction`, `docker compose exec -T app composer lint`
  - Ergebnis: Image mit `ext-exif` gebaut; `exif_read_data` ist verfuegbar; Composer-Lock wurde zur neuen Extension-Anforderung synchronisiert; keine PHP-Syntaxfehler
  - Offene Fehler: keine

- 2026-05-08 22:41 Europe/Berlin
  - Bereich: EXIF-Orientation bei Objekt-Thumbnails
  - Befehl: Test-JPEG mit EXIF Orientation `6` erzeugt, per Login/CSRF als Objekt-Thumbnail hochgeladen, gespeicherte JPEG-Masse per `getimagesize()` geprueft und Thumbnail-Route abgerufen
  - Ergebnis: Eingangsbild mit Pixelmass `800x1200` und Orientation `6` wurde als korrekt ausgerichtetes Thumbnail `1200x800` gespeichert; `/objects/thumbnail?id=...` lieferte HTTP 200 `image/jpeg`
  - Offene Fehler: keine

- 2026-05-08 22:41 Europe/Berlin
  - Bereich: Migrationen, CSRF und Bereinigung
  - Befehl: `docker compose exec -T app php app/bin/migrate.php`, eingeloggter POST `/objects` ohne CSRF, Entfernen des temporaeren Testobjekts und der Testdateien
  - Ergebnis: keine neue Migration noetig, alle vorhandenen Migrationen wurden uebersprungen; POST ohne CSRF liefert HTTP 403; Testdaten wurden entfernt
  - Offene Fehler: keine

- 2026-05-08 23:08 Europe/Berlin
  - Bereich: Docker-Build, EXIF/GD und PHP-Syntax
  - Befehl: `docker compose up -d --build`, `docker compose exec -T app php -r 'echo function_exists("exif_read_data") ? "exif-ok" : "exif-missing";'`, `docker compose exec -T app composer lint`
  - Ergebnis: Container laufen; `exif_read_data` ist verfuegbar; keine PHP-Syntaxfehler
  - Offene Fehler: keine

- 2026-05-08 23:08 Europe/Berlin
  - Bereich: Geraete-Dokumentbildnormalisierung
  - Befehl: Login per CSRF; Testobjekt, Testraum und Testgeraet angelegt; grosses JPG, JPEG mit EXIF Orientation `6`, PNG, WEBP und PDF als Geraete-Dokumente hochgeladen; `.php` und beschaedigtes JPG getestet; Downloads und Metadaten geprueft
  - Ergebnis: JPG/PNG/WEBP wurden als `image/jpeg` mit zufaelligem `.jpg`-Dateinamen gespeichert; grosses JPG wurde verkleinert, EXIF-Orientation wurde angewendet, PNG/WEBP wurden auf weissem Hintergrund nach JPEG normalisiert; PDF blieb `application/pdf`; `.php` und beschaedigtes JPG wurden abgelehnt; normalisierte Bilddownloads liefern `image/jpeg` und sinnvolle `.jpg`-Headerdateinamen
  - Offene Fehler: keine

- 2026-05-08 23:08 Europe/Berlin
  - Bereich: Zugriffsschutz, Migrationen und Bereinigung
  - Befehl: Download ohne Login, eingeloggter POST `/documents` ohne CSRF, `docker compose exec -T app php app/bin/migrate.php`, anschliessend Testdokumente, Testgeraet, Testraum, Testobjekt und lokale Testdateien entfernt
  - Ergebnis: Download ohne Login leitet nach `/login`; POST ohne CSRF liefert HTTP 403; Migrationen bleiben idempotent und werden uebersprungen; Test-Fixtures und Testdateien wurden bereinigt
  - Offene Fehler: keine

- 2026-05-08 23:08 Europe/Berlin
  - Bereich: Druckbare Raumakte Verifikation
  - Befehl: `git status --short`, `git log -3 --oneline`, `docker compose up -d --build`, `docker compose exec -T app composer lint`; danach Testobjekt, aktiver Testraum, zwei aktive Testgeraete, ein archiviertes Testgeraet sowie faellige und demnaechst faellige Wartungen temporaer angelegt
  - Ergebnis: Arbeitsbaum war vorab sauber; aktueller HEAD ist `f07916f Normalize image uploads`; Build und Lint erfolgreich; `/rooms/print?id=...` liefert angemeldet HTTP 200, ohne Login HTTP 302 nach `/login`, fuer archivierten Raum HTTP 404 und per HEAD angemeldet HTTP 200
  - Offene Fehler: keine

- 2026-05-08 23:08 Europe/Berlin
  - Bereich: Raumakte Inhalte, CSRF und Bereinigung
  - Befehl: Raumakte-HTML und Raum-Geraeteliste per `curl` geprueft; POST `/rooms/delete` ohne CSRF getestet; Test-Fixtures danach entfernt
  - Ergebnis: Raumakte enthaelt Objektname, Raumname, Beschreibung, Raum-QR-Link, aktive Geraete, Links zu `/assets/print?id=...`, naechste Wartung je Geraet sowie faellige/demnaechst faellige Wartungen; archiviertes Geraet und dessen Wartung erscheinen nicht; Button `Raumakte drucken` ist in `/assets?room_id=...` sichtbar; POST ohne CSRF liefert HTTP 403; Test-Fixtures wurden bereinigt
  - Offene Fehler: keine

- 2026-05-08 23:25 Europe/Berlin
  - Bereich: Agenten-Review
  - Befehl: UI-Agent, Workflow-Agent und Code-Review-Agent auf die uncommitted Bildnormalisierungs-Aenderungen angesetzt
  - Ergebnis: Findings zu Bilddimensionen vor GD-Decoding, Dokumentdatei-Cleanup bei DB-Fehlern, teilweise gespeicherten Objektbearbeitungen, unklarer Dokumentanzeige fuer normalisierte Bilder, fehlendem Upload-Hinweis und langen mobilen Dateinamen wurden umgesetzt
  - Offene Fehler: keine

- 2026-05-08 23:25 Europe/Berlin
  - Bereich: Review-Fix Regression
  - Befehl: `docker compose up -d --build`, `docker compose exec -T app composer lint`, Login per CSRF, Geraete-Dokumentuploads fuer grosses JPG, PNG, WEBP und PDF, Ablehnung von `.php` und Bild mit zu grosser Kante, Download-Header, Download ohne Login, POST ohne CSRF
  - Ergebnis: Build und Lint erfolgreich; JPG/PNG/WEBP werden als `image/jpeg` mit `.jpg` gespeichert und auf maximal 2400 px Kantenlaenge gebracht; PDF bleibt `application/pdf`; uebergrosse Bildabmessung erzeugt Flash-Fehler ohne Dokumenteintrag; Dokumentliste zeigt `als JPG optimiert`; Download ohne Login leitet nach `/login`; POST ohne CSRF liefert HTTP 403
  - Offene Fehler: keine

- 2026-05-08 23:25 Europe/Berlin
  - Bereich: Fixture-Bereinigung
  - Befehl: temporaere Review-Testobjekte, Testraeume, Testgeraete, Dokumentdateien und lokale Testbilder entfernt
  - Ergebnis: Test-Fixtures und Testdateien wurden bereinigt
  - Offene Fehler: keine

- 2026-05-08 23:30 Europe/Berlin
  - Bereich: Druckbare Objektakte Build, Migrationen und Syntax
  - Befehl: `docker compose up -d --build`, `docker compose exec -T app composer lint`, `docker compose exec -T app php app/bin/migrate.php`
  - Ergebnis: Container laufen; keine PHP-Syntaxfehler; keine neue Migration noetig, alle vorhandenen Migrationen wurden uebersprungen
  - Offene Fehler: keine

- 2026-05-08 23:30 Europe/Berlin
  - Bereich: Objektakte Zugriffsschutz und Inhalte
  - Befehl: Login per CSRF; temporaeres Testobjekt mit Thumbnail, aktivem Raum, aktivem Geraet, archiviertem Raum, archiviertem Geraet sowie faelliger und demnaechst faelliger Wartung angelegt; `/objects/print?id=...`, `/rooms/print?id=...`, `/assets/print?id=...`, `/objects/thumbnail?id=...`, HEAD auf `/objects/print?id=...` und POST `/objects/delete` ohne CSRF per `curl` geprueft
  - Ergebnis: Objektakte liefert angemeldet HTTP 200, ohne Login HTTP 302 nach `/login`, fuer archiviertes Objekt HTTP 404 und per HEAD HTTP 200 mit 0 Body-Bytes; aktive Raeume und Geraete, Links zu Raum-/Geraeteakten, Thumbnail-Link sowie faellige/demnaechst faellige Wartungen sind sichtbar; archivierter Raum, archiviertes Geraet und deren Wartungen erscheinen nicht; verlinkte Raum-/Geraeteakten liefern HTTP 200; Thumbnail liefert `image/jpeg`; POST ohne CSRF liefert HTTP 403
  - Offene Fehler: keine

- 2026-05-08 23:30 Europe/Berlin
  - Bereich: Objektakte Fixture-Bereinigung
  - Befehl: temporaere Objektakte-Testobjekte, Raeume, Geraete, Wartungsregeln und Thumbnail-Datei entfernt
  - Ergebnis: Test-Fixtures wurden vollstaendig bereinigt
  - Offene Fehler: keine

- 2026-05-08 23:24 Europe/Berlin
  - Bereich: Backup-/Restore-Scripts Build und Syntax
  - Befehl: `docker compose up -d --build`, `bash -n scripts/backup.sh`, `bash -n scripts/restore.sh`, `docker compose exec -T app composer lint`
  - Ergebnis: Container laufen; Shell-Syntax der Scripts ist gueltig; keine PHP-Syntaxfehler
  - Offene Fehler: keine

- 2026-05-08 23:24 Europe/Berlin
  - Bereich: Backup-Erzeugung und Archivpruefung
  - Befehl: `BACKUP_TIMESTAMP=codex-test-... bash scripts/backup.sh`, danach Pruefung von `database.sql`, `storage.tar.gz`, Gesamtarchiv und Archivinhalt per `tar -tzf`
  - Ergebnis: Zeitstempel-Verzeichnis und `.tar.gz`-Archiv wurden unter `backups/` erzeugt; `database.sql` ist vorhanden und nicht leer; `storage.tar.gz` ist lesbar und enthaelt `app/storage`; Gesamtarchiv ist lesbar; `.env` ist nicht enthalten
  - Offene Fehler: keine

- 2026-05-08 23:24 Europe/Berlin
  - Bereich: Restore-Dry-Run und App-Regression
  - Befehl: `bash scripts/restore.sh --dry-run backups/openhausakte-codex-test-....tar.gz`; danach Login-Seite, Login per CSRF, Dashboard und POST `/objects/delete` ohne CSRF per `curl`
  - Ergebnis: Restore-Dry-Run validiert `database.sql` und `storage.tar.gz` ohne Daten zu aendern; Login-Seite liefert HTTP 200, Login per CSRF HTTP 302, Dashboard HTTP 200, POST ohne CSRF HTTP 403
  - Offene Fehler: keine

- 2026-05-08 23:33 Europe/Berlin
  - Bereich: Isolierter Restore-Test
  - Befehl: `docker compose up -d --build`, `docker compose exec -T app composer lint`, `BACKUP_TIMESTAMP=restore-test-... bash scripts/backup.sh`, `bash scripts/test-restore.sh backups/openhausakte-restore-test-....tar.gz`
  - Ergebnis: Backup wurde in separatem Compose-Projekt `openhausakte_restore_test` mit eigenen Volumes auf Port `18081` wiederhergestellt; Datenbank- und Storage-Restore erfolgreich; Test-App erreichbar; Login per CSRF und Dashboard erfolgreich; Objekt-, Raum-/Geraetelisten-, Geraete- und Dokumentroute wurden fuer wiederhergestellte Daten geprueft; Hauptdatenbank-Counts blieben unveraendert
  - Offene Fehler: keine

- 2026-05-08 23:33 Europe/Berlin
  - Bereich: Haupt-App-Regression nach Restore-Test
  - Befehl: Login-Seite, Login per CSRF, Dashboard und POST `/objects/delete` ohne CSRF per `curl`; `docker compose -p openhausakte_restore_test ps`; `git diff --check`
  - Ergebnis: Haupt-App liefert Login-Seite HTTP 200, Login HTTP 302, Dashboard HTTP 200 und POST ohne CSRF HTTP 403; isolierte Testcontainer wurden ohne `--keep` entfernt; Diff-Check sauber
  - Offene Fehler: keine

- 2026-05-08 23:37 Europe/Berlin
  - Bereich: Release- und Deployment-Checkliste
  - Befehl: `docker compose up -d --build`, `docker compose exec -T app composer lint`, `bash -n scripts/backup.sh scripts/restore.sh scripts/test-restore.sh`, `rg -n "DEPLOYMENT_CHECKLIST|APP_URL|X-Forwarded-Proto|X-Forwarded-Host|Smoke|HEAD|CSRF" README.md DOCKER.md docs/DEPLOYMENT_CHECKLIST.md`, `git diff --check`
  - Ergebnis: Build erfolgreich; keine PHP-Syntaxfehler; Shell-Syntax der Scripts gueltig; Checkliste enthaelt Deployment-, Reverse-Proxy-, Healthcheck-, CSRF- und Smoke-Test-Hinweise; Diff-Check sauber
  - Offene Fehler: keine

- 2026-05-09 09:10 Europe/Berlin
  - Bereich: Objektakten-ZIP Build und Syntax
  - Befehl: `docker compose up -d --build`, `docker compose exec -T app composer lint`
  - Ergebnis: Container laufen; `ZipArchive` ist im App-Container verfuegbar; keine PHP-Syntaxfehler
  - Offene Fehler: keine

- 2026-05-09 09:10 Europe/Berlin
  - Bereich: Objektakten-ZIP Zugriffsschutz und Inhalt
  - Befehl: Login per CSRF; temporaeres Testobjekt mit aktivem Raum, aktivem Geraet, aktivem Dokument, Timeline-Ereignis, Wartungsregel, Wartungshistorie sowie archiviertem Objekt/Raum/Geraet/Dokument angelegt; `/objects/export?id=...` angemeldet, ohne Login, fuer archiviertes Objekt und per HEAD getestet; ZIP per `unzip -Z1` und `unzip -p` geprueft
  - Ergebnis: Angemeldeter Export liefert HTTP 200 `application/zip`; ohne Login erfolgt Redirect nach `/login`; archiviertes Objekt liefert 404; HEAD auf Export liefert HTTP 200 mit 0 Body-Bytes; ZIP enthaelt `README.txt`, `objektakte.txt`, Raum-/Geraeteordner, `geraet.txt`, `timeline.txt`, `wartungen.txt` und aktive Dokumentdatei; archivierte Raeume/Geraete/Dokumente erscheinen nicht; ZIP-Pfade enthalten keine absoluten Pfade, `..`, Backslashes oder doppelte Trenner
  - Offene Fehler: keine

- 2026-05-09 09:10 Europe/Berlin
  - Bereich: Objektakten-ZIP CSRF und Bereinigung
  - Befehl: POST `/objects/delete` ohne CSRF getestet; temporaere Testdaten, Testdokumentdatei und lokale ZIP-Pruefdateien entfernt
  - Ergebnis: POST ohne CSRF liefert HTTP 403; Test-Fixtures wurden bereinigt
  - Offene Fehler: keine

- 2026-05-09 09:18 Europe/Berlin
  - Bereich: UI-/Workflow-/Code-Review Objektakten-ZIP
  - Befehl: UI-Agent, Workflow-Agent und Code-Review-Agent auf die uncommitted ZIP-Export-Aenderungen angesetzt
  - Ergebnis: Findings zur mobilen Aktionsreihenfolge, zu HEAD-Export-Streaming und zu ZIP-Fehler-/Cleanup-Behandlung wurden umgesetzt
  - Offene Fehler: keine

- 2026-05-09 09:18 Europe/Berlin
  - Bereich: Review-Fix Regression
  - Befehl: `docker compose exec -T app composer lint`, Login per CSRF, `/objects/export?id=...` angemeldet, ohne Login und per HEAD, ZIP-Test per `unzip -t`, POST `/objects/delete` ohne CSRF, Kontrolle von `app/storage/exports`, `git diff --check`
  - Ergebnis: keine PHP-Syntaxfehler; Export liefert HTTP 200 `application/zip`; ohne Login Redirect nach `/login`; HEAD liefert HTTP 200 mit 0 Body-Bytes; ZIP ist gueltig; POST ohne CSRF liefert HTTP 403; keine temporaeren Exportdateien blieben liegen; Diff-Check sauber
  - Offene Fehler: keine

- 2026-05-09 10:18 Europe/Berlin
  - Bereich: MVP-Release-Kandidaten-Check Doku und Syntax
  - Befehl: `docker compose up -d --build`, `docker compose exec -T app composer lint`, `bash -n scripts/backup.sh scripts/restore.sh scripts/test-restore.sh`
  - Ergebnis: Container laufen; keine PHP-Syntaxfehler; Shell-Syntax der Backup-/Restore-Scripts gueltig; Doku-Konsistenzfixes und `docs/RELEASE_NOTES.md` ergaenzt
  - Offene Fehler: keine

- 2026-05-09 10:18 Europe/Berlin
  - Bereich: MVP-Release-Smoke
  - Befehl: Login per CSRF; `/search?q=Fernseher`; QR-Link fuer Testgeraet; `/documents/download?id=15`; `/assets/print?id=2`; `/rooms/print?id=3`; `/objects/print?id=3`; `/objects/export?id=3`; HEAD auf `/login`, `/search`, Druckakten und Export; POST `/objects/delete` ohne CSRF
  - Ergebnis: Login erfolgreich; Suche, QR-Link, Dokumentdownload, Geraeteakte, Raumakte, Objektakte und Objekt-ZIP-Export liefern erwartete 200-Antworten; ZIP ist gueltig; HEAD liefert jeweils 0 Body-Bytes; POST ohne CSRF liefert HTTP 403
  - Offene Fehler: keine

- 2026-05-09 10:18 Europe/Berlin
  - Bereich: Backup und isolierter Restore-Test
  - Befehl: `BACKUP_TIMESTAMP=rc-check-... bash scripts/backup.sh`, Archiv per `tar -tzf` geprueft, `bash scripts/test-restore.sh backups/openhausakte-rc-check-....tar.gz`, anschliessend Test-Backup und lokale `/tmp`-Dateien entfernt
  - Ergebnis: Backup wurde erzeugt und war lesbar; isolierter Restore in `openhausakte_restore_test` auf Port `18081` erfolgreich; wiederhergestellte Counts `20:21:18:5` stimmen mit der Hauptdatenbank ueberein; Objekt-, Raum-, Geraete- und Dokumentroute wurden im Restore-Test geprueft; Hauptdatenbank blieb unveraendert
  - Offene Fehler: keine

- 2026-05-09 11:30 Europe/Berlin
  - Bereich: MVP-/Abnahmedokumente Export-Entscheidung
  - Befehl: `docker compose up -d --build`, `docker compose exec -T app composer lint`, `bash -n scripts/backup.sh scripts/restore.sh scripts/test-restore.sh`, `git diff --check`, Doku-Grep auf PDF-Pflicht-/Blocker-Formulierungen
  - Ergebnis: Container laufen; keine PHP-Syntaxfehler; Shell-Syntax der Scripts gueltig; Doku-Grep findet keine Formulierung mehr, die serverseitigen PDF-Export als Pflicht oder Hinderungsgrund fuer `v0.1.0-mvp` darstellt
  - Offene Fehler: keine

- 2026-05-10 Europe/Berlin
  - Bereich: Review-Agenten Benutzerverwaltung
  - Befehl: UI-Agent, Workflow-Agent und Code-Review-Agent auf den Benutzerverwaltungs-/Objektberechtigungsstand angesetzt
  - Ergebnis: Findings zu Dashboard-Schreiblink fuer Readonly, letztem Admin in UI, Readonly-Leerzustandstexten, Konto-Link, atomarem letztem-Admin-Schutz, `must_change_password`-Redirect, HEAD-Export-Aufwand und Rollen-Default wurden umgesetzt
  - Offene Fehler: keine

- 2026-05-10 Europe/Berlin
  - Bereich: Review-Fix Syntax und Migration
  - Befehl: `docker compose up -d --build`, `docker compose exec -T app composer lint`, `bash -n scripts/backup.sh scripts/restore.sh scripts/test-restore.sh`, `docker compose exec -T app php app/bin/migrate.php` zweimal; frische temporaere Testdatenbank mit allen Migrationen zweimal
  - Ergebnis: Build erfolgreich; Container laufen; keine PHP-Syntaxfehler; Shell-Syntax gueltig; Migration `013_set_user_role_default.sql` lief einmal und wurde beim zweiten Lauf uebersprungen; frische Testdatenbank migrierte bis `013` und uebersprang beim zweiten Lauf alle Migrationen
  - Offene Fehler: keine

- 2026-05-10 Europe/Berlin
  - Bereich: Review-Fix Web-Smoke
  - Befehl: `docker compose up -d --no-build`; Login per CSRF; Admin-`/users`; HEAD `/objects/export?id=...`; temporaere Readonly- und Must-Change-Benutzer mit Objektzuweisung per `curl`/DB angelegt und wieder bereinigt
  - Ergebnis: App-Container laufen; Admin-Login HTTP 302; Benutzerliste markiert letzten aktiven Admin; HEAD-Export liefert HTTP 200 `application/zip` mit 0 Body-Bytes ohne ZIP-Body; Readonly-Dashboard zeigt keinen `/objects/new`-Link, `/objects/new` liefert 403; Konto-Link ist sichtbar; Benutzer mit erzwungener Passwortaenderung wird nach Aenderung zum urspruenglich angefragten Objekt weitergeleitet
  - Offene Fehler: keine

- 2026-05-10 Europe/Berlin
  - Bereich: Produktivlinie-1 Build, PWA und Migration
  - Befehl: `docker compose up -d --build`, `docker compose restart`, `docker compose exec -T app composer run lint`, `docker compose exec -T app php app/bin/migrate.php`, `docker compose exec -T app php app/bin/seed.php`, frische temporaere Migrationsdatenbank zweimal migriert, `curl` auf `/manifest.json`, `/service-worker.js`, `/offline.html`, `/login` und `/dashboard`
  - Ergebnis: Build und Restart erfolgreich; Login-Seite liefert HTTP 200, Dashboard ohne Login HTTP 302 nach `/login`; keine PHP-Syntaxfehler; Migrationen laufen idempotent; Seed funktioniert; Manifest enthaelt Icons `192x192`, `512x512` und `maskable`; Service Worker und Offline-Seite werden ausgeliefert. Seed warnt korrekt, dass die lokale `.env` noch den Beispielwert fuer `ADMIN_PASSWORD` nutzt.
  - Offene Fehler: echte iOS-/Android-Homescreen-Installation kann erst auf einem HTTPS-Zielsystem manuell geprueft werden

- 2026-05-10 Europe/Berlin
  - Bereich: Produktivlinie-1 Upload- und Timeline-Smoke
  - Befehl: Login per CSRF; temporaeres Geraet mit Hauptfoto und Typenschildfoto angelegt; `/assets/photo?id=...&type=main`, `/assets/photo?id=...&type=nameplate`, Raumdokument-Upload, Geraetedokument-Upload, Raumansicht und Geraetedetail per `curl` geprueft; temporaerer Raum mit Raumfoto angelegt und `/rooms/photo?id=...` geprueft; Testdaten und Testdateien bereinigt
  - Ergebnis: Foto-Routen liefern angemeldet HTTP 200 `image/jpeg`; Raumdokumente erscheinen in der Raumansicht; Geraetedokumente erscheinen im Geraetedetail; automatische Timeline-Ereignisse `Geraet angelegt` und `Dokument hochgeladen` erscheinen; Raumfoto wird in der Raumansicht angezeigt; Test-Fixtures wurden bereinigt
  - Offene Fehler: keine

- 2026-05-10 Europe/Berlin
  - Bereich: Produktivlinie-1 Backup und Restore
  - Befehl: `bash scripts/backup.sh`, `bash scripts/restore.sh --dry-run backups/openhausakte-20260510-121308.tar.gz`, `bash scripts/test-restore.sh backups/openhausakte-20260510-121308.tar.gz`
  - Ergebnis: Backup wurde erzeugt; Dry-Run validiert Datenbank und Storage ohne Daten zu aendern; isolierter Restore-Test in `openhausakte_restore_test` auf Port `18081` erfolgreich; wiederhergestellte Counts `20:21:18:5` stimmen mit der Hauptdatenbank ueberein; Objekt-, Raum-, Geraete- und Dokumentroute wurden im Restore-Test geprueft
  - Offene Fehler: keine

- 2026-05-10 Europe/Berlin
  - Bereich: Nachgezogener Workflow-/UI-/Review-Agent
  - Befehl: Workflow-Agent, UI-Agent und Review-Agent read-only auf den Produktivlinie-1-Stand angesetzt; danach Findings lokal behoben
  - Ergebnis: Keine P1-Blocker. Behoben wurden dangling-document-Risiko beim automatischen Dokument-Timeline-Ereignis, mobile Reihenfolge der Raum-Geraeteseite, Schnellaktionsleiste im Geraetedetail, lange Textumbrueche, Touch-Zielhoehen, Dashboard-Redundanz, Service-Worker-Updateverhalten und veraltete Offen-/Risiko-Eintraege in diesem Statusdokument. `ACCEPTANCE_CRITERIA.md` laesst den echten Smartphone-Upload-Test bewusst offen, bis er auf iOS/Android mit HTTPS-Zielsystem erfolgt.
  - Offene Fehler: echte iOS-/Android-Homescreen-Installation und Kamera-/Dateiupload muessen auf dem Zielsystem manuell geprueft werden; PHPUnit-Tests fuer neue Join-/Exportpfade fehlen noch
