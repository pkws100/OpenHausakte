# ACCEPTANCE_CRITERIA.md – Abnahmekriterien OpenHausakte MVP 0.1

Codex darf das MVP nur als fertig bezeichnen, wenn diese Kriterien erfüllt und geprüft sind.

## Installation

- [x] Repository enthält `docker-compose.yml`
- [x] Repository enthält `.env.example`
- [x] `docker compose up -d --build` startet alle Container
- [x] Weboberfläche ist über konfigurierten Port erreichbar
- [x] MariaDB-Daten bleiben nach Container-Neustart erhalten
- [x] Uploads bleiben nach Container-Neustart erhalten
- [x] README enthält klare Installationsanleitung

## Migrationen

- [x] Migrationen laufen auf leerer Datenbank
- [x] Migrationen legen alle MVP-Tabellen an
- [x] Migrationen können nicht versehentlich Daten löschen
- [x] ausgeführte Migrationen werden dokumentiert
- [x] Seed/Admin-Anlage funktioniert

## Login und Sicherheit

- [x] Admin kann sich einloggen
- [x] Logout funktioniert
- [x] geschützte Seiten sind ohne Login nicht erreichbar
- [x] Passwörter werden gehasht gespeichert
- [x] Formulare nutzen CSRF-Schutz
- [x] Datenbankzugriffe nutzen Prepared Statements
- [x] Uploads erlauben keine ausführbaren Dateien
- [x] Dokumente sind nicht öffentlich ohne Login abrufbar
- [x] `.env` ist nicht versioniert

## Objekte

- [x] Objekt kann angelegt werden
- [x] Objekt kann bearbeitet werden
- [x] Objekt kann angezeigt werden
- [x] Objekt kann archiviert/deaktiviert werden
- [x] Objekt zeigt zugehörige Räume

## Räume

- [x] Raum kann in Objekt angelegt werden
- [x] Raum kann bearbeitet werden
- [x] Raumfoto kann hochgeladen werden
- [x] Raumdetailseite zeigt Geräte
- [x] Raumdetailseite bietet „Gerät hinzufügen“
- [x] Raum hat QR-Code oder QR-Link

## Geräte

- [x] Gerät kann in Raum angelegt werden
- [x] nur Name und Raum sind Pflicht
- [x] Gerät kann bearbeitet werden
- [x] Gerät kann Status wechseln
- [x] Gerät kann Hersteller/Modell/Seriennummer speichern
- [x] Gerät kann Kaufdatum/Installationsdatum/Garantie speichern
- [x] Hauptfoto kann hochgeladen werden
- [x] Typenschildfoto kann hochgeladen werden
- [x] Gerätedetailseite zeigt alle relevanten Daten
- [x] Gerät hat QR-Code oder QR-Link

## Dokumente

- [x] Dokument kann zu Gerät hochgeladen werden
- [x] Dokument kann zu Raum hochgeladen werden
- [x] Dokumenttyp kann gewählt werden
- [x] Dokumentliste wird angezeigt
- [x] Dokument kann heruntergeladen/geöffnet werden
- [x] Dokument kann gelöscht werden
- [x] Uploadgrößenlimit funktioniert
- [x] falsche Dateitypen werden abgelehnt

## Wartungen

- [x] Wartungsregel kann zu Gerät angelegt werden
- [x] Intervall kann gespeichert werden
- [x] nächste Fälligkeit wird berechnet
- [x] Wartung kann als erledigt markiert werden
- [x] erledigte Wartung erscheint in Historie
- [x] Wartungsuebersicht ist ueber Hauptnavigation erreichbar
- [x] Dashboard zeigt fällige Wartungen
- [x] Dashboard zeigt demnächst fällige Wartungen
- [x] SMTP-Test-E-Mail ist fuer Wartungserinnerungen pruefbar, ohne Reminder-Logs zu schreiben

## Timeline

- [x] Gerätedetailseite zeigt Timeline
- [x] Geräteanlage erzeugt Timeline-Ereignis
- [x] Dokumentupload erzeugt Timeline-Ereignis
- [x] Wartung erzeugt Timeline-Ereignis
- [x] Defekt/Reparatur kann manuell als Ereignis erfasst werden

## Suche

- [x] Suche findet Gerätenamen
- [x] Suche findet Hersteller
- [x] Suche findet Modell
- [x] Suche findet Seriennummer
- [x] Suchergebnisse sind mobil lesbar

## Export

- [x] Gerät hat eine geschützte HTML-Druckakte
- [x] Raum hat eine geschützte HTML-Druckakte
- [x] Objekt hat eine geschützte HTML-Druckakte
- [x] Druckakten können über den Browser als PDF gespeichert werden
- [x] Geräteakte enthält Stammdaten, Dokumentliste, Wartungen und Timeline
- [x] Objektakte kann als ZIP inklusive Dokumenten exportiert werden
- [x] Exportbutton ist nicht sichtbar, wenn Export nicht funktioniert

## Mobile First

- [x] Dashboard ist auf Smartphone bedienbar
- [x] Raumansicht ist auf Smartphone bedienbar
- [x] Gerätedetailseite ist auf Smartphone bedienbar
- [x] Gerät anlegen ist auf Smartphone bedienbar
- [ ] Upload ist auf Smartphone bedienbar
- [x] Wartung erledigen ist auf Smartphone bedienbar
- [x] keine zentrale Funktion hängt an breiten Tabellen

## Darstellung

- [x] Benutzer kann Light/Dark-Theme unter Einstellungen speichern
- [x] gespeichertes Theme bleibt nach Logout/Login erhalten
- [x] Login-Seite folgt vor Anmeldung dem Systemtheme
- [x] zentrale Seiten sind in Light und Dark kontrastreich lesbar
- [x] QR- und Druckansichten bleiben hell und scanbar

## Tests / Prüfungen

- [x] `php -l` wurde über PHP-Dateien ausgeführt
- [x] Docker-Neustart wurde getestet
- [x] Login/Logout manuell getestet
- [x] CRUD Objekt/Raum/Gerät manuell getestet
- [x] Upload manuell getestet
- [x] Wartung manuell getestet
- [x] Druckakten und ZIP-Export manuell getestet
- [x] Theme-Umschaltung und Kontrast-Smoke getestet
- [x] bekannte Fehler in `PROJECT_STATUS.md` dokumentiert

## Abschlussregel

Wenn ein Punkt offen ist, darf Codex das MVP nicht als fertig melden. Offene Punkte müssen klar in `PROJECT_STATUS.md` stehen.

Hinweis: Ein echter serverseitiger PDF-Export ist kein Pflichtpunkt fuer `v0.1.0-mvp`. Die MVP-Abnahme fuer Export erfolgt ueber HTML-Druckakten, Browserfunktion "Als PDF speichern" und Objekt-ZIP-Export. Serverseitiger PDF-Export bleibt ein optionaler spaeterer Ausbaupunkt.
