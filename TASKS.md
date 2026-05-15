# TASKS.md – Entwicklungsplan OpenHausakte

Diese Datei wird von Codex fortlaufend gepflegt.

Status-Legende:

- `[ ]` offen
- `[~]` in Arbeit
- `[x]` erledigt
- `[!]` blockiert/Problem

## Phase 0 – Projektinitialisierung

- [x] Projektstruktur gemäß `FILEMAP.md` anlegen
- [x] `docker-compose.yml` erstellen
- [x] `.env.example` erstellen
- [x] PHP-Container konfigurieren
- [x] Nginx-Container konfigurieren
- [x] MariaDB-Container konfigurieren
- [x] Composer initialisieren
- [x] README mit Installationsschritten ergänzen
- [x] Projekt lokal per Docker starten

## Phase 1 – Grundsystem

- [x] Datenbankverbindung implementieren
- [x] Migrationssystem implementieren
- [x] Basistabellen anlegen
- [x] Admin-Seed oder Setup-Assistent erstellen
- [x] Routing-Grundstruktur erstellen
- [x] BaseController oder ähnliche Grundklasse erstellen
- [x] Template-Layout erstellen
- [x] Fehlerseiten 403/404/500 erstellen
- [x] Logging-Grundlage erstellen
- [x] HEAD-Requests fuer GET-Routen unterstuetzen
- [x] HEAD-Requests fuer geschuetzte Datei-/Thumbnail-Routen haerten
- [x] POST-Redirects nach Formularaktionen auf 303 haerten
- [x] sichtbare Versionsanzeige fuer lokale/VPS-Staende ergaenzen
- [x] QR-Ziel-URLs fuer Deployment und Reverse Proxy haerten
- [x] oeffentliche Impressum- und Datenschutz-Grundlagen mit Betreiberkonfiguration ergaenzen

## Phase 2 – Authentifizierung

- [x] Login-Seite erstellen
- [x] Logout implementieren
- [x] Passwort-Hashing mit `password_hash()` implementieren
- [x] Session-Schutz implementieren
- [x] CSRF-Schutz implementieren
- [x] geschützte Routen absichern
- [x] Admin-Benutzer anlegen
- [x] Passwortänderung für eingeloggten Benutzer implementieren
- [x] Einstellungen mit Light-/Dark-Theme pro Benutzer implementieren
- [x] Admin-Benutzerverwaltung implementieren
- [x] globale Rollen `admin`, `manager`, `editor`, `readonly` implementieren
- [x] Objektberechtigungen fuer Nicht-Admins implementieren
- [x] Manager-Rolle als objektbezogene Team-/Zugriffsverwaltung ausbauen
- [x] Admin-Passwort-Reset mit erzwungener Passwortaenderung implementieren
- [x] letzten aktiven Admin vor Deaktivierung/Herabstufung schuetzen

## Phase 3 – Dashboard

- [x] Mobile-First-Dashboard erstellen
- [x] Schnellaktionen anzeigen
- [x] fällige Wartungen anzeigen
- [x] demnächst fällige Wartungen anzeigen
- [x] einfache Objekt-/Raum-/Geraete-Kennzahlen anzeigen
- [x] Upload-Dateianzahl und belegten Speicher im Dashboard anzeigen
- [x] Statistikseite mit Laufzeit-, Garantie-, Wartungs- und Reparaturdiagrammen ergaenzen
- [x] zuletzt geänderte Geräte anzeigen
- [x] Sucheinstieg anzeigen

## Phase 4 – Objekte

- [x] Objektliste erstellen
- [x] Objekt anlegen
- [x] Objekt bearbeiten
- [x] Objekt deaktivieren/löschen
- [x] Objekt-Detailseite erstellen
- [x] Objekt-Thumbnail optional unterstützen
- [x] Objekt-Thumbnail automatisch verkleinern und als JPEG normalisieren
- [x] EXIF-Ausrichtung bei Objekt-Thumbnails berücksichtigen
- [ ] Objektfoto optional unterstützen
- [x] Räume eines Objekts anzeigen

## Phase 5 – Räume

- [x] Raumliste je Objekt
- [x] Raum anlegen
- [x] Raum bearbeiten
- [x] Raum deaktivieren/löschen
- [x] Raumfoto hochladen
- [x] Raum-Detailseite
- [x] Geräte im Raum anzeigen
- [x] QR-Code für Raum erzeugen
- [x] Schnellaktion „Gerät in diesem Raum anlegen“

## Phase 6 – Geräte / Assets

- [x] Gerät anlegen
- [x] Gerät bearbeiten
- [x] Gerät archivieren/löschen
- [x] Gerätstatus verwalten
- [x] Hersteller/Modell/Seriennummer speichern
- [x] Kaufdatum/Installationsdatum/Garantie speichern
- [x] Hauptfoto hochladen
- [x] Typenschildfoto hochladen
- [x] Geräte-Detailseite erstellen
- [x] QR-Code für Gerät erzeugen
- [x] Geräte-Timeline anzeigen
- [x] einfache Suche nach Gerät, Seriennummer, Inventarnummer, Hersteller, Modell
- [x] Review-Finding zum normalen Geraetestatus `Archiviert` beheben

