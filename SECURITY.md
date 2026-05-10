# SECURITY.md – Sicherheitsanforderungen OpenHausakte

## Grundannahme

OpenHausakte speichert sensible Daten:

- Kaufbelege
- Rechnungen
- Seriennummern
- Fotos privater Räume
- technische Installationen
- Adressen
- Wartungshistorien
- ggf. Versicherungsinformationen

Daher darf Security nicht nachträglich behandelt werden.

## Authentifizierung

MVP-Anforderungen:

- Login mit E-Mail und Passwort
- Passwortspeicherung nur mit `password_hash()`
- Passwortprüfung mit `password_verify()`
- Session nach Login erneuern
- Logout zerstört Session
- geschützte Seiten prüfen eingeloggten Benutzer
- Standardadmin nur über `.env` oder Setup anlegen
- deaktivierte Benutzer duerfen sich nicht anmelden
- Admin-gesetzte Passwoerter koennen eine Passwortaenderung beim naechsten Login erzwingen

## Session-Sicherheit

- `session.cookie_httponly = 1`
- `session.cookie_samesite = Lax`
- bei HTTPS später `session.cookie_secure = 1`
- Session-ID nach Login regenerieren
- optional Inaktivitäts-Timeout

## CSRF

Alle schreibenden Formulare brauchen CSRF-Schutz:

- POST
- PUT/PATCH-ähnliche Aktionen
- DELETE
- Uploads

CSRF-Token muss serverseitig validiert werden.

## SQL-Sicherheit

- ausschließlich Prepared Statements
- keine String-Konkatenation mit Benutzereingaben in SQL
- Suchparameter binden
- Sortierparameter whitelisten

## Upload-Sicherheit

Uploadregeln:

- Uploads nicht direkt in `/public/uploads` ausführbar ablegen
- Dateinamen serverseitig neu generieren
- Originalname nur als Metadatum speichern
- erlaubte MIME-Typen prüfen
- Dateiendung prüfen
- Dateigröße begrenzen
- keine PHP/HTML/JS-Dateien erlauben
- Download nur über geschützte Route
- Verzeichnislisting verhindern
- Prüfsumme speichern

Erlaubte Dateitypen MVP:

- PDF
- JPG/JPEG
- PNG
- WEBP

Optional TXT nur, wenn sauber behandelt.

## Zugriffsschutz

Produktreife-MVP:

- Admin sieht und verwaltet alle aktiven Objekte
- Nicht-Admins sehen nur aktive Objekte, die ihnen in `user_object_permissions` zugewiesen sind
- globale Rolle ist die Obergrenze, Objektrolle kann nur einschraenken
- `readonly` darf lesen, suchen, herunterladen, drucken und exportieren
- `manager` und `editor` duerfen Fachdaten in zugewiesenen Objekten pflegen
- der letzte aktive Admin wird auch bei parallelen Aenderungen transaktional vor Deaktivierung oder Herabstufung geschuetzt
- archivierte Objekte, Raeume, Geraete, Dokumente und Wartungen werden nicht normal ausgeliefert
- Dokumentdownload, Druckakten, QR-Ziele, Suche und ZIP-Export pruefen ebenfalls die Objektberechtigung

Später:

- feinere Rechteabstufungen
- oeffentliche Freigaben nur, wenn explizit sicher konzipiert

## QR-Codes

QR-Codes dürfen keine sensiblen Daten enthalten.

Erlaubt:

- zufälliger Token
- interne URL

Nicht erlaubt:

- Seriennummer direkt im QR-Code
- Dateipfade
- private Daten

QR-Detailseiten müssen Login verlangen.

## Fehlerbehandlung

- keine Stacktraces im Produktivmodus anzeigen
- Fehler in Logdatei schreiben
- Benutzerfreundliche Fehlerseiten
- `.env` steuert `APP_ENV=dev|prod`

## Konfiguration

Secrets nur in `.env`:

- DB-Passwort
- App-Key
- Admin-Initialpasswort
- Maildaten später

`.env` darf nicht ins Git.

## Docker

- Datenbank nicht öffentlich nach außen freigeben
- nur Webserver-Port veröffentlichen
- Upload- und DB-Daten in Volumes
- Container mit möglichst sinnvollen Rechten betreiben
- keine unnötigen Pakete im Container

## Datenschutz

MVP sollte in README deutlich erklären:

- Daten liegen lokal
- Backups liegen in Verantwortung des Betreibers
- Uploads können sensible Daten enthalten
- System sollte nur über HTTPS öffentlich erreichbar sein

## Sicherheits-Checkliste vor „fertig“

- [ ] Login funktioniert
- [ ] Passwort wird gehasht gespeichert
- [ ] Logout funktioniert
- [ ] geschützte Seiten sind ohne Login nicht erreichbar
- [ ] CSRF bei Formularen aktiv
- [ ] Uploads können kein PHP ausführen
- [ ] Dokumentdownload prüft Login
- [ ] Dokumentdownload, Druckakten, Suche und Export pruefen Objektberechtigungen
- [ ] letzter aktiver Admin kann nicht deaktiviert oder herabgestuft werden
- [ ] SQL nutzt Prepared Statements
- [ ] `.env` nicht im Repo
- [ ] Produktivmodus zeigt keine Debugdaten
