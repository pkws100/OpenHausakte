# CODEX_STARTPROMPT.md – Startprompt für Codex in VS Code

Kopiere den folgenden Prompt in Codex, nachdem du ein neues leeres Repository oder einen Projektordner geöffnet hast.

---

Du arbeitest am Projekt **OpenHausakte**.

Ziel ist ein Mobile-First, self-hosted Wartungs- und Inventarsystem für Gebäude, Räume, Geräte, Dokumente und Wartungshistorien.

Wichtig: Baue kein großes ERP, keine Cloud-SaaS-Plattform und keine allgemeine Hausverwaltungssoftware. Baue zuerst ein kleines, stabiles MVP.

## Zuerst lesen

Lies zuerst vollständig:

- `README.md`
- `PROJECT.md`
- `AGENTS.md`
- `TASKS.md`
- `DATABASE.md`
- `FEATURES.md`
- `UI_FLOW.md`
- `SECURITY.md`
- `DOCKER.md`
- `ACCEPTANCE_CRITERIA.md`
- `FILEMAP.md`
- `PROJECT_STATUS.md`

Fasse danach kurz in `PROJECT_STATUS.md` zusammen, was du als Ziel verstanden hast.

## Stack

Verwende:

- PHP 8.x
- MariaDB
- Docker Compose
- bevorzugt Nginx + PHP-FPM
- Composer
- Bootstrap 5 oder eigenes Mobile-First CSS
- Vanilla JavaScript

Keine externe Cloud-Abhängigkeit im MVP.

## MVP-Funktionen

Implementiere in sinnvoll kleinen Schritten:

1. Docker-Grundgerüst
2. `.env.example`
3. Datenbankverbindung
4. Migrationen
5. Admin-Seed
6. Login/Logout
7. CSRF-Schutz
8. Mobile-First-Layout
9. Dashboard
10. Objekte
11. Räume
12. Geräte
13. Uploads für Fotos/Dokumente
14. Wartungsregeln
15. Wartungsereignisse
16. Geräte-Timeline
17. QR-Code-Links
18. Suche
19. PDF-Export für einzelnes Gerät
20. README und Tests

## Harte Regeln

- Keine nicht funktionierenden Buttons.
- Keine zentralen MVP-Funktionen als TODO stehen lassen.
- Keine Fake-Exports.
- Keine sensiblen Uploads öffentlich ohne Login ausliefern.
- Keine Passwörter im Klartext.
- Keine SQL-Queries mit ungebundenen Benutzereingaben.
- Keine externe SaaS-Abhängigkeit.
- Kein Feature-Scope außerhalb MVP, bevor MVP stabil ist.

## Arbeitsweise

Arbeite nach `TASKS.md`, aber behandle diese Datei als offene Arbeitsliste, nicht als erledigte Historie.

Nach jedem größeren Schritt:

1. relevante Tests/Prüfungen ausführen
2. erledigte Arbeit aus `TASKS.md` entfernen oder durch den nächsten offenen Folgeschritt ersetzen
3. aktuelle Source-of-Truth-Doku aktualisieren, wenn sich der Ist-Stand geändert hat
4. `PROJECT_STATUS.md` kurz aktualisieren
5. bekannte Probleme dokumentieren

Abgeschlossene Arbeit wird nicht dauerhaft als `[x]`-Archiv in `TASKS.md` gepflegt. Release-relevante Historie gehoert in `docs/RELEASE_NOTES.md`; Abnahmestatus gehoert in `ACCEPTANCE_CRITERIA.md`.

## Abnahmeregel

Bezeichne das Projekt nur als „fertig“, wenn alle relevanten Punkte in `ACCEPTANCE_CRITERIA.md` erfüllt oder sauber als offen dokumentiert sind.

## Erster konkreter Schritt

Lege jetzt die Projektstruktur gemäß `FILEMAP.md` an und erstelle das Docker-Grundgerüst mit:

- `docker-compose.yml`
- `.env.example`
- PHP-FPM Dockerfile
- Nginx-Konfiguration
- minimaler `app/public/index.php`
- Composer-Konfiguration
- initialer README-Installationsanleitung

Starte danach die Container testweise, dokumentiere das Ergebnis in `PROJECT_STATUS.md` und fahre erst danach mit Migrationen und Login fort.
