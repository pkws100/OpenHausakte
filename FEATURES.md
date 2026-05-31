# FEATURES.md – Funktionsumfang OpenHausakte

## Feature-Prioritäten

### Muss in MVP 0.1

- Login
- Dashboard
- Objekte
- Räume
- Geräte
- Fotos
- Dokumente
- Wartungsregeln
- Wartungshistorie
- Geräte-Timeline
- QR-Codes
- Suche
- geschuetzte HTML-Druckakten mit Browserfunktion "Als PDF speichern"
- ZIP-Export fuer einzelne Objektakte inklusive Dokumenten
- Docker-Installation
- installierbares PWA-Minimum ohne Offline-Datensynchronisierung
- Light-/Dark-Theme pro Benutzer
- serverseitige Wartungsbenachrichtigungen per E-Mail; Telegram und Browser-Push sind optionale, standardmaessig deaktivierte Zusatzkanaele fuer Betreiber, aber keine MVP-Abnahmevoraussetzung

### Soll nach MVP 0.1

- serverseitiger PDF-Export fuer Geraet/Raum
- ZIP-Export für Objekt/Gerät
- Wartungskalender
- Ausbau der E-Mail-Erinnerungen, z. B. Vorlagen oder Kalenderlogik
- bessere Rechteverwaltung
- Import/Export CSV
- Datensicherung über UI
- Mehrbenutzer je Objekt

### Später / Pro / Optional

- OCR
- KI-Auswertung von Belegen
- automatische Garantieermittlung
- weitergehende Push-Szenarien ausserhalb von Wartungserinnerungen
- Mandantenfähigkeit
- Handwerkerzugang
- Hosted-Version
- White-Label
- REST-API
- mobile Offline-Erfassung mit spaeterer Synchronisierung
- Barcode-/QR-Code-Scanner
- Geräteerkennung anhand Typenschildfoto

## MVP-Funktionen im Detail

### 1. Dashboard

Das Dashboard zeigt:

- Anzahl Objekte
- Anzahl Räume
- Anzahl Geräte
- fällige Wartungen
- demnächst fällige Wartungen
- zuletzt geänderte Geräte
- Button „Schnell erfassen“
- Suche

### 2. Objekte

Ein Objekt kann sein:

- Haus
- Wohnung
- Büro
- Werkstatt
- Laden
- Kundenobjekt
- Ferienwohnung

Funktionen:

- anlegen
- bearbeiten
- deaktivieren/archivieren
- Detail anzeigen
- Räume anzeigen
- Foto optional

### 3. Räume

Funktionen:

- Raum im Objekt anlegen
- Raum bearbeiten
- Raumfoto speichern
- Geräte im Raum anzeigen
- QR-Code anzeigen
- Schnellaktion „Gerät hinzufügen“

### 4. Geräte

Funktionen:

- Gerät anlegen
- Gerät bearbeiten
- Gerätefoto speichern
- Typenschildfoto speichern
- Kategorie wählen
- Hersteller/Modell/Seriennummer speichern
- Kauf-/Installations-/Garantie-Datum speichern
- Status setzen
- Timeline anzeigen
- Dokumente anzeigen
- Wartungen anzeigen
- QR-Code anzeigen

### 5. Fotos und Dokumente

Funktionen:

- Raumfoto speichern
- Geraete-Hauptfoto speichern
- Typenschildfoto speichern
- Upload pro Gerät
- Upload pro Raum
- Dokumenttyp wählen
- Dokumenttitel vergeben
- Dokument anzeigen/herunterladen
- Dokument löschen
- Dateityp prüfen

Erlaubte Dateitypen im MVP:

- PDF
- JPG/JPEG
- PNG
- WEBP
- AVIF als Eingabeformat; Speicherung bleibt normalisiertes JPEG
- TXT optional

### 6. Wartungen

Funktionen:

- Wartungsuebersicht fuer faellige und kommende Regeln anzeigen
- Wartungsregel anlegen
- Intervall definieren
- nächste Fälligkeit berechnen
- Wartung erledigen
- Notiz erfassen
- Kosten optional speichern
- Wartung in Timeline schreiben

### 7. Timeline

Automatische Timeline-Ereignisse:

