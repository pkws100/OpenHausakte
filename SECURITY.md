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
- Benutzer koennen ihre Theme-Praeferenz nur fuer das eigene Konto speichern
- Benutzer koennen E-Mail-, Telegram- und Browser-Push-Erinnerungen fuer Wartungen nur fuer das eigene Konto aktivieren
- Admins koennen eine SMTP-Test-E-Mail nur an die eigene hinterlegte E-Mail-Adresse senden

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
- Einstellungen wie Theme-Praeferenz
- Einstellungen wie Wartungs-E-Mail-/Telegram-/Push-Erinnerungen
- SMTP-Test-E-Mail aus den Einstellungen
- Browser-Push-Subscribe/Unsubscribe-JSON-Endpunkte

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
- Reverse Proxy und PHP erlauben groessere Gesamtrequests als die einzelne Dateigrenze, damit mehrere erlaubte Uploadfelder nicht vor der App mit 413 abbrechen

Erlaubte Dateitypen MVP:

- PDF
- JPG/JPEG
- PNG
- WEBP
- AVIF

Neue Bild-Uploads werden nach der Validierung als JPEG normalisiert gespeichert. AVIF ist nur Eingabeformat, kein internes Speicher- oder Exportformat.

Optional TXT nur, wenn sauber behandelt.

## Zugriffsschutz

Produktreife-MVP:

- Admin sieht und verwaltet alle aktiven Objekte
- Nicht-Admins sehen nur aktive Objekte, die ihnen in `user_object_permissions` zugewiesen sind
- globale Rolle ist die Obergrenze, Objektrolle kann nur einschraenken
- `readonly` darf lesen, suchen, herunterladen, drucken und exportieren
- `manager` und `editor` duerfen Fachdaten in zugewiesenen Objekten pflegen
- `manager` darf neue Objekte anlegen; dabei erhaelt der Ersteller automatisch einen Objekt-Manager-Eintrag
- Objekt-Manager duerfen nur Zugriffe fuer eigene Manager-Objekte pflegen und nur `editor` oder `readonly` vergeben
- Manager duerfen keine Admins oder Manager anlegen, bearbeiten, deaktivieren, herabstufen, Passwoerter zuruecksetzen oder fremde Objektberechtigungen loeschen
- der letzte aktive Admin wird auch bei parallelen Aenderungen transaktional vor Deaktivierung oder Herabstufung geschuetzt
- archivierte Objekte, Raeume, Geraete, Dokumente und Wartungen werden nicht normal ausgeliefert
- Dokumentdownload, Druckakten, QR-Ziele, Suche, ZIP-Export und Bundle-Export pruefen ebenfalls die Objektberechtigung
- Objekt-Bundle-Import ist auf Admins beschraenkt, validiert Manifest, JSON, ZIP-Pfade, erlaubte ZIP-Eintraege und referenzierte Dateien und importiert keine Benutzer, Rollen, Objektberechtigungen oder Passwortdaten
- Wartungserinnerungen beruecksichtigen dieselben Objektberechtigungen; Admins sehen alle aktiven Objekte, Nicht-Admins nur zugewiesene aktive Objekte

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
- SMTP-Zugangsdaten fuer Wartungserinnerungen
- Telegram-Bot-Token fuer Wartungserinnerungen
- VAPID-Schluessel fuer Browser-Push
- Betreiberangaben fuer Impressum und Datenschutz, sofern sie nicht im Repository stehen sollen

`.env` darf nicht ins Git.

## Wartungserinnerungen

- `MAIL_ENABLED=false` ist der sichere Standard und darf nicht abstuerzen
- `TELEGRAM_ENABLED=false` ist der sichere Standard und darf nicht abstuerzen
- `WEB_PUSH_ENABLED=false` ist der sichere Standard und darf nicht abstuerzen
- SMTP-Konfiguration liegt ausschliesslich in `.env`
- Telegram-Bot-Token liegt ausschliesslich in `.env`; pro Benutzer wird nur die Chat-ID gespeichert
- Browser-Push-VAPID-Schluessel liegen ausschliesslich in `.env`; pro Benutzer werden nur aktive Browser-/Geraete-Subscriptions gespeichert
- deaktivierte Benutzer werden nie benachrichtigt
- Benutzer ohne aktivierte Reminder oder ohne gueltige Zieladresse/Chat-ID/Push-Subscription werden uebersprungen
- Reminder werden pro Benutzer anhand der Objektberechtigungen ermittelt
- erfolgreiche Einzel-Erinnerungen werden per `dedupe_key` und Kanal in `notification_log` gegen doppelte Sendungen geschuetzt
- fehlgeschlagene Sendungen werden mit Fehlertext protokolliert, blockieren aber keinen spaeteren erneuten Versand
- SMTP-Test-E-Mails schreiben keine `notification_log`-Eintraege und senden keine Wartungsdaten
- SMTP-Test-E-Mails sind auf Admins beschraenkt, werden im App-Log protokolliert und haben einen kurzen Cooldown
- Telegram-Testnachrichten schreiben keine `notification_log`-Eintraege, senden keine Wartungsdaten und haben einen kurzen Cooldown
- Browser-Push-Testnachrichten schreiben keine `notification_log`-Eintraege, senden keine Wartungsdaten und haben einen kurzen Cooldown
- Web-Fehlermeldungen fuer SMTP-Tests bleiben generisch; technische Details stehen nur im App-Log
- Web-Fehlermeldungen fuer Telegram-Tests bleiben generisch; technische Details stehen nur im App-Log
- Web-Fehlermeldungen fuer Push-Tests bleiben generisch; technische Details stehen nur im App-Log
- Browser-Push nutzt die Push-Dienste der jeweiligen Browseranbieter und muss vom Betreiber bewusst per VAPID/HTTPS aktiviert werden
- der Docker-Scheduler ist optional per Compose-Profil und wird nicht ungefragt gestartet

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
- Betreiber muessen Impressum und Datenschutz fuer ihre konkrete Installation ueber `LEGAL_*`-Werte pflegen und pruefen
- OpenHausakte fuehrt keine Tracking- oder Marketing-Cookies ein; ohne solche nicht notwendigen Cookies wird kein Cookie-Banner implementiert

## Sicherheits-Checkliste vor „fertig“

- [x] Login funktioniert
- [x] Passwort wird gehasht gespeichert
- [x] Logout funktioniert
- [x] geschützte Seiten sind ohne Login nicht erreichbar
- [x] CSRF bei Formularen aktiv
- [x] Uploads können kein PHP ausführen
- [x] Dokumentdownload prüft Login
- [x] Dokumentdownload, Druckakten, Suche und Export pruefen Objektberechtigungen
- [x] letzter aktiver Admin kann nicht deaktiviert oder herabgestuft werden
- [x] SQL nutzt Prepared Statements
- [x] `.env` nicht im Repo
- [x] Produktivmodus zeigt keine Debugdaten