## Phase 7 – Dokumente

- [x] Dokumente pro Gerät hochladen
- [x] Bilddateien bei Geräte-Dokumenten automatisch verkleinern und als JPEG normalisieren
- [x] Beleg-/Dokumentfoto als optimierten Scan fuer Raum- und Geraetedokumente erfassen
- [x] AVIF als Bild-Upload-Eingabeformat mit JPEG-Normalisierung unterstuetzen
- [x] AVIF-UI-/Workflow-/Code-Review nachziehen und Findings beheben
- [x] Upload-Review-Findings fuer Bilddimensionen, Dateihygiene und mobile Dokumentanzeige beheben
- [x] Dokumente pro Raum hochladen
- [x] Dokumenttypen unterstützen
- [x] sichere Dateinamen erzeugen
- [x] Dateitypen prüfen
- [x] Uploadgrößenlimit erzwingen
- [x] Dokumentliste anzeigen
- [x] Dokument herunterladen/anzeigen
- [x] Dokument löschen
- [x] Zugriffsschutz für Dokumente sicherstellen

## Phase 8 – Wartungen

- [x] Wartungsregel pro Gerät anlegen
- [x] Intervall in Tagen/Wochen/Monaten/Jahren speichern
- [x] nächste Fälligkeit berechnen
- [x] Wartung als erledigt markieren
- [x] Wartungsereignis mit Notiz speichern
- [x] Wartungsuebersicht ueber Hauptnavigation anzeigen
- [ ] optional Foto/Dokument zur Wartung hochladen
- [x] fällige Wartungen im Dashboard anzeigen
- [x] Wartungshistorie im Gerät anzeigen
- [x] serverseitige E-Mail-Erinnerungsbasis fuer faellige Wartungen implementieren
- [x] Benachrichtigungseinstellungen pro Benutzer unter Einstellungen ergaenzen
- [x] dedupliziertes `notification_log` fuer Wartungserinnerungen ergaenzen
- [x] SMTP-Test-E-Mail per Einstellungen und CLI ergaenzen
- [x] Telegram-Wartungserinnerungen pro Benutzer mit Chat-ID und Testnachricht ergaenzen
- [x] Browser-Push-Wartungserinnerungen pro Benutzer und Geraet mit VAPID und Testnachricht ergaenzen
- [x] Wartungsuebersicht fuer Geraete ohne aktive Wartungsregel ergaenzen
- [x] optionalen Docker-Scheduler fuer Wartungserinnerungen per Compose-Profil ergaenzen

## Phase 9 – Timeline / Ereignisse

- [x] Ereignistabelle implementieren
- [x] automatische Ereignisse erzeugen bei Erstellung, Änderung, Wartung, Dokumentupload
- [x] manuelles Ereignis erfassen
- [x] Ereignis bearbeiten
- [x] Ereignis archivieren/löschen
- [x] Ereignistypen definieren
- [x] Timeline auf Geräte-Detailseite anzeigen
- [ ] Timeline filterbar machen, falls einfach möglich

## Phase 10 – Export

- [x] druckbare Geräteakte für einzelnes Gerät implementieren
- [x] druckbare Raumakte für einzelnen Raum implementieren
- [x] druckbare Objektakte für einzelnes Objekt implementieren
- [x] ZIP-Export für einzelne Objektakte implementieren
- [x] importfaehigen Objekt-Bundle-Export implementieren
- [x] Admin-Import fuer Objekt-Bundles implementieren
- [x] Browser-„Als PDF speichern“ als MVP-PDF-Weg dokumentieren
- [ ] serverseitigen PDF-Export für Geräte optional später implementieren
- [ ] serverseitigen PDF-Export für Raum optional später vorbereiten
- [ ] ZIP-Export für Gerät vorbereiten oder dokumentieren
- [x] keine Fake-Exportbuttons ohne Funktion anzeigen

## Phase 11 – PWA und Smartphone-Komfort

