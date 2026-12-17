# PROJECT_STATUS.md - Arbeitsstand OpenHausakte

Diese Datei beschreibt den aktuellen Stand und die naechsten offenen Punkte. Sie ist kein vollstaendiges historisches Protokoll; kompakte Release-Historie steht in `docs/RELEASE_NOTES.md`, offene Arbeit in `TASKS.md`.

## Aktueller Status

OpenHausakte ist ein kleines, Mobile-First, self-hosted MVP fuer Gebaeude, Raeume, Geraete, Dokumente und Wartungshistorien. Der Scope bleibt bewusst begrenzt: keine ERP-Funktionen, keine Cloud-SaaS-Plattform, keine KI/OCR-Funktionen und keine externen SaaS-Abhaengigkeiten als MVP-Pflicht.

Der lokale Docker-Stack, Datenbankverbindung, idempotente Migrationen, Admin-Seed, Login/Logout, Passwortaenderung, CSRF-Schutz, Fehlerseiten, Logging, Objekt-/Raum-/Geraete-CRUD, Benutzer- und Objektberechtigungen, sichere Uploads, Raum-/Geraetefotos, Dokumente, Wartungsregeln, Wartungshistorie, Timeline, Suche, QR-Codes, Druckakten, Objekt-ZIP-Export, importfaehiger Objekt-Bundle-Transfer, Impressum/Datenschutz-Vorlagen, Backup/Restore-Scripts, Restore-Test, PWA-Minimum, Light-/Dark-Theme, Wartungsuebersicht, Statistik, Upload-Speicheruebersicht und serverseitige Wartungserinnerungsbasis sind umgesetzt.

E-Mail-Erinnerungen sind MVP-nahe serverseitig vorbereitet. Telegram und Browser-Push sind optionale, standardmaessig deaktivierte Zusatzkanaele fuer Betreiberinstallationen und keine MVP-Abnahmevoraussetzung. Echte Offline-Erfassung, Upload-Queue, Synchronisierung, OCR/KI, App-Store-App, Cloud-Sync und komplexe Mandantenfaehigkeit bleiben ausserhalb des aktuellen MVP.

`ACCEPTANCE_CRITERIA.md` bleibt das Abnahme-Gate. Aktuell ist der zentrale offene MVP-Punkt die echte Smartphone-Abnahme fuer Uploads/PWA-Kontexte auf iPhone und Android nach `docs/MOBILE_UPLOAD_ACCEPTANCE.md`.

## Letzte Aenderung

2026-12-17 Europe/Berlin: Lizenz auf `AGPL-3.0-or-later` festgelegt. `LICENSE` mit dem unveraenderten FSF-Text ergaenzt, `composer.json` von `MIT` auf `AGPL-3.0-or-later` umgestellt, README-Abschnitt `Lizenz` ergaenzt, Release Notes ergaenzt. `composer.lock` bleibt gueltig, weil das Lizenzfeld nicht in den Content-Hash eingeht. Keine Code-, DB-, API- oder Routen-Aenderungen; deshalb keine Tests ausgefuehrt. Entscheidung: Auftrag des Rechteinhabers, damit veraenderte Fassungen auch beim Betrieb als Netzwerkdienst offen bleiben.

Der optionale Connect-Dienst meldet Anwendungsantwort, lesende
Datenbankprüfung und den getrennten Nachweis eines regulären Erinnerungszyklus.
Die Prüftest-Fallgruppe ist unter PHP 8.4.27 mit sechs Tests und neun Assertions
bestanden. [Einrichtung](docs/PKWS_CONNECT.md)


Am 29. November 2026 wurde der optionale PK-WS-Connect-Dienst mit dem OpenHausakte-Stand `29de4a011f04d0b4719a9ade03bb5d9969516b74` auf dem DEV-VPS unter Linux geprüft. Im isolierten Docker-Stack liefen die Migrationen und der PHPUnit-Test für den App-Prüfer erfolgreich. Die echte Route `HEAD /login` lieferte über Nginx und PHP-FPM HTTP 200. Der Entwicklungs-Empfänger nahm in der Umgebung `test` um 20:28:04 und 20:29:05 UTC zwei geplante Heartbeats mit `app=ok` und der belegten Git-Revision an. Die angemeldete WaWi zeigte beim kontrollierten Webausfall um 20:31:06 UTC eine App-Störung bei weiter aktuellem Heartbeat. Nach dem Wiederanlauf meldete der Heartbeat um 20:32:06 UTC erneut `app=ok`, und die WaWi zeigte den Zustand als OK an. Der Detailverlauf zeigte die geprüfte Revision. Das vollständige Qualitätsgate `bash scripts/test-local-quality.sh` lief im separaten Linux-Teststack erfolgreich. Zum Abschluss wurde der Sender gestoppt und lokal deaktiviert. Der Empfänger widerrief den Schlüssel und deaktivierte die Testinstallation. Der Heartbeat-Verlauf bleibt als Nachweis erhalten. Einrichtung und Rücknahme stehen in `docs/PKWS_CONNECT.md`.