- Gerät angelegt
- Dokument hochgeladen
- Wartung erledigt
- Status geändert
- Gerät geändert

Manuelle Timeline-Ereignisse:

- Defekt
- Reparatur
- Austausch
- Entsorgung
- Notiz

### 8. QR-Codes

QR-Codes sollen auf eine interne Detailseite verweisen.

Beispiele:

- `/r/{qr_token}` für Raum
- `/a/{qr_token}` für Gerät

Die Detailseite muss Login verlangen, außer später bewusst öffentliche Tokens umgesetzt werden.

### 9. Suche

MVP-Suche über:

- Gerätename
- Hersteller
- Modell
- Seriennummer
- Inventarnummer
- Raumname

### 10. Export / Druckakten

Die MVP-Exportloesung besteht aus geschuetzten HTML-Druckakten fuer Geraet, Raum und Objekt. PDF-Dateien koennen ueber die Browserfunktion "Als PDF speichern" erzeugt werden. Zusaetzlich kann eine Objektakte als ZIP inklusive aktiver Dokumente exportiert werden.

Die Geraeteakte enthaelt:

- Gerätename
- Objekt/Raum
- Kategorie
- Hersteller
- Modell
- Seriennummer
- Kaufdatum
- Installationsdatum
- Garantie bis
- Status
- Notizen
- Dokumentliste
- Wartungsliste
- Timeline

Ein echter serverseitiger PDF-Export bleibt ein optionaler spaeterer Ausbaupunkt und ist kein Pflichtpunkt fuer Version 0.1.

### 11. PWA-Minimum

Das MVP enthaelt ein verlinktes Web-App-Manifest, PNG-Icons, Apple-Touch-Icon, Theme-Farbe, Service-Worker-Registrierung und eine Offline-Hinweisseite. Der Service Worker cached nur die App-Shell und statische Dateien. Echte Offline-Erfassung, Upload-Queue oder spaetere Synchronisierung sind bewusst nicht Teil von Version 0.1.

### 12. Einstellungen und Theme

Angemeldete Benutzer koennen unter `Einstellungen` zwischen heller und dunkler Oberflaeche waehlen. Die Praeferenz wird pro Benutzer gespeichert und serverseitig ueber `data-theme` auf alle Seiten angewendet. Vor Login folgt die Login-Seite dem Systemtheme des Browsers.

### 13. Wartungserinnerungen

Angemeldete Benutzer koennen unter `Einstellungen` E-Mail-Erinnerungen fuer faellige und bald faellige Wartungen aktivieren und eine Vorlaufzeit in Tagen setzen. Admins koennen dort zusaetzlich eine SMTP-Test-E-Mail an die eigene Benutzeradresse senden. Telegram und Browser-Push sind optionale, standardmaessig deaktivierte Zusatzkanaele fuer Betreiberinstallationen; Bot-Token, VAPID-Schluessel und echte externe Zustellung bleiben Betreiber-Smokes und sind keine Voraussetzung fuer die MVP-Abnahme. Die serverseitige CLI `app/bin/send-maintenance-reminders.php` sammelt berechtigungsbewusst Kandidaten, versendet gebuendelte Nachrichten per aktivem Kanal und protokolliert erfolgreiche Einzel-Erinnerungen dedupliziert in `notification_log`. Fuer Betreiber-Smokes steht zusaetzlich `app/bin/send-test-email.php --to=...` zur Verfuegung.

Geraete ohne aktive Wartungsregel sind unter `/maintenance?filter=missing_rules` auffindbar und koennen von dort bei Schreibrecht mit einer Wartungsregel versehen werden. Browser-Push ist nur als optionaler Wartungs-Erinnerungskanal enthalten; allgemeine Push-Szenarien, Offline-Erfassung, Upload-Queue und Synchronisierung bleiben ausserhalb des MVP. Der optionale Docker-Scheduler ist per Compose-Profil aktivierbar und wird nicht automatisch gestartet.

## Bedienprinzip

Jede zentrale Funktion muss mobil mit wenigen Klicks erreichbar sein.

Kein großes Tabellenlayout als Primäransicht auf dem Smartphone. Kartenansichten bevorzugen.
