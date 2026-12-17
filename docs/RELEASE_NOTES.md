# OpenHausakte Release Notes

## Lizenz: AGPL-3.0-or-later

Stand: 2026-12-17

- OpenHausakte steht ab diesem Stand unter `AGPL-3.0-or-later`. `LICENSE` enthaelt den vollstaendigen Lizenztext, `composer.json` das SPDX-Kennzeichen. Zuvor war nur in `composer.json` MIT angegeben; fruehere Staende bleiben unter MIT erhaeltlich.

## Nach `v0.1.0-pl1-rc1` - Release-Nachtrag fuer aktuellen Arbeitsstand

Stand: 2026-05-31

Hinweis: Der Git-Tag `v0.1.0-pl1-rc1` zeigt auf den vorbereiteten Produktiv-Pilot-Release-Kandidaten. Die folgenden Nachzuege liegen im aktuellen Arbeitsstand danach und muessen vor Auslieferung als neuer Commit/Tag festgehalten werden.

- Doku-Source-of-Truth bereinigt: `TASKS.md` ist jetzt nur noch offene/naechste Arbeit, `PROJECT_STATUS.md` ist auf aktuellen Stand, offene Punkte, Risiken, Entscheidungen und letzte Pruefungen verschlankt; `AGENTS.md` und `CODEX_STARTPROMPT.md` dokumentieren diese Pflege-Regel.
- Jonas-/Juno-Go-Live-Readiness dokumentiert: technische Deployment-Probelaufe mit Testdaten sind erlaubt, echte Kundendaten oder produktive Live-Daten bleiben bis sauberem Release-Stand, gruenem lokalem Gate, Zielhost-Smoke, Backup/Restore-Test und bestandener iPhone-/Android-Smartphone-Abnahme gesperrt.
- Mobile-Upload-Abnahme geschaerft: echte iPhone- und Android-Smartphone-Tests sind Pflicht; Kamera-Capture und Dateiauswahl werden getrennt protokolliert; installierte PWA-Kontexte muessen aus Home-Screen/Launcher gestartet, dort eingeloggt und dort getestet werden.
- Betriebsdoku gehaertet: Uploadlimits werden nicht als frei wirksamer Operator-Knob dargestellt; dokumentiert sind 20 MB je Datei und 50 MB Gesamtrequest. Die Nginx-FastCGI-Konfiguration reicht eingehende `X-Forwarded-Host`-/`X-Forwarded-Proto`-Header weiter.
- Telegram und Browser-Push sind als optionale, standardmaessig deaktivierte Zusatzkanaele fuer Betreiberinstallationen dokumentiert und keine MVP-Abnahmevoraussetzung.
- Einstellungen-Seite erweitert: `/settings` buendelt Passwortaenderung und Light-/Dark-Theme-Auswahl pro Benutzer; `/account/password` bleibt kompatibel.
- Neue Migration `014_add_user_theme_preference.sql` ergaenzt `users.theme_preference` mit Default `light`.
- Layout setzt serverseitig `data-theme` und passende `theme-color`-Metadaten; vor Login folgt die Login-Seite dem Systemtheme.
- CSS-Farbwerte wurden auf kontrastreiche Light-/Dark-Tokens fuer Layout, Navigation, Formulare, Buttons, Hinweise, Status und Tabellen umgestellt.
- Druckakten und QR-Druckseiten erzwingen auch im Dark-Mode-Sitzungskontext eine helle, scanbare Bildschirm- und Druckdarstellung.
- Echte Wartungsuebersicht `/maintenance` ergaenzt und in der Hauptnavigation verlinkt.
- Serverseitige Wartungs-E-Mail-Erinnerungsbasis ergaenzt: Benutzerpraeferenz, SMTP-Konfiguration ueber `MAIL_*`, dedupliziertes `notification_log` und CLI `app/bin/send-maintenance-reminders.php`.
- SMTP-Testmoeglichkeiten ergaenzt: Admin-Test-Mail unter `/settings` sowie CLI `app/bin/send-test-email.php --to=...`; Test-Mails schreiben keine Reminder-Logs und nutzen einen kurzen SMTP-Timeout.
- Forced-Password-Flow gehaertet: Beim erzwungenen Passwortwechsel werden irrefuehrende Hauptnavigation und Dashboard-Zuruecklink ausgeblendet, Logout bleibt sichtbar.
- UI-/Workflow-/Code-Review fuer den Theme-Nachzug wurde nachgezogen; die gefundenen Punkte wurden behoben.

