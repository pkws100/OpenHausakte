# OpenHausakte

OpenHausakte ist ein Mobile-First, self-hosted MVP zur Dokumentation von Gebaeuden, Raeumen, Geraeten, Dokumenten und Wartungshistorien.

Der Fokus liegt auf einer kleinen, stabilen lokalen Installation per Docker. Keine Cloud-Pflicht, kein ERP, keine allgemeine Hausverwaltungsplattform.

## Funktionsumfang

Der aktuelle MVP-Stand umfasst:

- Login/Logout, Passwortaenderung, geschuetzte Routen und CSRF-Schutz
- Benutzerverwaltung mit Admin-Vollzugriff sowie objektbezogener Manager-/Editor-/Nur-Lesen-Zuweisung
- Einstellungen mit Passwortaenderung, Light-/Dark-Theme und Wartungsbenachrichtigungen per E-Mail; Telegram und Browser-Push sind optionale, standardmaessig deaktivierte Zusatzkanaele pro Benutzer
- Objekt-, Raum- und Geraeteverwaltung mit Archivierung
- Objekt-Thumbnails mit geschuetzter Auslieferung und Bildnormalisierung
- Raumfotos, Geraete-Hauptfotos und Typenschildfotos mit geschuetzter Auslieferung und Bildnormalisierung
- Raum- und Geraete-Dokumente mit sicherem Upload, Bildnormalisierung, Download und Archivierung
- zusaetzliche Scan-Option fuer Belege/Fotos als OCR-vorbereitetes, farbig optimiertes JPEG ohne OCR-Auswertung
- Bild-Uploads aus JPG/JPEG, PNG, WEBP und AVIF; Bilder werden intern als JPEG normalisiert
- Geraete-Timeline, Wartungsregeln, Wartung-erledigen-Workflow, Wartungsuebersicht und Dashboard-Faelligkeiten
- serverseitige Benachrichtigungsbasis fuer faellige und bald faellige Wartungen per E-Mail, optional Telegram und optional Browser-Push
- automatische Timeline-Ereignisse fuer Geraeteanlage, Geraeteaenderungen, Dokumentuploads und Wartungen
- geschuetzte QR-Codes fuer Raeume und Geraete mit Druckansicht
- einfache globale Suche fuer aktive Objekte, Raeume und Geraete
- druckbare HTML-Akten fuer Geraete, Raeume und Objekte; PDF-Dateien koennen ueber die Browserfunktion "Als PDF speichern" erzeugt werden
- geschuetzter ZIP-Export fuer einzelne Objektakten
- importfaehiger Objekt-Bundle-Export und Admin-Import fuer selektiven Objekttransfer zwischen Installationen
- PWA-Minimum mit Manifest, Icons, Service Worker, Login-Installbutton fuer unterstuetzte Chromium-/Android-Browser und Offline-Hinweisseite ohne Offline-Datensynchronisierung
- manuelles Backup/Restore, isolierter Restore-Test und Deployment-Checkliste

Noch nicht umgesetzt sind unter anderem ein optionaler serverseitiger PDF-Export, echte Offline-Erfassung mit spaeterer Synchronisierung und Push-Szenarien ausserhalb von Wartungserinnerungen. Fuer `v0.1.0-mvp` ist der serverseitige PDF-Export kein Blocker; die MVP-Exportloesung besteht aus HTML-Druckakten, Browserfunktion "Als PDF speichern" und Objekt-ZIP-Export. Der separate Objekt-Bundle-Transfer ist fuer strukturierte Re-Imports gedacht und ersetzt nicht Backup/Restore. Offene Punkte sind in `TASKS.md` und `PROJECT_STATUS.md` dokumentiert.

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

Nach dem Login koennen Admins unter `Benutzer` weitere Konten anlegen, globale Rollen vergeben und Objektzugriffe pflegen. Manager koennen fuer Objekte, auf denen sie selbst Objekt-Manager sind, Editor- und Nur-Lesen-Zugriffe verwalten und passende Benutzer anlegen. Es gibt keine oeffentliche Registrierung und keinen E-Mail-Passwortreset.

