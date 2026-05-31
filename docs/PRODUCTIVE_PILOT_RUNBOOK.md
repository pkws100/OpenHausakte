# Produktiv-Pilot Runbook

Dieses Runbook beschreibt den naechsten kontrollierten Schritt zur Produktivlinie 1: den Deployment-Probelauf auf einem echten Docker-Host mit HTTPS, produktiver `.env`, Backup/Restore-Test und Smartphone-Abnahme.

Ziel ist ein kontrollierter Pilot mit 1 bis 2 echten Objekten. Es ist kein oeffentlicher SaaS-Betrieb, kein App-Store-Release und keine Offline-Synchronisierung.

## Live-Daten-Freigabe

Echte Kundendaten oder produktive Live-Daten duerfen erst genutzt, wiederhergestellt oder importiert werden, wenn alle Freigabepunkte aus Abschnitt 8 bestanden und in `PROJECT_STATUS.md` dokumentiert sind. Vorher ist nur ein technischer Deployment-Probelauf mit Testdaten oder einer bestehenden Testinstanz erlaubt.

Harte Sperren vor Live-Daten:

- lokaler Arbeitsstand ist nicht sauber eingecheckt oder getaggt
- lokales Qualitaets-Gate ist nicht aktuell gruen
- Zielhost-Smoke ist nicht bestanden
- Backup, Restore-Dry-Run und isolierter Restore-Test sind nicht bestanden
- iPhone-/Android-Smartphone-Abnahme nach `docs/MOBILE_UPLOAD_ACCEPTANCE.md` ist nicht bestanden

## 1. Release-Stand

- [ ] Auslieferungsstand auf einen dokumentierten Commit/Tag setzen.
- [ ] Wenn Theme-/Wartungsuebersicht-Nachzuege nach `v0.1.0-pl1-rc1` ausgeliefert werden, neuen Commit/Tag fuer diesen Stand setzen.
- [ ] Keine neuen Features vor dem Zielsystem-Smoke aufnehmen.
- [ ] `APP_VERSION` auf die freigegebene Release-Version setzen, z. B. `0.1.0-pl1-rc1` oder eine Nachfolgeversion.
- [ ] `APP_BUILD` auf den tatsaechlichen Git-Tag, Commit oder die Zielhost-Buildkennung setzen.
- [ ] `.env` nicht committen und separat sicher verwahren.

## 2. Zielsystem

Minimal benoetigt:

- VPS oder firmeneigener Linux-Docker-Host
- Docker Engine und Docker Compose Plugin
- Domain oder Subdomain, z. B. `hausakte.example.de`
- HTTPS-Reverse-Proxy, z. B. Caddy, Traefik oder Nginx Proxy Manager
- ausreichend Speicher fuer Datenbank, `app/storage` und Backups
- SSH-Zugriff fuer Deployment, Backup und Restore

Netzwerkvorgaben:

- Oeffentlich erreichbar ist nur HTTPS am Reverse Proxy.
- MariaDB wird nicht oeffentlich freigegeben.
- Der App-Port aus `APP_PORT` bleibt intern oder auf localhost gebunden, wenn der Reverse Proxy auf demselben Host laeuft.
- Uploadlimit im Reverse Proxy muss mindestens 50 MB Gesamtrequest erlauben; die App akzeptiert maximal 20 MB je Datei.

## 3. Produktive `.env`

Auf dem Zielhost aus `.env.example` erstellen:

```env
APP_ENV=prod
APP_DEBUG=false
APP_URL=https://hausakte.example.de
APP_VERSION=<release_version>
APP_BUILD=<release_tag_oder_commit>
SESSION_COOKIE_SECURE=true
DB_PASSWORD=<starkes_passwort>
DB_ROOT_PASSWORD=<starkes_root_passwort>
ADMIN_PASSWORD=<starkes_startpasswort>
MAIL_ENABLED=false
MAIL_HOST=<smtp_host_optional>
MAIL_PORT=587
MAIL_USERNAME=<smtp_benutzer_optional>
MAIL_PASSWORD=<smtp_passwort_optional>
MAIL_FROM=openhausakte@example.de
MAIL_FROM_NAME=OpenHausakte
MAIL_ENCRYPTION=tls
MAIL_TIMEOUT_SECONDS=10
```

Vor Echtdaten pruefen:

- [ ] `APP_URL` zeigt exakt auf die HTTPS-Adresse.
- [ ] `SESSION_COOKIE_SECURE=true` ist gesetzt.
- [ ] alle Standardpasswoerter wurden ersetzt.
- [ ] SMTP-Werte sind gesetzt, falls Wartungserinnerungen im Pilot genutzt werden.
- [ ] Fuer den SMTP-Test `MAIL_ENABLED=true` setzen; bei Fehlern wieder auf `false` setzen, bei Erfolg aktiviert lassen.
- [ ] `.env` ist nicht Bestandteil von Git oder App-Backups.
- [ ] Betreiber weiss, wo `.env` sicher abgelegt ist.

## 4. Deployment-Probelauf

Auf dem Zielhost:

```bash
docker compose up -d --build
docker compose exec -T app composer install --no-interaction
docker compose exec -T app php app/bin/migrate.php
docker compose exec -T app php app/bin/seed.php
```

Danach im Browser:

- [ ] `/login` ueber HTTPS oeffnen.
- [ ] Admin anmelden.
- [ ] Startpasswort sofort aendern.
- [ ] Unter `/settings` Dark Theme setzen, Logout/Login pruefen, danach wieder auf Hell oder gewuenschtes Pilot-Theme setzen.
- [ ] Falls SMTP genutzt wird: per CLI `docker compose exec -T app php app/bin/send-test-email.php --to=<empfaenger>` oder als Admin unter `/settings` eine Test-E-Mail senden und Zustellung pruefen.
- [ ] Testobjekt anlegen.
- [ ] Raum mit Foto anlegen.
- [ ] Geraet mit Hauptfoto und Typenschildfoto anlegen.
- [ ] Raumdokument hochladen.
- [ ] Geraetedokument hochladen.
- [ ] Wartungsregel anlegen und erledigen.
- [ ] `/maintenance` pruefen.
- [ ] Wartungserinnerungen per `docker compose exec -T app php app/bin/send-maintenance-reminders.php --dry-run` pruefen.
- [ ] Timeline-Eintraege pruefen.
- [ ] QR-Link pruefen.
- [ ] Objektakte drucken und Objekt-ZIP exportieren.
- [ ] Druckakten und QR-Druckseiten bei gespeichertem Dark Theme auf helle, scanbare Darstellung pruefen.

## 5. Sicherheits-Smoke

- [ ] `/dashboard` ohne Login leitet nach `/login`.
- [ ] `/settings` ohne Login leitet nach `/login`.
- [ ] Dokumente und Fotos sind nicht direkt aus `app/storage` erreichbar.
- [ ] POST ohne CSRF liefert `403`.
- [ ] POST auf `/settings/theme` ohne CSRF liefert `403`.
- [ ] POST auf `/settings/notifications/test` ohne CSRF liefert `403`.
- [ ] SMTP-Test-E-Mail schreibt keine neuen `notification_log`-Eintraege.
- [ ] `/manifest.json`, `/service-worker.js` und `/offline.html` liefern `200`.
- [ ] Login-Cookie ist im Browser als `Secure` sichtbar.
- [ ] MariaDB-Port ist von extern nicht erreichbar.

## 6. Backup und Restore

Vor Echtdaten:

```bash
bash scripts/backup.sh
bash scripts/restore.sh --dry-run backups/openhausakte-YYYYmmdd-HHMMSS.tar.gz
bash scripts/test-restore.sh backups/openhausakte-YYYYmmdd-HHMMSS.tar.gz
```

Abnahme:

- [ ] Backup-Archiv wurde erzeugt.
- [ ] Dry-Run-Restore ist erfolgreich.
- [ ] isolierter Restore-Test ist erfolgreich.
- [ ] `.env` wurde separat gesichert.
- [ ] Betreiber kann Backup-Speicherort und Restore-Ablauf erklaeren.

## 7. Smartphone-Abnahme

Die detaillierte Durchfuehrung und das Ergebnisprotokoll stehen in `docs/MOBILE_UPLOAD_ACCEPTANCE.md`. Auf echtem Zielsystem mit HTTPS testen:

- [ ] iPhone Safari normaler Tab: Login und alle Uploadtypen pruefen.
- [ ] iPhone Home-Screen-PWA: App vom Home-Bildschirm starten, dort einloggen und alle Uploadtypen pruefen.
- [ ] Android Chrome normaler Tab: Login und alle Uploadtypen pruefen.
- [ ] Android installierte PWA: App aus dem Launcher starten, dort einloggen und alle Uploadtypen pruefen.
- [ ] Kamera-Capture fuer Raumfoto, Geraete-Hauptfoto, Typenschildfoto und Scan-Upload funktioniert auf iPhone und Android-Smartphone.
- [ ] Dateiauswahl fuer Raumfoto, Geraete-Hauptfoto, Typenschildfoto, Raumdokument, Geraetedokument und Scan-Upload funktioniert in jedem Pflichtkontext.
- [ ] Negative Uploadtests fuer falschen Dateityp und Datei ueber Limit wurden sichtbar und ohne kaputte Datensaetze abgelehnt.
- [ ] Light-/Dark-Theme ist auf Smartphone gut lesbar; keine dunkle Schrift auf dunklem Grund und keine helle Schrift auf hellem Grund.
- [ ] Offline-Start zeigt Offline-Hinweis oder gecachte Shell, aber keine falsche Offline-Erfassung.
- [ ] Ergebnis mit Geraeten, OS-/Browser-Versionen, Ziel-URL, Release/Build und offenen Grenzen in `PROJECT_STATUS.md` dokumentieren.

## 8. Pilot-Freigabe

Go fuer echte Kundendaten nur, wenn:

- [ ] Zielsystem-Smoke bestanden ist.
- [ ] Backup und isolierter Restore-Test bestanden sind.
- [ ] Smartphone-Abnahme auf iOS und Android bestanden ist.
- [ ] Betreiberzugang, Adminzugang und `.env` sicher dokumentiert sind.
- [ ] erster Pilotumfang auf 1 bis 2 Objekte begrenzt ist.

Nach 1 bis 2 Wochen Pilotbetrieb sammeln:

- Uploads und Kamera-Nutzung
- QR-Code-Nutzung im Feld
- Wartungsworkflow
- Light-/Dark-Theme im Tages- und Energiesparbetrieb
- mobile Bedienbarkeit
- Export/Backup-Prozess
- fehlende Pflichtfelder oder irrefuehrende UI-Stellen

## 9. Rollback

Vor jedem Update:

```bash
bash scripts/backup.sh
git rev-parse --short HEAD
git tag --points-at HEAD
```

Rueckfallpfad:

- [ ] neuen Stand stoppen.
- [ ] vorherigen Git-Tag auschecken.
- [ ] Container neu bauen/starten.
- [ ] Restore nur ausfuehren, wenn Datenbank/Storage wirklich zurueckgesetzt werden sollen.

Restore ist destruktiv und ersetzt Datenbank sowie `app/storage`. Es darf nur mit bewusstem `--yes` auf dem Zielsystem ausgefuehrt werden.