2026-05-31 Europe/Berlin: Jonas-/Juno-VPS-Go-Live-Readiness als Betriebsregel dokumentiert. Ergebnis: kein Live-Daten-Go, solange Zielhost-Smoke, Backup/Restore-Test und echte iPhone-/Android-Smartphone-Abnahme fehlen. Erlaubt bleibt ein technischer Deployment-Probelauf mit Testdaten oder bestehender Testinstanz. `README.md`, `docs/DEPLOYMENT_CHECKLIST.md`, `docs/PRODUCTIVE_PILOT_RUNBOOK.md` und `docs/RELEASE_NOTES.md` nennen die Live-Daten-Sperre ausdruecklich. Der lokale Release-Stand wird durch den zugehoerigen Git-Commit fixiert. Tests: `bash scripts/test-local-quality.sh`, `docker compose config --quiet`, `docker compose exec -T web nginx -t` und `git diff --check` gruen. Zielhost-Smoke, Backup/Restore-Test auf Zielhost und Smartphone-Abnahme bleiben offen.

2026-05-31 Europe/Berlin: Markdown-Source-of-Truth-Bereinigung umgesetzt. `TASKS.md` wurde von einer erledigten Checkbox-Historie zu einer Live-Liste offener/naechster Arbeit umgebaut. `PROJECT_STATUS.md` wurde auf aktuellen Stand, letzte Aenderung, offene Punkte, Risiken, Entscheidungen und letzte Pruefungen verschlankt. `AGENTS.md` und `CODEX_STARTPROMPT.md` werden auf die neue Doku-Politik angepasst: erledigte Arbeit wird nicht mehr dauerhaft in `TASKS.md` archiviert, sondern in den Source-of-Truth-Dokumenten, Release Notes und kurzem Statusabschluss reflektiert. `ACCEPTANCE_CRITERIA.md` bleibt bewusst als Abnahme-Gate mit erledigten und offenen Kriterien erhalten. Keine Code-, DB-, API- oder Routen-Aenderungen.

Vorheriger relevanter Stand am 2026-05-31: Review-/UI-/Code-Audit-Findings zur Mobile-Upload-Abnahme und Betriebsdoku wurden behoben. `docs/MOBILE_UPLOAD_ACCEPTANCE.md` verlangt echte iPhone- und Android-Smartphone-Tests, trennt Kamera-Capture und Dateiauswahl, nutzt `<APP_URL>`, erfasst `APP_VERSION`/`APP_BUILD`, ergaenzt negative Uploadtests und mobile Usability-Kriterien. Runbook und Deployment-Checkliste verlangen jeden Uploadtyp in jedem Pflichtkontext. Telegram/Browser-Push sind optional dokumentiert. Die Nginx-FastCGI-Konfiguration reicht eingehende `X-Forwarded-Host`-/`X-Forwarded-Proto`-Header weiter. Uploadlimits werden nicht als frei wirksamer Konfigurationsknopf dargestellt; dokumentiert sind feste Limits von 20 MB je Datei und 50 MB Gesamtrequest.

## Offene Punkte

- [ ] Echte Smartphone-Abnahme fuer Uploads/PWA-Kontexte auf iPhone und Android nach `docs/MOBILE_UPLOAD_ACCEPTANCE.md` durchfuehren und erst danach `TASKS.md` sowie `ACCEPTANCE_CRITERIA.md` abhaken.
- [ ] Zielhost-Smoke auf der tatsaechlichen HTTPS-Instanz inklusive `APP_URL`, `APP_VERSION`, `APP_BUILD`, `SESSION_COOKIE_SECURE=true` und PWA-App-Shell-Smoke dokumentieren.
- [ ] Backup und isolierten Restore-Test mit Zielhost- oder produktionsnahem Backup pruefen.
- [ ] Echten SMTP-Versand mit Betreiber-Mailkonto pruefen, falls E-Mail-Erinnerungen im Pilot genutzt werden.
- [ ] Optionale Telegram-/Browser-Push-Zustellung nur bei aktivierter Betreiberkonfiguration mit echten Secrets und echter Geraete-Subscription pruefen.
- [ ] Zusaetzliche PHPUnit-Tests fuer neue Join-, Export- und Upload-Pfade ergaenzen.
- [ ] Optionale spaetere Ausbaupunkte nur nach MVP-Stabilisierung bewerten: Objektfoto neben Thumbnail, Wartungsanhaenge, Timeline-Filter, Geraete-ZIP, serverseitiger PDF-Export, echte Offline-Erfassung.