## 0.1.0-pl1-rc1 Produktiv-Pilot Release-Kandidat

Stand: 2026-05-10

Dieser Stand ist der Release-Kandidat fuer den kontrollierten Produktiv-Pilot auf einem echten Docker-Host mit HTTPS. Der naechste verpflichtende Schritt ist ein Zielsystem-Smoke auf VPS oder firmeneigenem Docker-Host, bevor echte Kundendaten angelegt werden.

### Enthalten seit `v0.1.0-mvp`

- Produktivlinie-1-Haertung mit Raumfotos, Geraete-Hauptfotos, Typenschildfotos und Raumdokumenten.
- Automatische Geraete-Timeline-Ereignisse fuer Anlage, Aenderung und Dokumentupload.
- Dashboard-Schnellaktionen und zuletzt geaenderte Geraete fuer den Feldalltag.
- PWA-Minimum mit verlinktem Manifest, PNG-Icons, Apple-Touch-Icon, Service Worker und Offline-Hinweisseite.
- Sicherheits- und Betriebsnachzuege fuer Security-Header, `SESSION_COOKIE_SECURE`, App-Shell-Cache und Restore-Test-Smoke.
- Neues Runbook fuer den Produktiv-Pilot: `docs/PRODUCTIVE_PILOT_RUNBOOK.md`.

### Nicht als erledigt markiert

- Echter Zielhost-Deploy mit Domain/HTTPS.
- iOS-/Android-Installation auf echten Geraeten.
- Kamera-/Dateiupload-Test auf echten Smartphones.
- Echte Offline-Erfassung mit spaeterer Synchronisierung.
- Serverseitiger PDF-Export und App-Store-App.

## Nach v0.1.0-mvp – Produktreife Benutzerverwaltung

- Einfache Admin-Benutzerverwaltung mit Aktiv/Deaktiv statt hartem Loeschen.
- Globale Rollen `admin`, `manager`, `editor`, `readonly` und Objektrollen `manager`, `editor`, `readonly`.
- Nicht-Admins sehen nur zugewiesene aktive Objekte; Dokumentdownload, Suche, QR-Ziele, Druckakten und ZIP-Export pruefen dieselbe Objektberechtigung.
- Admins koennen Passwoerter neu setzen; betroffene Benutzer muessen das Passwort beim naechsten Login aendern.
- Der letzte aktive Admin kann nicht deaktiviert oder herabgestuft werden.
- Review-Haertung: letzter-Admin-Schutz ist transaktional abgesichert, Readonly-Oberflaechen zeigen keine Schreibaktionen, erzwungene Passwortaenderung fuehrt danach zum urspruenglichen Ziel zurueck.
- Keine oeffentliche Registrierung, kein E-Mail-Passwortreset, keine 2FA/OAuth/LDAP und keine SaaS-Mandantenfaehigkeit.

## Produktivlinie 1 Haertung

- PWA-Minimum ergaenzt: Manifest ist im Layout verlinkt, App-Icons liegen als PNG vor, Apple-Touch-Icon und Theme-Farbe sind gesetzt, der Service Worker cached die App-Shell, holt statische Assets network-first nach und zeigt bei Navigation ohne Verbindung eine Offline-Hinweisseite.
- Raumfotos, Geraete-Hauptfotos und Typenschildfotos koennen hochgeladen werden; Bilder werden normalisiert und nur ueber geschuetzte Routen ausgeliefert.
- Raumdokumente sind umgesetzt und erscheinen in der Raumansicht, Raumakte und im Objekt-ZIP-Export.
- Automatische Geraete-Timeline-Ereignisse fuer Geraeteanlage, Geraeteaenderung und Dokumentupload ergaenzt; Wartungserledigungen erzeugen weiterhin Timeline-Eintraege.
- Dashboard zeigt Schnellaktionen und zuletzt geaenderte Geraete.
- Produktionshinweise fuer `APP_ENV=prod`, `APP_DEBUG=false`, HTTPS-`APP_URL` und `SESSION_COOKIE_SECURE=true` dokumentiert.
- Restore-Test-Script akzeptiert Login-Redirects mit `303 See Other`, passend zur gehaerteten POST-Redirect-Logik.

