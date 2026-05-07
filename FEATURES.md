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
- PDF-Export für Gerät
- Docker-Installation

### Soll nach MVP 0.1

- PDF-Export für Raum
- ZIP-Export für Objekt/Gerät
- Wartungskalender
- E-Mail-Erinnerungen
- bessere Rechteverwaltung
- Import/Export CSV
- Datensicherung über UI
- Mehrbenutzer je Objekt

### Später / Pro / Optional

- OCR
- KI-Auswertung von Belegen
- automatische Garantieermittlung
- Push-Benachrichtigungen
- Mandantenfähigkeit
- Handwerkerzugang
- Hosted-Version
- White-Label
- REST-API
- mobile Offline-Erfassung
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

### 5. Dokumente

Funktionen:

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
- TXT optional

### 6. Wartungen

Funktionen:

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

### 10. PDF-Export Gerät

Der PDF-Export enthält:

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
- Hauptfoto, wenn vorhanden

## Bedienprinzip

Jede zentrale Funktion muss mobil mit wenigen Klicks erreichbar sein.

Kein großes Tabellenlayout als Primäransicht auf dem Smartphone. Kartenansichten bevorzugen.