## Optionales PK-WS-Connect-Monitoring

Betreiber können OpenHausakte über einen eigenen Compose-Dienst mit einem PK-WS System Monitor verbinden. Kopplung, Freigabe und Rücknahme beschreibt die [Einrichtung für PK-WS Connect](docs/PKWS_CONNECT.md).

## Rollen und Objektzugriffe

`admin` hat Vollzugriff auf alle aktiven Objekte, Benutzer, Imports und Rechte. `manager` darf neue Objekte anlegen und verwaltet nur Objekte, auf denen er explizit als Objekt-Manager zugewiesen ist. `editor` darf nur zugewiesene Objekte bearbeiten. `readonly` darf nur zugewiesene Objekte lesen, herunterladen, drucken und exportieren.

Neue Objekte sind automatisch fuer Admins und den Ersteller sichtbar; bei Manager-Erstellung wird der Ersteller als Objekt-Manager eingetragen. Weitere Zugriffe werden bewusst ueber `Zugriff verwalten` auf der Objekt-Detailseite oder ueber die Benutzerverwaltung vergeben.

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
```

`.env` darf nicht versioniert werden. Als Vorlage dient `.env.example`.
`APP_VERSION` und `APP_BUILD` koennen pro Deployment gesetzt werden, damit lokale und VPS-Staende in der Fusszeile unterscheidbar sind.
`APP_URL` ist die kanonische Adresse der Installation und wird fuer QR-Code-Ziele verwendet. Lokal passt z. B. `http://localhost:8080`; bei lokaler Entwicklung auf Port `8081` entsprechend `http://localhost:8081`.
Uploadlimits sind fest konfiguriert: 20 MB je Datei in der App und 50 MB Gesamtrequest in PHP/Nginx. Reverse Proxies muessen mindestens 50 MB erlauben, damit Formulare mit mehreren erlaubten Uploadfeldern nicht vorher abbrechen.
`MAIL_ENABLED=false` ist der sichere Standard. Zum SMTP-Test SMTP-Werte setzen, `MAIL_ENABLED=true` aktivieren und danach eine Test-E-Mail senden. Bei Fehlern kann `MAIL_ENABLED=false` wieder gesetzt werden.
`TELEGRAM_ENABLED=false` ist ebenfalls sicherer Standard. Telegram ist optional und nicht MVP-blockierend; fuer Telegram-Erinnerungen wird ein Bot-Token in `.env` gesetzt, Benutzer speichern nur ihre numerische Chat-ID in den Einstellungen.
`WEB_PUSH_ENABLED=false` ist der sichere Standard. Browser-Push ist optional und nicht MVP-blockierend; fuer Browser-Push VAPID-Keys mit `docker compose exec app php app/bin/generate-vapid-keys.php` erzeugen, Public/Private Key sowie `WEB_PUSH_SUBJECT` in `.env` setzen und erst danach aktivieren. Produktiv braucht Browser-Push HTTPS und eine korrekte `APP_URL`.

Die Login-Seite kann in unterstuetzten Chromium-/Android-Browsern einen Button `App installieren` anzeigen, sobald der Browser den nativen PWA-Installationsdialog anbietet. In Browsern ohne diesen programmatischen Prompt und in bereits installierter PWA-Ansicht bleibt der Button ausgeblendet. Auf iPhone und iPad erfolgt die Installation weiterhin manuell ueber das Safari-Teilen-Menue und `Zum Home-Bildschirm`.

## Impressum und Datenschutz

OpenHausakte stellt oeffentliche Seiten unter `/impressum` und `/datenschutz` bereit. Betreiber einer self-hosted Instanz muessen die eigenen Pflichtangaben und Datenschutzinformationen vor Produktivbetrieb in `.env` hinterlegen und rechtlich pruefen.

Relevante optionale Werte:

