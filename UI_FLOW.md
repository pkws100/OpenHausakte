# UI_FLOW.md – Mobile-First Bedienfluss

## Designziel

OpenHausakte soll auf dem Smartphone zuerst funktionieren. Desktop ist wichtig, aber nicht führend.

Die App wird häufig direkt vor einem Gerät genutzt:

- im Keller
- im Heizraum
- in der Küche
- im Serverraum
- in der Garage
- an der PV-Anlage
- im Laden
- beim Kunden

## Grundnavigation

Untere oder obere Hauptnavigation:

- Dashboard
- Objekte
- Wartung
- Suche
- Einstellungen

## Dashboard

Mobile Karten:

```text
[+ Schnell erfassen]

[Fällige Wartungen: 3]
[Demnächst fällig: 5]
[Objekte: 2]
[Geräte: 48]

[Zuletzt geändert]
- Klimaanlage Schlafzimmer
- Heizung Keller
- Router Büro
```

## Schnell erfassen

Zentraler MVP-Workflow.

### Ablauf

1. Objekt wählen oder neu anlegen
2. Raum wählen oder neu anlegen
3. Gerät benennen
4. Foto aufnehmen/hochladen
5. Typenschildfoto optional aufnehmen
6. Kategorie optional wählen
7. Hersteller/Modell/Seriennummer optional erfassen
8. Beleg optional hochladen
9. Wartung optional anlegen
10. speichern

### Wichtig

- Nur Gerätename und Raum sind Pflicht
- Alle anderen Felder müssen überspringbar sein
- Nach Speichern direkt zur Geräte-Detailseite
- Von dort weitere Dokumente/Wartungen ergänzen

## Objekt-Detailseite

Zeigt:

- Objektname
- Foto
- Adresse optional
- Räume als Karten
- Button „Raum hinzufügen“
- Button „Gerät suchen“
- Button „Export vorbereiten“ optional später

## Raum-Detailseite

Zeigt:

- Raumname
- Raumfoto
- QR-Code
- Geräte als Karten
- Dokumente zum Raum
- Button „Gerät hinzufügen“
- Button „Dokument hochladen“

Gerätekarte:

```text
[Foto]
Gerätename
Hersteller / Modell
Status
Nächste Wartung
```

## Geräte-Detailseite

Wichtigste Seite.

Abschnitte:

1. Kopfbereich
   - Name
   - Status
   - Raum/Objekt
   - Hauptfoto

2. Schnellaktionen
   - Wartung erledigen
   - Defekt melden
   - Dokument hochladen
   - Bearbeiten
   - PDF exportieren

3. Stammdaten
   - Kategorie
   - Hersteller
   - Modell
   - Seriennummer
   - Kaufdatum
   - Installationsdatum
   - Garantie bis

4. Fotos
   - Hauptfoto
   - Typenschildfoto

5. Dokumente
   - Liste mit Typ, Titel, Datum

6. Wartungen
   - aktive Wartungsregeln
   - letzte Wartungen

7. Timeline
   - chronologische Ereignisse

8. QR-Code

## Wartungsseite

Zeigt:

- heute fällig
- überfällig
- nächste 30 Tage
- erledigt zuletzt

Aktion:

- Wartung als erledigt markieren
- Notiz eintragen
- Foto/Dokument optional hochladen

## Suche

Suchfeld prominent.

Suchergebnisse als Karten:

- Gerätename
- Raum
- Objekt
- Hersteller/Modell
- Seriennummer
- Status

## Formulare

Mobile Regeln:

- große Eingabefelder
- große Buttons
- wenige Pflichtfelder
- Dateiupload direkt sichtbar
- Speichern-Button sticky am unteren Rand optional
- lange Formulare in Abschnitte trennen

## Desktop

Desktop darf mehr Tabellen und Spalten anzeigen, aber nur als Ergänzung. Mobile Ansicht darf nicht schlechter sein.

## PWA

MVP optional:

- `manifest.json`
- App-Name
- Icon
- Theme-Color
- Start-URL
- Display standalone
- Service Worker fuer App-Shell und Offline-Hinweisseite

Offline-Erfassung ist nicht MVP. Die App darf offline starten und einen Hinweis zeigen; Datenerfassung, Uploads und Synchronisierung bleiben onlinepflichtig.