## 0.1.0-mvp Release-Kandidat

Stand: 2026-05-10

Dieser Stand ist ein Release-Kandidat fuer das erste kleine, self-hosted OpenHausakte-MVP. Er ist auf lokale Docker-Compose-Installationen und VPS-Betrieb hinter Reverse Proxy ausgelegt.

## Enthaltene Funktionen

- Docker-Compose-Setup mit Nginx, PHP-FPM und MariaDB
- `.env`-basierte Konfiguration, Admin-Seed, Migrationen und Versionsanzeige
- Login/Logout, Passwortaenderung, Session-Schutz und CSRF-Schutz
- Objekt-, Raum- und Geraeteverwaltung mit Archivierung
- Objekt-Thumbnails und Geraete-Dokumentuploads mit sicherer Ablage ausserhalb von `public`
- Bildnormalisierung fuer Objekt-Thumbnails und Geraete-Dokumentbilder
- Geraete-Timeline, manuelle Ereignisse, Wartungsregeln und Workflow "Wartung erledigen"
- Dashboard mit faelligen und demnaechst faelligen Wartungen
- Dashboard mit einfachen Objekt-/Raum-/Geraete-Kennzahlen
- geschuetzte QR-Codes fuer Raeume und Geraete inklusive Druckansicht
- globale Suche fuer aktive Objekte, Raeume und Geraete
- Suche beruecksichtigt bei Geraeten auch Seriennummer und Inventarnummer
- druckbare HTML-Akten fuer Geraete, Raeume und Objekte; PDF-Dateien koennen ueber die Browserfunktion "Als PDF speichern" erzeugt werden
- geschuetzter ZIP-Export fuer einzelne Objektakten
- manuelle Backup-/Restore-Scripts und isolierter Restore-Test
- Restore-Script validiert Storage-Archive vor dem Entpacken gegen Pfad-Traversal und Link-Eintraege
- Deployment-Checkliste fuer Installation, Updates, Reverse Proxy, Backups und Smoke-Tests

## Betriebs- und Sicherheitshinweise

- Vor produktivem Betrieb `.env` aus `.env.example` erstellen und alle Standardpasswoerter ersetzen.
- `APP_URL` muss auf die kanonische oeffentliche URL gesetzt werden, damit QR-Code-Ziele stabil sind.
- Oeffentlicher Betrieb sollte ausschliesslich ueber HTTPS erfolgen.
- `.env` wird bewusst nicht in Backups aufgenommen und muss separat sicher verwahrt werden.
- Uploads und Dokumente liegen unter `app/storage` und werden nur ueber geschuetzte Routen ausgeliefert.
- Datei- und Thumbnail-Routen unterstuetzen HEAD ohne Response-Body.
- Vor Updates immer `bash scripts/backup.sh` ausfuehren und den Restore mit `bash scripts/test-restore.sh ...` pruefen.

## Bekannte offene Punkte

- Serverseitiger PDF-Export ist noch nicht implementiert und bleibt ein optionaler spaeterer Ausbaupunkt.
- Echte Offline-Erfassung, Upload-Queue und spaetere Synchronisierung sind noch nicht implementiert.
- PWA-Installation wurde technisch vorbereitet; echte iOS-/Android-Geraetetests sowie Kamera-/Dateiuploads muessen auf dem Zielserver mit HTTPS erfolgen.
- Eine erste PHPUnit-Basis fuer externe-Dienst-freie Kernlogik ist vorhanden; breitere automatisierte Abdeckung fuer neue Join-, Export- und Upload-Pfade bleibt weiterer Ausbau.

## Release-Einschaetzung

Der Stand ist nach der Produktentscheidung zum Exportpfad ein tagbarer Kandidat fuer `v0.1.0-mvp`, sofern der finale Abgleich gegen `ACCEPTANCE_CRITERIA.md` keine anderen Blocker zeigt.

Produktentscheidung: Fuer `v0.1.0-mvp` ersetzen geschuetzte HTML-Druckakten, die Browserfunktion "Als PDF speichern" und der Objekt-ZIP-Export inklusive Dokumenten den urspruenglich geplanten serverseitigen PDF-Export. Serverseitiger PDF-Export ist kein Hinderungsgrund fuer `v0.1.0-mvp`.