```env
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

Die mitgelieferten Texte sind technische Platzhalter und Vorlagen, keine Rechtsberatung. Details stehen in `LEGAL.md`.

OpenHausakte fuehrt keine Tracking- oder Marketing-Cookies ein. Die App nutzt technisch notwendige Session- und Sicherheitsmechanismen fuer Login, CSRF-Schutz und geschuetzte Bereiche; deshalb wurde kein separater Cookie-Banner implementiert.

## Wartungserinnerungen

Benutzer koennen unter `Einstellungen` E-Mail-Erinnerungen fuer faellige und bald faellige Wartungen aktivieren und eine Vorlaufzeit in Tagen festlegen. Admins pflegen die E-Mail-Adresse in der Benutzerverwaltung. Telegram und Browser-Push sind optionale, standardmaessig deaktivierte Zusatzkanaele fuer Betreiberinstallationen und keine Voraussetzung fuer die MVP-Abnahme. Fuer Telegram bleibt der Bot-Token in `.env`; pro Benutzer wird nur die numerische Chat-ID gespeichert. Fuer Browser-Push bleiben die VAPID-Schluessel in `.env`; pro Benutzer werden aktive Browser-/Geraete-Subscriptions gespeichert. Nicht-Admins erhalten nur Erinnerungen fuer Objekte, die ihnen zugewiesen sind; deaktivierte Benutzer werden nicht benachrichtigt.

Browser-Push auf einem Geraet aktivieren:

1. VAPID-Werte erzeugen und in `.env` setzen.
2. `WEB_PUSH_ENABLED=true` setzen und Container neu laden.
3. Unter `Einstellungen` Browser-Push aktivieren und `Push auf diesem Geraet aktivieren` klicken.

Auf Android funktioniert der PWA-/Browser-Flow in unterstuetzten Browsern. Auf iPhone und iPad funktioniert Web Push nicht im normalen Safari-Tab: OpenHausakte muss zuerst ueber das Safari-Teilen-Menue zum Home-Bildschirm hinzugefuegt und anschliessend ueber das neue Home-Screen-Icon gestartet werden. Erst dort erscheint nach Klick auf `Push auf diesem Geraet aktivieren` die iOS-Berechtigungsabfrage. Ohne HTTPS im Produktivbetrieb blockieren Browser Push-Berechtigungen.

Geraete ohne aktive Wartungsregel erzeugen keine automatische Erinnerung, weil noch kein Termin existiert. Die Wartungsuebersicht bietet dafuer die Ansicht:

```text
/maintenance?filter=missing_rules
```

Manueller Dry-Run ohne Versand und ohne Logeintraege:

```bash
docker compose exec -T app php app/bin/send-maintenance-reminders.php --dry-run
```

SMTP-Konfiguration und Zustellung per Test-E-Mail pruefen:

```bash
docker compose exec -T app php app/bin/send-test-email.php --to=admin@example.local
```

Alternativ kann ein eingeloggter Admin unter `Einstellungen` den Button `Test-E-Mail senden` nutzen. Die Test-Mail geht an die eigene Benutzer-E-Mail-Adresse und schreibt keine `notification_log`-Eintraege.

Echter Lauf, sofern SMTP in `.env` aktiviert ist:

```bash
docker compose exec -T app php app/bin/send-maintenance-reminders.php
```

Weitere Optionen:

```bash
docker compose exec -T app php app/bin/send-maintenance-reminders.php --date=2026-05-10 --user-id=1 --limit=50 --channel=all
```

Mit `--channel=email`, `--channel=telegram` oder `--channel=push` kann ein einzelner Kanal geprueft werden. Erfolgreiche Einzel-Erinnerungen werden in `notification_log` pro Kanal dedupliziert; Dry-Run, `MAIL_ENABLED=false`, `TELEGRAM_ENABLED=false` und `WEB_PUSH_ENABLED=false` blockieren spaetere echte Sendungen nicht.

Optional kann der Compose-Scheduler aktiviert werden:

```env
COMPOSE_PROFILES=scheduler
REMINDER_SCHEDULER_INTERVAL_SECONDS=86400
```

Danach startet `docker compose up -d` einen zusaetzlichen Scheduler-Container, der den Reminder-Lauf regelmaessig ausfuehrt. Ohne Compose-Profil wird kein automatischer Reminder-Container gestartet.
Das Intervall wird auf mindestens 60 Sekunden gehaertet; schlaegt ein Lauf beim Start fehl, versucht der Scheduler nach 5 Minuten erneut statt erst am naechsten Tagesintervall.

## Persistenz

Docker-Volumes speichern:

- MariaDB-Daten
- Uploads, Exporte, Cache und Logs unter `app/storage`

## Objekttransfer

Die Objektansicht bietet zwei getrennte Downloads:

- `Archiv-ZIP exportieren` fuer eine menschlich lesbare Objektakte zur Archivierung oder Uebergabe
- `Import-Bundle exportieren` fuer den strukturierten Re-Import in eine andere OpenHausakte-Installation

Ein Admin kann ein Bundle unter `Objekte -> Objekt importieren` hochladen. Der Import legt ein neues Objekt mit neuen IDs und neuen QR-Codes an. Benutzer, Rollen, Passwortdaten und alte Objektberechtigungen werden nicht importiert; der importierende Admin erhaelt Zugriff und muss Benutzerrechte danach pruefen oder neu zuweisen.

## UI-Aktionen

OpenHausakte nutzt ein einheitliches Button-System: Hauptaktionen, Bearbeiten, Speichern/Erledigt, Wartung, Archivieren, Export/Download und Druck/QR sind visuell getrennt. Die Klassen sind ueber CSS-Variablen fuer Light-, Dark- und System-Theme gepflegt und behalten die bestehenden Ladezustaende beim Klick.

## Dokumente und Scan-Upload

Der normale Dokumentupload bleibt erhalten: PDF-Dateien werden als PDF gespeichert, Bilddateien werden wie bisher validiert, verkleinert und als JPEG normalisiert. Zusaetzlich bietet das Dokumentformular fuer Raum- und Geraetedokumente die Option `Beleg als Scan erfassen`.

Der Scan-Upload nimmt JPG/JPEG, PNG, WEBP und AVIF als Eingabe an, speichert das Original nicht dauerhaft und erzeugt ein farbig optimiertes JPEG ausserhalb von `public`. Die Scan-Ausgabe wird auf maximal 2000 px Kantenlaenge begrenzt und mit JPEG-Qualitaet 78 gespeichert; falls die Datei weiterhin zu gross ist, wird einmal mit Qualitaet 70 neu geschrieben. Die Ausgabe ist fuer spaetere OCR vorbereitet, OCR selbst ist in diesem Schritt nicht enthalten.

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

## Qualitaet und Regressionstests

Vor lokalen Commits und vor IONOS-/Juno-Deployments sollte das lokale Qualitaets-Gate laufen:

```bash
bash scripts/test-local-quality.sh
```

Das Script baut und startet den Docker-Stack, installiert Composer-Abhaengigkeiten, fuehrt Migrationen idempotent aus, prueft PHP-Lint, PHPUnit, JavaScript-Syntax, Backup-/Restore-Script-Syntax, zentrale HTTP-/CSRF-Flows und `git diff --check`.

Fuer schnelle Teilpruefungen stehen zusaetzlich zur Verfuegung:

```bash
docker compose exec -T app composer test
docker compose exec -T app composer test:unit
bash scripts/smoke-local.sh
```

Die PHPUnit-Tests decken reine Kernlogik ohne externe Dienste ab. Der lokale Smoke legt eigene Testdaten mit eindeutigem Praefix an, prueft Login, Objekt/Raum/Geraet/Wartung/Dokument, Download, QR, Druck, Import-/Export-Grundrouten und den Reminder-Dry-Run und archiviert seine Testdaten danach wieder. Echte SMTP-, Telegram- und Browser-Push-Zustellung bleiben Zielhost-Smokes mit Betreiberkonfiguration; mobile Kamera-/Upload-Abnahmen bleiben ergaenzende Tests auf realen iOS-/Android-Geraeten.

## Produktivbetrieb

Fuer einen oeffentlichen Betrieb:

- HTTPS ueber Reverse Proxy nutzen
- `APP_URL` auf die oeffentliche HTTPS-Adresse setzen, z. B. `https://hausakte.example.de`
- `APP_ENV=prod`, `APP_DEBUG=false` und bei HTTPS `SESSION_COOKIE_SECURE=true` setzen
- starke Secrets in `.env` verwenden
- Impressum und Datenschutz ueber die `LEGAL_*`-Werte in `.env` fuellen und vor oeffentlichem Betrieb pruefen
- Datenbank nicht oeffentlich exponieren
- Uploadlimit auch im Reverse Proxy auf mindestens 50 MB setzen, damit zwei erlaubte Foto-Uploads in einem Formular nicht vor der App abgebrochen werden; die App akzeptiert maximal 20 MB je Datei
- Reverse Proxy sollte `X-Forwarded-Proto` und `X-Forwarded-Host` setzen; die gebuendelte Nginx-Konfiguration reicht eingehende Forwarded-Header an PHP weiter, QR-Codes verwenden trotzdem vorrangig `APP_URL`

