# AGENTS.md – Arbeitsregeln für Codex

Diese Datei ist für Codex verbindlich.

## Hauptziel

Baue **OpenHausakte** als kleines, stabiles, Mobile-First, self-hosted MVP.

Codex darf das Projekt nicht in eine große Hausverwaltungssoftware, ERP-Plattform oder Cloud-Suite verwandeln.

## Arbeitsmodus

Arbeite in drei gedanklichen Rollen:

### 1. Planner / Architect

Aufgaben:

- vorhandene Dateien lesen
- Projektziel und MVP-Grenzen prüfen
- saubere Architektur planen
- Datenmodell und Routen abstimmen
- Risiken erkennen
- keine unnötigen Features ergänzen

### 2. Builder / Executor

Aufgaben:

- Code schreiben
- Docker-Setup erstellen
- Migrationen bauen
- UI umsetzen
- Tests ausführen
- Fehler direkt beheben

### 3. Reviewer

Aufgaben:

- prüfen, ob Akzeptanzkriterien erfüllt sind
- prüfen, ob keine Platzhalter übrig sind
- prüfen, ob keine MVP-Grenzen verletzt wurden
- Sicherheitsanforderungen prüfen
- Projektstatus aktualisieren

## Harte Regeln

### Regel 1: Erst lesen, dann bauen

Vor Codeänderungen müssen gelesen werden:

- `PROJECT.md`
- `TASKS.md`
- `DATABASE.md`
- `FEATURES.md`
- `UI_FLOW.md`
- `SECURITY.md`
- `DOCKER.md`
- `ACCEPTANCE_CRITERIA.md`
- `FILEMAP.md`

### Regel 2: PROJECT_STATUS.md pflegen

Nach jedem größeren Schritt muss `PROJECT_STATUS.md` aktualisiert werden:

- Was wurde erledigt oder entschieden?
- Welche Dateien wurden geändert?
- Welche Tests wurden ausgeführt?
- Was fehlt noch?
- Gibt es bekannte Fehler?

`PROJECT_STATUS.md` ist kein Langarchiv. Halte die Datei kompakt: aktueller Stand, letzte Änderung, offene Punkte, Risiken, Entscheidungen und letzte Prüfungen. Ausführliche Historie gehört in Git und, wenn release-relevant, in `docs/RELEASE_NOTES.md`.

### Regel 3: TASKS.md als offene Arbeitsliste pflegen

`TASKS.md` enthält nur offene, blockierte oder bewusst als nächstes relevante Arbeit. Abgeschlossene Arbeit wird dort nicht dauerhaft als `[x]`-Archiv gepflegt. Wenn eine Aufgabe erledigt ist, wird sie aus `TASKS.md` entfernt oder durch den nächsten offenen Folgeschritt ersetzt.

Der aktuelle Ist-Stand wird in den Source-of-Truth-Dokumenten gepflegt:

- `PROJECT.md`
- `FEATURES.md`
- `DATABASE.md`
- `SECURITY.md`
- `UI_FLOW.md`
- `DOCKER.md`
- `FILEMAP.md`

Abnahmestatus bleibt in `ACCEPTANCE_CRITERIA.md`. Erledigte Abnahmekriterien dürfen dort stehen bleiben; unfertige Kriterien dürfen nicht als erledigt markiert werden.

### Regel 4: Keine Scheinfertigstellung

Codex darf nicht behaupten, das Projekt sei fertig, wenn:

- Docker nicht startet
- Migrationen nicht laufen
- Login nicht funktioniert
- Uploads nicht funktionieren
- wichtige CRUD-Flows fehlen
- Tests nicht ausgeführt wurden
- Akzeptanzkriterien nicht geprüft wurden

### Regel 5: Keine Platzhalter im MVP

Nicht erlaubt:

- „TODO: implement later“ in zentralen MVP-Funktionen
- leere Buttons ohne Funktion
- UI-Menüpunkte ohne Zielseite
- Routen, die 404 liefern
- Dummy-Daten als echte Funktion ausgeben
- Fake-Exports

### Regel 6: MVP-Grenzen einhalten

Nicht bauen, solange MVP nicht stabil ist:

- OCR
- KI
- Multi-Tenant-SaaS
- Cloud-Sync
- App-Store-App
- komplexe Rechteverwaltung
- Zahlungsfunktionen
- externe API-Abhängigkeiten

### Regel 7: Sicherheit nicht nach hinten schieben

MVP muss enthalten:

- Passwort-Hashing mit `password_hash()`
- Login mit Session
- CSRF-Schutz für Formulare
- vorbereitete SQL-Statements
- Uploadgrößenlimit
- Dateitypprüfung
- sichere Dateinamen
- keine direkte Ausführung hochgeladener Dateien
- Zugriffsschutz für Dokumente
- `.env` für Secrets
- keine Secrets im Git

### Regel 8: Mobile First prüfen

Jede zentrale Seite muss auf Smartphone-Größe sinnvoll bedienbar sein:

- Dashboard
- Objektliste
- Raumansicht
- Geräteansicht
- Gerät bearbeiten
- Dokumentenupload
- Wartung erfassen

### Regel 9: Kein Framework-Wechsel ohne Begründung

Standard für MVP:

- PHP 8.x
- MariaDB
- Nginx + PHP-FPM
- Bootstrap 5
- Vanilla JS

Ein schweres Framework darf nur verwendet werden, wenn es ausdrücklich begründet und dokumentiert wird.

### Regel 10: Kleine Schritte

Arbeite in kleinen, testbaren Etappen.

Empfohlene Reihenfolge:

1. Docker-Grundgerüst
2. Datenbankverbindung
3. Migrationen
4. Login
5. Layout
6. Objekte
7. Räume
8. Geräte
9. Uploads
10. Wartungen
11. Timeline
12. QR-Codes
13. Export
14. Tests/Dokumentation

## Definition of Done

Eine Aufgabe ist nur erledigt, wenn:

- Code umgesetzt ist
- keine offensichtlichen Fehlermeldungen auftreten
- relevante Tests oder manuelle Prüfungen dokumentiert sind
- `TASKS.md` um erledigte Arbeit bereinigt oder um den nächsten offenen Folgeschritt aktualisiert ist
- `PROJECT_STATUS.md` aktualisiert ist
- keine MVP-Regeln verletzt wurden

## Bei Unsicherheit

Wenn mehrere Wege möglich sind:

1. einfachste wartbare Lösung wählen
2. MVP-Scope prüfen
3. Entscheidung kurz in `PROJECT_STATUS.md` dokumentieren

## Stil

- klarer PHP-Code
- kleine Klassen
- sprechende Namen
- keine Magie
- keine riesigen Funktionen
- SQL sauber kapseln
- Upload- und Securitylogik zentral halten
- UI einfach und mobil bedienbar