- [x] Manifest erstellen
- [x] App-Icons hinterlegen
- [x] grundlegenden Service Worker optional implementieren
- [ ] Kamera-/Dateiupload mobil testen
- [x] große Buttons für Schnellaktionen
- [x] Tablet-Layout fuer Login, Dashboard und Formulare pruefen/anpassen
- [x] Mobile-First-UI-/Usability-Review fuer zentrale MVP-Flows durchfuehren
- [x] responsive Tabellen vermeiden oder mobil umbrechen
- [x] Offline-Funktion nur vorbereiten, nicht erzwingen
- [x] Light-/Dark-Theme mobil und desktop visuell pruefen
- [x] aktive Hauptnavigation in Light und Dark sichtbar markieren
- [x] Klick- und Ladezustand fuer Formular- und Link-Aktionen ergaenzen
- [x] Formular-Ladezustand fuer native POST-/Multipart-Redirects haerten
- [x] konsistentes Button- und Aktionssystem fuer Bearbeiten, Speichern, Wartung, Archivieren, Export, Download, Druck und QR umsetzen
- [x] Formular-Submit-Buttons fuer Scan-/Upload-Flows explizit touch-tauglich haerten und in Light/Dark pruefen
- [x] Raum- und Geraetekarten mit Foto-Thumbnails oder Platzhaltern ausstatten
- [x] Objektliste sortierbar machen und Kartenaktionen einklappbar halten
- [x] Geraeteanzahl-Badge auf Raumkarten anzeigen
- [x] Raumkarten einklappbar machen und nach Sortiernummer auf-/absteigend sortieren
- [x] Dashboard-Kennzahlen als Links mit Raum-, Geraete- und Wartungs-Drilldowns umsetzen
- [x] Dashboard-Schnellaktionen um geschuetzten Erfassungsassistenten fuer Objekt, Raum, Geraet und Dokument/Beleg erweitern
- [x] Upload-Speicher-Drilldown mit Dateitypen, Dateiliste und freiem Storage-Volume-Speicher ergaenzen
- [x] Geraeteuebersicht mit verlinktem Kontextpfad, einklappbaren Karten und Wartungs-Badge vereinheitlichen
- [x] Geraetekarten um Wartungsdistanz, Datenvollstaendigkeit und stabile geschuetzte Thumbnail-Varianten ergaenzen
- [x] Geraete-Detailseite mit verlinktem Kontextpfad zu Objekt, Raumuebersicht und Geraeteliste ausstatten
- [x] Objekt-Detailseite mit direkter objektweiter Geraeteliste ergaenzen
- [x] Browser-Push als optionalen PWA-Benachrichtigungskanal fuer Wartungen ergaenzen
- [x] iOS-/iPadOS-Hinweis fuer Browser-Push-Aktivierung ueber Home-Screen-Web-App klar formulieren
- [x] Login-Installbutton fuer Browser mit nativem PWA-Installprompt ergaenzen
- [x] PWA-Service-Worker gegen fehlende optionale Shell-Assets haerten
- [x] Page-Header-Layout fuer breite Split-View-/DevTools-Fenster stabilisieren

## Phase 12 – Tests und Qualität

- [x] manuelle Backup-/Restore-Scripts fuer Datenbank und Storage ergaenzen
- [x] isolierten Restore-Test fuer Backup-Archive ergaenzen
- [x] Release- und Deployment-Checkliste ergaenzen
- [x] Release-Notizen fuer MVP-Release-Kandidat ergaenzen
- [x] Produktiv-Pilot-Runbook fuer echten Docker-Host ergaenzen
- [x] Release-Dokumentation nach Theme-/Wartungsuebersicht-Nachzug aktualisieren
- [x] Release-Kandidat `v0.1.0-pl1-rc1` lokal vorbereiten
- [x] Restore-Archivpfade und Link-Eintraege vor Entpacken validieren
- [x] Feldtest-Haertung vor Testserver-Deployment durchfuehren
- [x] Benutzerverwaltung und Objektberechtigungen testen
- [x] UI-/Workflow-/Code-Review der Benutzerverwaltung nachziehen und Findings beheben
- [x] `php -l` über alle PHP-Dateien ausführen
- [x] einfache PHPUnit-Tests für Kernlogik ergänzen
- [x] lokales Qualitaets-Gate mit Unit-Tests, HTTP-Smoke, Script-Syntax und `git diff --check` ergaenzen
- [x] lokalen und produktiven PWA-App-Shell-Smoke fuer Service-Worker-Assets ergaenzen
- [x] IONOS-Deploy-Script mit Backup, rsync, Container-Recreate und Smoke-Checks ergaenzen
- [x] Migrationen auf leerer DB testen
- [x] Docker-Neustart testen
- [x] Login/Logout manuell testen
- [x] CRUD-Flows manuell testen
- [x] Uploads manuell testen
- [x] Wartungsberechnung testen
- [x] Wartungs-E-Mail-Erinnerungen per Dry-Run, MAIL_ENABLED=false, CSRF und Dedupe-Smoke testen
- [x] Wartungsbenachrichtigungen fuer E-Mail/Telegram per Dry-Run, deaktivierten Kanaelen, CSRF und Missing-Rules-Smoke testen
- [x] Wartungsbenachrichtigungen fuer Browser-Push per deaktiviertem Kanal, CSRF, CLI-Dry-Run und Settings-Smoke testen
- [x] SMTP-Test-E-Mail Failure-Mode und CSRF-Smoke testen
- [x] Druckakten und Objekt-ZIP-Export testen
- [x] Theme-Speicherung, CSRF-Schutz und Kontrast-Smoke testen
- [x] UI-/Workflow-/Code-Review fuer Theme-Nachzug nachziehen und Findings beheben
- [x] aktive Navigation und Ladezustands-Smoke im Browser testen
- [x] UI-/Workflow-/Code-Review fuer Objekt-Bundle-Transfer und Button-Konsolidierung nachziehen und Findings beheben
- [x] README finalisieren
- [x] `ACCEPTANCE_CRITERIA.md` Punkt für Punkt prüfen