Ein technischer Deployment-Probelauf auf dem IONOS-/Juno-Zielhost ist mit Testdaten erlaubt. Echte Kundendaten oder produktive Live-Daten duerfen erst genutzt, importiert oder wiederhergestellt werden, wenn der lokale Release-Stand sauber eingecheckt oder getaggt ist, das lokale Qualitaets-Gate gruen ist, Zielhost-Smoke und Backup/Restore-Test bestanden sind und die Smartphone-Abnahme nach `docs/MOBILE_UPLOAD_ACCEPTANCE.md` auf iPhone und Android bestanden ist.

Eine kompakte Release- und Deployment-Checkliste liegt unter `docs/DEPLOYMENT_CHECKLIST.md`.
Der Ablauf fuer den kontrollierten Produktiv-Pilot auf einem echten HTTPS-Docker-Host liegt unter `docs/PRODUCTIVE_PILOT_RUNBOOK.md`.

Release-Notizen fuer den aktuellen Kandidatenstand liegen unter `docs/RELEASE_NOTES.md`.

## Entwicklungsstand

Der aktuelle Arbeitsstand wird kompakt in `PROJECT_STATUS.md` gepflegt. Offene oder blockierte naechste Aufgaben stehen in `TASKS.md`; erledigte Aufgaben werden dort nicht als Historie archiviert.

