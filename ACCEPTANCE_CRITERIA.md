# ACCEPTANCE_CRITERIA.md – Abnahmekriterien OpenHausakte MVP 0.1

Codex darf das MVP nur als fertig bezeichnen, wenn diese Kriterien erfüllt und geprüft sind.

## Installation

- [ ] Repository enthält `docker-compose.yml`
- [ ] Repository enthält `.env.example`
- [ ] `docker compose up -d --build` startet alle Container
- [ ] Weboberfläche ist über konfigurierten Port erreichbar
- [ ] MariaDB-Daten bleiben nach Container-Neustart erhalten
- [ ] Uploads bleiben nach Container-Neustart erhalten
- [ ] README enthält klare Installationsanleitung

## Migrationen

- [ ] Migrationen laufen auf leerer Datenbank
- [ ] Migrationen legen alle MVP-Tabellen an
- [ ] Migrationen können nicht versehentlich Daten löschen
- [ ] ausgeführte Migrationen werden dokumentiert
- [ ] Seed/Admin-Anlage funktioniert

## Login und Sicherheit

- [ ] Admin kann sich einloggen
- [ ] Logout funktioniert
- [ ] geschützte Seiten sind ohne Login nicht erreichbar
- [ ] Passwörter werden gehasht gespeichert
- [ ] Formulare nutzen CSRF-Schutz
- [ ] Datenbankzugriffe nutzen Prepared Statements
- [ ] Uploads erlauben keine ausführbaren Dateien
- [ ] Dokumente sind nicht öffentlich ohne Login abrufbar
- [ ] `.env` ist nicht versioniert

## Objekte

- [ ] Objekt kann angelegt werden
- [ ] Objekt kann bearbeitet werden
- [ ] Objekt kann angezeigt werden
- [ ] Objekt kann archiviert/deaktiviert werden
- [ ] Objekt zeigt zugehörige Räume

## Räume

- [ ] Raum kann in Objekt angelegt werden
- [ ] Raum kann bearbeitet werden
- [ ] Raumfoto kann hochgeladen werden
- [ ] Raumdetailseite zeigt Geräte
- [ ] Raumdetailseite bietet „Gerät hinzufügen“
- [ ] Raum hat QR-Code oder QR-Link

## Geräte

- [ ] Gerät kann in Raum angelegt werden
- [ ] nur Name und Raum sind Pflicht
- [ ] Gerät kann bearbeitet werden
- [ ] Gerät kann Status wechseln
- [ ] Gerät kann Hersteller/Modell/Seriennummer speichern
- [ ] Gerät kann Kaufdatum/Installationsdatum/Garantie speichern
- [ ] Hauptfoto kann hochgeladen werden
- [ ] Typenschildfoto kann hochgeladen werden
- [ ] Gerätedetailseite zeigt alle relevanten Daten
- [ ] Gerät hat QR-Code oder QR-Link

## Dokumente

- [ ] Dokument kann zu Gerät hochgeladen werden
- [ ] Dokument kann zu Raum hochgeladen werden
- [ ] Dokumenttyp kann gewählt werden
- [ ] Dokumentliste wird angezeigt
- [ ] Dokument kann heruntergeladen/geöffnet werden
- [ ] Dokument kann gelöscht werden
- [ ] Uploadgrößenlimit funktioniert
- [ ] falsche Dateitypen werden abgelehnt

## Wartungen

- [ ] Wartungsregel kann zu Gerät angelegt werden
- [ ] Intervall kann gespeichert werden
- [ ] nächste Fälligkeit wird berechnet
- [ ] Wartung kann als erledigt markiert werden
- [ ] erledigte Wartung erscheint in Historie
- [ ] Dashboard zeigt fällige Wartungen
- [ ] Dashboard zeigt demnächst fällige Wartungen

## Timeline

- [ ] Gerätedetailseite zeigt Timeline
- [ ] Geräteanlage erzeugt Timeline-Ereignis
- [ ] Dokumentupload erzeugt Timeline-Ereignis
- [ ] Wartung erzeugt Timeline-Ereignis
- [ ] Defekt/Reparatur kann manuell als Ereignis erfasst werden

## Suche

- [ ] Suche findet Gerätenamen
- [ ] Suche findet Hersteller
- [ ] Suche findet Modell
- [ ] Suche findet Seriennummer
- [ ] Suchergebnisse sind mobil lesbar

## Export

- [ ] Gerät hat eine geschützte HTML-Druckakte
- [ ] Raum hat eine geschützte HTML-Druckakte
- [ ] Objekt hat eine geschützte HTML-Druckakte
- [ ] Druckakten können über den Browser als PDF gespeichert werden
- [ ] Geräteakte enthält Stammdaten, Dokumentliste, Wartungen und Timeline
- [ ] Objektakte kann als ZIP inklusive Dokumenten exportiert werden
- [ ] Exportbutton ist nicht sichtbar, wenn Export nicht funktioniert

## Mobile First

- [ ] Dashboard ist auf Smartphone bedienbar
- [ ] Raumansicht ist auf Smartphone bedienbar
- [ ] Gerätedetailseite ist auf Smartphone bedienbar
- [ ] Gerät anlegen ist auf Smartphone bedienbar
- [ ] Upload ist auf Smartphone bedienbar
- [ ] Wartung erledigen ist auf Smartphone bedienbar
- [ ] keine zentrale Funktion hängt an breiten Tabellen

## Tests / Prüfungen

- [ ] `php -l` wurde über PHP-Dateien ausgeführt
- [ ] Docker-Neustart wurde getestet
- [ ] Login/Logout manuell getestet
- [ ] CRUD Objekt/Raum/Gerät manuell getestet
- [ ] Upload manuell getestet
- [ ] Wartung manuell getestet
- [ ] Druckakten und ZIP-Export manuell getestet
- [ ] bekannte Fehler in `PROJECT_STATUS.md` dokumentiert

## Abschlussregel

Wenn ein Punkt offen ist, darf Codex das MVP nicht als fertig melden. Offene Punkte müssen klar in `PROJECT_STATUS.md` stehen.

Hinweis: Ein echter serverseitiger PDF-Export ist kein Pflichtpunkt fuer `v0.1.0-mvp`. Die MVP-Abnahme fuer Export erfolgt ueber HTML-Druckakten, Browserfunktion "Als PDF speichern" und Objekt-ZIP-Export. Serverseitiger PDF-Export bleibt ein optionaler spaeterer Ausbaupunkt.
