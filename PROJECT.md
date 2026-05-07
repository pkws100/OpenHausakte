# PROJECT.md – OpenHausakte

## Projektname

**OpenHausakte**

Alternative Namen:
- HouseBook
- OpenHausbuch
- HausServiceBook
- Digitales Hausbuch

Arbeitstitel bleibt zunächst: **OpenHausakte**.

## Kurzbeschreibung

OpenHausakte ist eine Mobile-First-Webanwendung zur Dokumentation von Gebäuden, Räumen, Geräten, Anlagen, Dokumenten, Wartungen und Defekten.

Das System soll self-hosted per Docker laufen und insbesondere für Eigenheime, Wohnungen, Vermieter, kleine Hausverwaltungen, Werkstätten, Büros, Ladengeschäfte und technische Installationen nutzbar sein.

## Problem

In Häusern und Betrieben gibt es viele technische Geräte und Anlagen:

- Heizungen
- Klimaanlagen
- PV-Wechselrichter
- Speicher
- Wallboxen
- Router
- Switches
- Kameras
- Waschmaschinen
- Pumpen
- Rauchmelder
- Kassenhardware
- Drucker
- EC-Terminals
- Server/USV
- Wasserfilter
- Werkstattgeräte

Nach einigen Jahren ist oft unklar:

- wann ein Gerät gekauft wurde
- wann es installiert wurde
- wo der Kaufbeleg liegt
- ob noch Garantie besteht
- welches Modell verbaut ist
- welche Seriennummer es hat
- wann es zuletzt gewartet wurde
- welche Defekte bereits aufgetreten sind
- welcher Handwerker oder Techniker beteiligt war
- welche Reparaturkosten entstanden sind

## Ziel

OpenHausakte soll eine nachvollziehbare technische Lebensakte für Gebäude und Geräte schaffen.

Der wichtigste Workflow:

> Smartphone öffnen → Raum wählen → Gerät fotografieren → Typenschild fotografieren → Gerät speichern → Beleg hochladen → Wartung setzen → fertig.

## Zielgruppen

### Primär

- Hausbesitzer
- Eigentümer von Wohnungen
- Vermieter
- kleine Hausverwaltungen
- Selbstständige mit Büro/Werkstatt/Laden
- technisch interessierte Privatanwender

### Sekundär

- Hausmeisterservices
- Handwerksbetriebe
- Ferienwohnungsbetreiber
- kleine Hotels/Pensionen
- Ladenbetreiber
- Gastronomie
- Friseure/Kosmetikstudios mit Geräten
- PK-WS-Kunden mit Kassenhardware und Peripherie

## Kernnutzen

- Ordnung über Geräte, Belege und Wartungen
- Garantie- und Nachweisfähigkeit
- Erinnerungen an wiederkehrende Wartungen
- Historie bei Defekten und Reparaturen
- bessere Übergabe an Handwerker, Käufer, Mieter oder Versicherung
- lokale Datenhaltung ohne externe Cloud

## MVP-Scope Version 0.1

Die Version 0.1 muss diese Funktionen enthalten:

1. Docker-Compose-Setup
2. Installation über `.env`
3. Login-System
4. Admin-Benutzer
5. Objektverwaltung
6. Raumverwaltung
7. Geräteverwaltung
8. Foto- und Dokumentenupload
9. Wartungsregeln
10. Wartungsereignisse
11. Geräte-Timeline
12. QR-Code für Raum/Gerät
13. einfache Suche
14. responsive Mobile-First-Oberfläche
15. PDF-Export für einzelnes Gerät
16. einfache Datensicherung durch Docker-Volumes

## Nicht-Ziele für Version 0.1

Diese Punkte sind ausdrücklich nicht Teil des MVP:

- keine KI-Erkennung
- keine OCR-Auswertung
- keine automatische Rechnungsauswertung
- keine App-Store-App
- keine Cloud-Synchronisierung
- keine komplexe Mandantenverwaltung
- keine Handwerker-Plattform
- keine Zahlungsabwicklung
- keine DATEV-Anbindung
- keine perfekte Grundrissdarstellung
- kein überdimensioniertes Rechte-/Rollensystem
- keine Abhängigkeit von externen SaaS-Diensten

## Produktprinzipien

### 1. Mobile First

Das System muss auf einem Smartphone nutzbar sein, weil die Erfassung direkt am Gerät bzw. im Raum erfolgt.

### 2. Schnellerfassung vor Vollständigkeit

Ein Gerät darf auch mit wenigen Daten angelegt werden. Fehlende Daten können später ergänzt werden.

Pflichtfelder für Gerät im MVP:

- Name
- Raum

Alles andere ist optional.

### 3. Dokumentation statt Bürokratie

Die Anwendung darf sich nicht wie Buchhaltung anfühlen. Fotos und kurze Notizen sind wichtiger als perfekte Formulare.

### 4. Self-hosted und Datenschutz

Alle Daten bleiben lokal auf dem eigenen Server oder VPS. Externe Dienste dürfen im MVP nicht erforderlich sein.

### 5. Exportierbarkeit

Die Daten müssen später für Versicherungsfälle, Hausverkauf, Vermietung oder Wartungsnachweise exportierbar sein.

## Qualitätsziel

Das Projekt darf nicht nur „funktionieren“, sondern muss nach der ersten Version sauber weiterentwickelbar sein:

- klare Ordnerstruktur
- verständliche Klassen
- einfache Datenbankmigrationen
- saubere Uploadverwaltung
- CSRF-Schutz
- Passwort-Hashing
- SQL-Injection-Schutz
- dokumentierte Docker-Installation
- reproduzierbare lokale Entwicklung