Die fachlichen Source-of-Truth-Dateien fuer den aktuellen Stand sind `PROJECT.md`, `FEATURES.md`, `DATABASE.md`, `SECURITY.md`, `UI_FLOW.md`, `DOCKER.md` und `FILEMAP.md`. `ACCEPTANCE_CRITERIA.md` bleibt das Abnahme-Gate, `docs/RELEASE_NOTES.md` die kompakte Aenderungs- und Release-Historie.

## Lizenz

OpenHausakte steht unter der GNU Affero General Public License, Version 3 oder spaeter (`AGPL-3.0-or-later`). Der vollstaendige Lizenztext liegt in [`LICENSE`](LICENSE).

Erlaubt sind Nutzung, Aenderung, Weitergabe und kommerzieller Betrieb. Wer OpenHausakte veraendert und die veraenderte Fassung Nutzern ueber ein Netzwerk anbietet, muss diesen Nutzern den vollstaendigen Quelltext seiner Fassung unter derselben Lizenz zugaenglich machen (Abschnitt 13 der AGPL). Rechteinhaber ist Christian Pittroff.

Bisher war in `composer.json` MIT angegeben, eine Lizenzdatei fehlte. Die vor diesem Wechsel veroeffentlichten Staende bleiben unter MIT erhaeltlich. Drittkomponenten behalten ihre eigenen Lizenzen; `phpmailer/phpmailer` steht unter `LGPL-2.1-only` und ist mit der AGPL vereinbar.
