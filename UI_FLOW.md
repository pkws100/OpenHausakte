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

## Einstellungen

Die Einstellungen enthalten im MVP:

- Theme-Auswahl Hell/Dunkel pro Benutzer
- Wartungs-E-Mail-Erinnerungen aktivieren/deaktivieren
- optionale Telegram-Erinnerungen mit Chat-ID aktivieren/deaktivieren
- optionale Browser-Push-Erinnerungen fuer dieses Benutzerkonto aktivieren/deaktivieren und das aktuelle Geraet registrieren
- Vorlaufzeit fuer Wartungserinnerungen je Kanal in Tagen
- Admin-Test-E-Mail an eigene Benutzeradresse senden
- optionale Telegram-Testnachricht an die eigene Chat-ID senden
- optionale Push-Testnachricht an aktive Browser-Push-Geraete senden
- Link zu Geraeten ohne aktive Wartungsregel
- Passwort aendern

Vor dem Login folgt die Login-Seite dem Systemtheme des Browsers. Nach dem Login gilt die gespeicherte Benutzerpraeferenz.
Die E-Mail-Adresse fuer Erinnerungen wird durch Admins in der Benutzerverwaltung gepflegt. Der SMTP-Test ist eine Admin-Funktion und prueft nur die eigene Admin-Adresse.
Telegram und Browser-Push sind optionale, standardmaessig deaktivierte Zusatzkanaele fuer Betreiberinstallationen und keine Voraussetzung fuer die MVP-Abnahme. Der Telegram-Bot-Token wird nicht in der UI gespeichert, sondern durch den Betreiber in `.env`; die Einstellungen speichern nur die persoenliche Chat-ID. Browser-Push nutzt VAPID-Werte aus `.env` und speichert pro Benutzer nur Browser-/Geraete-Subscriptions. Die Browser-Berechtigung wird erst nach Klick auf "Push auf diesem Geraet aktivieren" angefragt. Produktiv braucht Browser-Push HTTPS. Auf iPhone und iPad funktioniert Web Push nicht im normalen Safari-Tab; die UI weist darauf hin, OpenHausakte zuerst ueber das Teilen-Menue zum Home-Bildschirm hinzuzufuegen und danach aus der installierten Web-App heraus zu aktivieren.

## Dashboard

Mobile Karten:

```text
[+ Mit Assistent erfassen]

[Objekte: 2] -> Objektliste
[Räume: 12] -> globale Raumübersicht
[Geräte: 48] -> globale Geräteübersicht
[Fällige Wartungen: 3] -> gefilterte Wartungsliste
[Demnächst fällig: 5] -> Wartungen der nächsten 30 Tage
[Dateien: 50 Dateien / 123 MB] -> Upload-Speicheruebersicht
[Statistik] -> Lebensdauer-, Garantie-, Wartungs- und Reparaturauswertung

[Zuletzt geändert]
- Klimaanlage Schlafzimmer
- Heizung Keller
- Router Büro
```

Die navigierbaren Kennzahlen sind klickbare Einstiegspunkte. Die Drilldown-Seiten nutzen die normale Hauptnavigation und zeigen nur aktive, für den angemeldeten Benutzer berechtigte Daten. Die Dateienkarte fuehrt zur Upload-Speicheruebersicht mit Anzahl, belegtem Speicher, freiem Storage-Volume-Speicher, Dateityp-Gruppierung und sicherer Dateiliste ohne interne Storage-Pfade. Beruecksichtigt werden Dokumente, Objekt-Thumbnails, Raumfotos und Geraetefotos. Die Statistikseite zeigt Tabellen und lokal ausgelieferte Chart.js-Diagramme fuer Laufzeit, Garantiegruppen, Wartungen, Defekt-/Reparaturereignisse, Austausch und Herstelleruebersicht.

## Statistik

Die Statistik ist eine geschuetzte Auswertungsseite unter `/statistics`. Sie speichert keine Daten und nutzt bestehende Objektberechtigungen.

Angezeigt werden:

- Top-Geraete nach Laufzeit, bevorzugt nach Installationsdatum, sonst Kaufdatum, sonst Anlagedatum als technische Naeherung
- Geraete mit bald ablaufender oder abgelaufener Garantie
- Geraete mit den meisten erledigten Wartungen
- Geraete mit den meisten Defekt-/Reparatur-/Austauschereignissen
- ersetzte oder ausgetauschte Geraete
- Markenuebersicht mit Geraeteanzahl, durchschnittlicher Laufzeit, Wartungs- und Reparaturanzahl
- Balken- und Doughnut-Diagramme als visuelle Hilfe; Tabellen bleiben ohne JavaScript lesbar

Ersatzteile werden in v1 nicht als eigene Entitaet ausgewertet. Hinweise dazu basieren auf gepflegten Reparatur- und Timeline-Ereignissen.

## Schnell erfassen

Der Dashboard-Einstieg `Mit Assistent erfassen` oeffnet `/capture`. Der Assistent speichert selbst keine Daten, sondern fragt nur den passenden Kontext ab und leitet danach in die bestehenden Formulare weiter.

### Assistent

1. Was erfassen: Objekt, Raum, Geraet oder Dokument/Beleg
2. Objekt: fuer Admins direkter Wechsel zu `Objekt anlegen`
3. Raum: Objekt mit Schreibrecht waehlen, dann Raumformular
4. Geraet: Objekt und Raum waehlen, dann Geraeteformular
5. Dokument/Beleg: Zielart Raum oder Geraet waehlen, danach Objekt/Raum/Geraet und bestehendes Dokumentformular