## Bekannte Risiken / Grenzen

- Die MVP-Freigabe fuer echte Kundendaten bleibt offen, bis Zielhost-Smoke, Backup/Restore-Test und iOS-/Android-Smartphone-Abnahme bestanden sind.
- `scripts/deploy-ionos.sh` bricht bei schmutzigem Git-Stand ab. Das ist fuer Live-Daten beabsichtigt; `OPENHAUSAKTE_DEPLOY_ALLOW_DIRTY=1` darf nicht fuer produktive Live-Daten genutzt werden.
- Lokale Browser-Smokes, Desktop-Responsive-Tests, Simulatoren oder Tablet-Tests ersetzen die echte Smartphone-Upload-Abnahme nicht.
- Serverseitiger PDF-Export ist nicht implementiert, aber kein Pflichtpunkt fuer `v0.1.0-mvp`; die MVP-Exportloesung besteht aus HTML-Druckakten, Browserfunktion "Als PDF speichern" und Objekt-ZIP-Export.
- Echte Offline-Erfassung, Upload-Queue und spaetere Synchronisierung sind nicht Teil von Produktivlinie 1; die PWA zeigt offline nur App-Shell oder Hinweisseite.
- Wartungs-E-Mail-/Telegram-/Browser-Push-Erinnerungen brauchen fuer echte externe Zustellung Betreiberkonfiguration und Zielhost-Smokes. Telegram und Browser-Push bleiben optional.
- `.env` enthaelt Secrets und wird nicht automatisch gesichert; Betreiber muessen sie separat sicher verwahren.
- Restore ist destruktiv und ersetzt Datenbank sowie `app/storage`; `scripts/restore.sh` verlangt deshalb `--yes` und validiert Storage-Archive gegen unsichere Pfade/Links.
- Nicht-Admins brauchen explizite Objektzuweisungen. Ohne Zuweisung sehen sie keine Objekte.

## Entscheidungen

- Stack: PHP 8.3, MariaDB 10.11, Docker Compose, Nginx, PHP-FPM, Composer, Mobile-First CSS und Vanilla JS.
- Source-of-Truth-Doku: `PROJECT.md`, `FEATURES.md`, `DATABASE.md`, `SECURITY.md`, `UI_FLOW.md`, `DOCKER.md` und `FILEMAP.md` beschreiben den aktuellen Soll-/Ist-Stand.
- `TASKS.md` ist ab jetzt nur offene/naechste Arbeit, keine Historie erledigter Aufgaben.
- `ACCEPTANCE_CRITERIA.md` bleibt als Release-Gate mit Checkboxen erhalten; erledigte Kriterien duerfen dort stehen bleiben.
- `docs/RELEASE_NOTES.md` ist die kompakte historische Aenderungs- und Release-Spur.
- QR-Codes verwenden `APP_URL` als kanonische Zielbasis; nach Domainwechsel muessen gedruckte QR-Etiketten neu erzeugt werden.
- Upload-/Storage-Daten liegen unter `app/storage` und werden nur ueber geschuetzte Routen ausgeliefert.
- Uploadlimits sind fest dokumentiert: 20 MB je Datei in der App, 50 MB Gesamtrequest in PHP/Nginx/Reverse Proxy.
- Der Docker-Scheduler fuer Wartungserinnerungen startet nur per Compose-Profil `scheduler`.

## Letzte Pruefungen

- `git diff --check`: gruen nach den Review-/Mobile-Upload-Dokuaenderungen.
- `docker compose config --quiet`: gruen nach den Review-/Mobile-Upload-Dokuaenderungen.
- `docker compose exec -T web nginx -t`: gruen nach dem Forwarded-Header-Fix.
- `bash scripts/test-local-quality.sh`: gruen, inklusive PHP-Lint, 11 PHPUnit-Tests mit 22 Assertions, JS-/Shell-Syntax, Migration-Smokes, lokalem PWA-Smoke, HTTP-/Workflow-Smoke und Diff-Check.
- `bash scripts/smoke-pwa-shell.sh https://openhausakte.pow24.org/`: gruen.
- Doku-Greps nach der Source-of-Truth-Bereinigung: `TASKS.md` enthaelt keine erledigten `[x]`-Eintraege; `TASKS.md` und `ACCEPTANCE_CRITERIA.md` lassen die Smartphone-Abnahme offen; alte `TASKS.md`-Abhakpflichten wurden aus `AGENTS.md` und `CODEX_STARTPROMPT.md` entfernt; Uploadlimits werden nicht als frei wirksamer Operator-Knob dokumentiert; Release Notes nennen die vorhandene PHPUnit-Basis korrekt; Telegram/Browser-Push bleiben optional und standardmaessig deaktiviert dokumentiert.
