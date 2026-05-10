# OpenHausakte Release Notes

## Nach v0.1.0-mvp – Produktreife Benutzerverwaltung

- Einfache Admin-Benutzerverwaltung mit Aktiv/Deaktiv statt hartem Loeschen.
- Globale Rollen `admin`, `manager`, `editor`, `readonly` und Objektrollen `manager`, `editor`, `readonly`.
- Nicht-Admins sehen nur zugewiesene aktive Objekte; Dokumentdownload, Suche, QR-Ziele, Druckakten und ZIP-Export pruefen dieselbe Objektberechtigung.
- Admins koennen Passwoerter neu setzen; betroffene Benutzer muessen das Passwort beim naechsten Login aendern.
- Der letzte aktive Admin kann nicht deaktiviert oder herabgestuft werden.
- Review-Haertung: letzter-Admin-Schutz ist transaktional abgesichert, Readonly-Oberflaechen zeigen keine Schreibaktionen, erzwungene Passwortaenderung fuehrt danach zum urspruenglichen Ziel zurueck.
- Keine oeffentliche Registrierung, kein E-Mail-Passwortreset, keine 2FA/OAuth/LDAP und keine SaaS-Mandantenfaehigkeit.

## 0.1.0-mvp Release-Kandidat

Stand: 2026-05-10

Dieser Stand ist ein Release-Kandidat fuer das erste kleine, self-hosted OpenHausakte-MVP. Er ist auf lokale Docker-Compose-Installationen und VPS-Betrieb hinter Reverse Proxy ausgelegt.

## Enthaltene Funktionen

- Docker-Compose-Setup mit Nginx, PHP-FPM und MariaDB
- `.env`-basierte Konfiguration, Admin-Seed, Migrationen und Versionsanzeige
- Login/Logout, Passwortaenderung, Session-Schutz und CSRF-Schutz
- Objekt-, Raum- und Geraeteverwaltung mit Archivierung
- Objekt-Thumbnails und Geraete-Dokumentuploads mit sicherer Ablage ausserhalb von `public`
- Bildnormalisierung fuer Objekt-Thumbnails und Geraete-Dokumentbilder
- Geraete-Timeline, manuelle Ereignisse, Wartungsregeln und Workflow "Wartung erledigen"
- Dashboard mit faelligen und demnaechst faelligen Wartungen
- Dashboard mit einfachen Objekt-/Raum-/Geraete-Kennzahlen
- geschuetzte QR-Codes fuer Raeume und Geraete inklusive Druckansicht
- globale Suche fuer aktive Objekte, Raeume und Geraete
- Suche beruecksichtigt bei Geraeten auch Seriennummer und Inventarnummer
- druckbare HTML-Akten fuer Geraete, Raeume und Objekte; PDF-Dateien koennen ueber die Browserfunktion "Als PDF speichern" erzeugt werden
- geschuetzter ZIP-Export fuer einzelne Objektakten
- manuelle Backup-/Restore-Scripts und isolierter Restore-Test
- Restore-Script validiert Storage-Archive vor dem Entpacken gegen Pfad-Traversal und Link-Eintraege
- Deployment-Checkliste fuer Installation, Updates, Reverse Proxy, Backups und Smoke-Tests

## Betriebs- und Sicherheitshinweise

- Vor produktivem Betrieb `.env` aus `.env.example` erstellen und alle Standardpasswoerter ersetzen.
- `APP_URL` muss auf die kanonische oeffentliche URL gesetzt werden, damit QR-Code-Ziele stabil sind.
- Oeffentlicher Betrieb sollte ausschliesslich ueber HTTPS erfolgen.
- `.env` wird bewusst nicht in Backups aufgenommen und muss separat sicher verwahrt werden.
- Uploads und Dokumente liegen unter `app/storage` und werden nur ueber geschuetzte Routen ausgeliefert.
- Datei- und Thumbnail-Routen unterstuetzen HEAD ohne Response-Body.
- Vor Updates immer `bash scripts/backup.sh` ausfuehren und den Restore mit `bash scripts/test-restore.sh ...` pruefen.

## Bekannte offene Punkte

- Serverseitiger PDF-Export ist noch nicht implementiert und bleibt ein optionaler spaeterer Ausbaupunkt.
- Raumdokumente sind noch nicht implementiert.
- Geraete-Hauptfoto und Typenschildfoto als eigene Felder sind noch nicht implementiert.
- Automatische Timeline-Ereignisse fuer Geraeteanlage, Aenderungen und Dokumentupload sind noch offen; Wartungserledigungen erzeugen bereits Timeline-Eintraege.
- PWA/Offline-Funktionen sind nur vorbereitet und nicht Teil dieses Release-Kandidaten.
- Es gibt noch keine automatisierte PHPUnit-Testabdeckung; die Release-Pruefung nutzt Build-, Lint-, Smoke- und Restore-Tests.

## Release-Einschaetzung

Der Stand ist nach der Produktentscheidung zum Exportpfad ein tagbarer Kandidat fuer `v0.1.0-mvp`, sofern der finale Abgleich gegen `ACCEPTANCE_CRITERIA.md` keine anderen Blocker zeigt.

Produktentscheidung: Fuer `v0.1.0-mvp` ersetzen geschuetzte HTML-Druckakten, die Browserfunktion "Als PDF speichern" und der Objekt-ZIP-Export inklusive Dokumenten den urspruenglich geplanten serverseitigen PDF-Export. Serverseitiger PDF-Export ist kein Hinderungsgrund fuer `v0.1.0-mvp`.
