# TASKS.md - Offene Arbeitsliste OpenHausakte

Diese Datei ist keine Historie erledigter Arbeit. Sie enthaelt nur offene, blockierte oder bewusst als naechstes relevante Punkte.

Status-Legende:

- `[ ]` offen
- `[~]` in Arbeit
- `[!]` blockiert/Problem

Erledigte Arbeit wird nicht dauerhaft hier archiviert. Der aktuelle Produktstand steht in `PROJECT.md`, `FEATURES.md`, `DATABASE.md`, `SECURITY.md`, `UI_FLOW.md`, `DOCKER.md` und `FILEMAP.md`. Abnahmestatus steht in `ACCEPTANCE_CRITERIA.md`; kompakte Aenderungshistorie steht in `docs/RELEASE_NOTES.md`; der laufende Arbeitsstand steht in `PROJECT_STATUS.md`.

## MVP-Abnahme offen

- [ ] Kamera-/Dateiupload mobil testen: auf echten Smartphones mindestens iPhone Safari-Tab, iPhone Home-Screen-PWA, Android Chrome-Tab und Android installierte PWA nach `docs/MOBILE_UPLOAD_ACCEPTANCE.md`.

## Produktiv-Pilot offen

- [ ] Zielhost-Smoke auf der tatsaechlichen HTTPS-Instanz durchfuehren und `APP_URL`, `APP_VERSION`, `APP_BUILD`, Datum und Ergebnis in `PROJECT_STATUS.md` dokumentieren.
- [ ] Backup und isolierten Restore-Test auf dem Zielhost oder mit produktionsnahem Zielhost-Backup pruefen.
- [ ] Echten SMTP-Versand mit Betreiber-Mailkonto testen, falls E-Mail-Erinnerungen im Pilot genutzt werden.
- [ ] Optionale Telegram-/Browser-Push-Zustellung nur bei aktivierter Betreiberkonfiguration mit echten Secrets und echter Geraete-Subscription pruefen.

## Optionale spaetere Ausbaupunkte

- [ ] Objektfoto zusaetzlich zum bestehenden Objekt-Thumbnail optional unterstuetzen.
- [ ] Foto/Dokument direkt beim Wartung-erledigen-Workflow hochladen.
- [ ] Timeline filterbar machen, falls der Zusatznutzen den UI-Aufwand rechtfertigt.
- [ ] ZIP-Export fuer einzelne Geraete vorbereiten oder explizit als Nicht-MVP-Ausbau dokumentieren.
- [ ] Serverseitigen PDF-Export fuer Geraet/Raum optional spaeter umsetzen.
- [ ] Echte Offline-Erfassung mit Upload-Queue und spaeterer Synchronisierung nur nach stabiler Produktivlinie konzipieren.

## PK-WS Connect

- [ ] Optionalen Compose-Dienst in einem isolierten Docker-Teststack mit einem Entwicklungs-Empfänger koppeln. Web-Status und Empfang im System Monitor prüfen und die Installation anschließend deaktivieren.

## Tests und Qualitaet

- [ ] Zusaetzliche PHPUnit-Tests fuer neue Join-, Export- und Upload-Pfade ergaenzen.
- [ ] Vor jedem Commit oder Zielhost-Rollout `bash scripts/test-local-quality.sh` ausfuehren.
- [ ] Nach jeder Doku- oder Konfigurationsaenderung mindestens `git diff --check` ausfuehren.