Dokumente werden in diesem Schritt nur vorhandenen Zielen `Raum` oder `Geraet` zugeordnet. Kaufbelege und Scans nutzen weiterhin die Dokumentseite mit normalem Upload und `Beleg als Scan erfassen`.

Zentraler Erfassungsworkflow fuer ein Geraet.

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
- Räume als sortierbare und einklappbare Karten mit Raumfoto oder Platzhalter, sichtbarer Geräteanzahl-Badge und Sortiernummer
- Button „Raum hinzufügen“
- Button „Geraeteliste“ fuer alle aktiven Geraete des Objekts ohne Umweg ueber einzelne Raeume
- Button „Zugriff verwalten“ fuer Admins und Objekt-Manager
- Button „Gerät suchen“
- Button „Export vorbereiten“ optional später

## Benutzer und Objektzugriff

Admins sehen die vollstaendige Benutzerverwaltung und koennen globale Rollen sowie Objektrollen fuer alle aktiven Objekte pflegen. Manager sehen den Navigationspunkt `Benutzer` als eingeschraenkte Teamverwaltung: sichtbar und bearbeitbar sind nur Editor- und Nur-Lesen-Benutzer, die mindestens einem eigenen Manager-Objekt zugeordnet sind. Zugriffe ausserhalb dieses Objektbereichs bleiben beim Speichern erhalten.

Auf der Objekt-Detailseite fuehrt `Zugriff verwalten` zu einer objektbezogenen Rechteansicht. Admins koennen dort `manager`, `editor`, `readonly` oder keine Zuordnung setzen. Objekt-Manager koennen fuer dieses Objekt nur `editor`, `readonly` oder keine Zuordnung setzen und koennen bestehende Editor-/Nur-Lesen-Benutzer per E-Mail zuweisen oder neu anlegen.

## Objektliste

Zeigt Objekte als ruhige Kartenliste mit Thumbnail, Name, Adresse und Raumanzahl. Die Liste kann nach Aktualitaet, Name oder Raumanzahl sortiert werden. Kartenaktionen wie Details, Bearbeiten und Archivieren sind pro Objekt eingeklappt und werden erst beim Oeffnen der Karte sichtbar.

## Raum-Detailseite

Zeigt:

- verlinkten Kontextpfad zu Objekt, Raumuebersicht und aktuellem Raum
- Raumname
- Raumfoto
- QR-Code
- Geräte als einklappbare Karten mit kleinem Hauptfoto-Thumbnail oder Platzhalter, Status, Wartungs-Badge, relativer Wartungsdistanz und einfacher Datenvollstaendigkeit in Prozent
- Dokumente zum Raum
- Button „Gerät hinzufügen“
- Button „Dokument hochladen“

Gerätekarte:

```text
[Foto]
Gerätename
Hersteller / Modell
Status
Wartungs-Badge, z. B. "Wartung geplant" oder "Keine Wartung"
Datenvollstaendigkeit, z. B. "Daten 70%"
```

In der Standardansicht bleiben Geräteaktionen eingeklappt. Nach dem Öffnen einer Gerätekarte erscheinen Detail-, Bearbeiten- und Archivieren-Aktionen entsprechend der Berechtigung.
Wartungstermine zeigen das absolute Datum und eine relative Einordnung wie `in 12 Tagen`, `heute faellig` oder `seit 3 Tagen ueberfaellig`. Kartenansichten laden fuer Raum-, Objekt- und Geraetefotos kleine geschuetzte Thumbnail-Varianten, damit mobile Browser die Uebersichten stabil und speicherschonend anzeigen.

## Geräte-Detailseite

Wichtigste Seite.

Abschnitte:

1. Kopfbereich
   - verlinkter Kontextpfad zu Objekt, Raumuebersicht und Geraeteliste des Raums
   - Name
   - Status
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
- später geplante aktive Wartungen in der Ansicht „Alle“
- Filter „Alle“, „Fällig“ und „Nächste 30 Tage“ für Dashboard-Drilldowns
- Filter „Ohne Wartung“ fuer aktive Geraete ohne aktive Wartungsregel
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
- Favicon und kleine Browser-Icons fuer Tabs/Bookmarks
- dediziertes Apple-Touch-Icon fuer iOS-Homescreen
- maskierbares App-Icon und monochromes Push-Badge fuer Android
- Service Worker fuer App-Shell und Offline-Hinweisseite
- Login-Installbutton nur bei Browsern mit nativem `beforeinstallprompt`-Support

Offline-Erfassung ist nicht MVP. Die App darf offline starten und einen Hinweis zeigen; Datenerfassung, Uploads und Synchronisierung bleiben onlinepflichtig.
Die Offline-Seite folgt dem Systemtheme. Auf Android/Chromium-Browsern kann die Login-Seite bei verfuegbarem Browser-Prompt einen dezenten Button `App installieren` anzeigen. In installierter PWA-Ansicht sowie in Browsern ohne programmatischen Install-Prompt bleibt der Button ausgeblendet; iOS/iPadOS nutzt weiterhin den manuellen Weg ueber das Teilen-Menue und "Zum Home-Bildschirm".
