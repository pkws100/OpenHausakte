# OpenHausakte Deployment-Checkliste

Diese Checkliste ist fuer manuelle Releases auf einem VPS oder einem anderen Docker-Compose-Host gedacht. Sie ersetzt keine Betriebsueberwachung und baut keine Cloud-, Cron- oder UI-Backups ein.

## 1. Erstinstallation

- [ ] Repository auf dem Zielsystem bereitstellen.
- [ ] `.env` aus der Vorlage erzeugen:

```bash
cp .env.example .env
```

- [ ] Starke Werte in `.env` setzen:
  - `DB_PASSWORD`
  - `DB_ROOT_PASSWORD`
  - `ADMIN_PASSWORD`
- [ ] `APP_URL` auf die oeffentliche Zieladresse setzen, z. B. `https://hausakte.example.de`.
- [ ] Betreiberangaben fuer Impressum und Datenschutz in `.env` setzen:
  - `LEGAL_OPERATOR_NAME`
  - `LEGAL_OPERATOR_ADDRESS`
  - `LEGAL_OPERATOR_EMAIL`
  - `LEGAL_PRIVACY_CONTACT`
  - `LEGAL_PRIVACY_EMAIL`
  - weitere `LEGAL_*`-Felder je nach Betreiberpflichten
- [ ] `/impressum` fachlich/rechtlich pruefen und fehlende Pflichtangaben ergaenzen.
- [ ] `/datenschutz` fachlich/rechtlich fuer die konkrete Installation pruefen und anpassen.
- [ ] Produktivmodus setzen:
  - `APP_ENV=prod`
  - `APP_DEBUG=false`
  - `SESSION_COOKIE_SECURE=true` bei HTTPS
- [ ] `APP_VERSION` und `APP_BUILD` fuer das Deployment setzen oder bewusst beim Default belassen.
- [ ] Optional fuer Wartungserinnerungen SMTP-Werte setzen, `MAIL_ENABLED=true` aktivieren und danach testen:
  - `MAIL_HOST`
  - `MAIL_PORT`
  - `MAIL_USERNAME`
  - `MAIL_PASSWORD`
  - `MAIL_FROM`
  - `MAIL_FROM_NAME`
  - `MAIL_ENCRYPTION`
  - `MAIL_TIMEOUT_SECONDS`
- [ ] Sicherstellen, dass `.env` nicht in Git eingecheckt wird.

## 2. Build und Start

- [ ] Container bauen und starten:

```bash
docker compose up -d --build
```

- [ ] Composer-Abhaengigkeiten im Container installieren, falls noetig:

```bash
docker compose exec -T app composer install --no-interaction
```

- [ ] Migrationen ausfuehren:

```bash
docker compose exec -T app php app/bin/migrate.php
```

- [ ] Admin-Seed ausfuehren:

```bash
docker compose exec -T app php app/bin/seed.php
```

- [ ] Initialen Admin-Login pruefen und das Startpasswort vor Produktivbetrieb aendern.

## 3. Reverse Proxy und HTTPS

- [ ] HTTPS am Reverse Proxy aktivieren.
- [ ] `APP_URL` muss die externe HTTPS-Adresse enthalten.
- [ ] Der Reverse Proxy muss Host und Schema korrekt weiterreichen:
  - `X-Forwarded-Proto`
  - `X-Forwarded-Host`
- [ ] Uploadlimit im Reverse Proxy passend zu `UPLOAD_MAX_MB` setzen.
- [ ] MariaDB nicht oeffentlich exponieren; nur der Webserver-Port darf erreichbar sein.
- [ ] Nach Domainwechsel QR-Codes neu drucken, weil gedruckte QR-Codes die zur Druckzeit konfigurierte `APP_URL` enthalten.

## 3.1 PWA und Smartphone-Installation

- [ ] App unter der oeffentlichen HTTPS-Adresse im Browser oeffnen.
- [ ] Manifest pruefen: `/manifest.json` liefert App-Name, Start-URL und Icons.
- [ ] Service Worker pruefen: `/service-worker.js` ist erreichbar und wird vom Browser registriert.
- [ ] PWA-App-Shell-Smoke pruefen:

```bash
bash scripts/smoke-pwa-shell.sh https://hausakte.example.de
```

- [ ] Loginseite in Browser-Systemtheme Hell und Dunkel pruefen.
- [ ] iOS: In Safari "Zum Home-Bildschirm" testen und Start aus dem Homescreen pruefen.
- [ ] Android: Chrome-Installation testen und Start aus dem Launcher pruefen.
- [ ] Offline-Fallback testen: App-Shell zeigt bei fehlender Verbindung die Offline-Seite; schreibende Aktionen bleiben bewusst onlinepflichtig.

## 4. Update-Ablauf

- [ ] Vor jedem Update Backup erstellen:

```bash
bash scripts/backup.sh
```

- [ ] Restore-Test gegen isolierte Umgebung ausfuehren:

```bash
bash scripts/test-restore.sh backups/openhausakte-YYYYmmdd-HHMMSS.tar.gz
```

- [ ] Code aktualisieren, z. B. per `git pull` oder Release-Paket.
- [ ] Container neu bauen und starten:

```bash
docker compose up -d --build
```

- [ ] Migrationen ausfuehren:

```bash
docker compose exec -T app php app/bin/migrate.php
```

- [ ] Smoke-Tests aus Abschnitt 6 ausfuehren.
- [ ] Bei Problemen: Backup pruefen und Restore nur bewusst mit `--yes` ausfuehren.

### 4.1 IONOS-/Juno-Update per lokalem Script

Fuer den aktuell genutzten Zielhost kann der Update-Ablauf ueber das lokale Deploy-Script ausgefuehrt werden:

```bash
bash scripts/deploy-ionos.sh
```

Das Script:

- sichert auf dem Zielhost `.env`, `compose.yml` und den aktuellen App-Code unter `/srv/docker/sites/openhausakte-backups`
- uebertraegt den lokalen Git-Stand per `rsync`, aber nie `.env`, Root-`vendor`, `node_modules` oder `app/storage`
- setzt `APP_BUILD` auf den lokalen Git-Hash
- baut Container neu, fuehrt `composer install --no-dev`, Migration, Lint und Healthcheck aus
- erstellt den `web`-Container gezielt neu, damit Nginx-Konfigurationsaenderungen sofort aktiv sind
- prueft `/login`, den geschuetzten Redirect von `/storage/overview` und die Sperre auf direkte Storage-Dateien
- prueft alle oeffentlichen PWA-App-Shell-Assets inklusive `/assets/vendor/chart.umd.min.js`

Vor dem Script muss der lokale Arbeitsstand sauber eingecheckt sein. Ein bewusstes Dirty-Deployment ist nur mit `OPENHAUSAKTE_DEPLOY_ALLOW_DIRTY=1` moeglich.

## 5. Backup und Restore

- [ ] Backup erzeugen:

```bash
bash scripts/backup.sh
```

- [ ] Backup-Struktur pruefen:

```bash
bash scripts/restore.sh --dry-run backups/openhausakte-YYYYmmdd-HHMMSS.tar.gz
```

- [ ] Restore realistisch in isolierter Umgebung testen:

```bash
bash scripts/test-restore.sh backups/openhausakte-YYYYmmdd-HHMMSS.tar.gz
```

- [ ] `.env` separat sicher verwahren; sie ist bewusst nicht im Backup enthalten.
- [ ] Waehrend Backup und Restore keine Uploads oder schreibenden Aktionen in der App ausfuehren.

## 6. Healthchecks und Smoke-Tests

Healthchecks:

```bash
curl -I https://hausakte.example.de/
curl -I https://hausakte.example.de/login
curl -I https://hausakte.example.de/impressum
curl -I https://hausakte.example.de/datenschutz
curl -I https://hausakte.example.de/dashboard
```

- [ ] `HEAD /login` liefert `200` und keinen Response-Body.
- [ ] `HEAD /impressum` und `HEAD /datenschutz` liefern `200` und keinen Response-Body.
- [ ] Geschuetzte Seiten leiten ohne Login nach `/login` oder liefern nach Login `200`.

Smoke-Tests:

- [ ] Loginseite ist erreichbar.
- [ ] Loginseite verlinkt dauerhaft auf Impressum und Datenschutz.
- [ ] `/impressum` ist ohne Login erreichbar und zeigt die konfigurierten Betreiberangaben oder einen neutralen Konfigurationshinweis.
- [ ] `/datenschutz` ist ohne Login erreichbar und ist als Betreiber-Vorlage ohne Rechtsberatungsanspruch gekennzeichnet.
- [ ] Login mit Admin- oder Testbenutzer funktioniert.
- [ ] Dashboard ist nach Login erreichbar.
- [ ] `/settings` ist erreichbar; Theme-Wechsel Hell/Dunkel wird gespeichert und bleibt nach Logout/Login erhalten.
- [ ] SMTP-Test-E-Mail pruefen, wenn Wartungserinnerungen genutzt werden:

```bash
docker compose exec -T app php app/bin/send-test-email.php --to=admin@example.local
```

- [ ] Alternativ unter `/settings` den Button `Test-E-Mail senden` pruefen; die E-Mail muss im Postfach des eingeloggten Benutzers ankommen.
- [ ] POST auf `/settings/notifications/test` ohne CSRF liefert `403`.
- [ ] Vor/nach einer SMTP-Test-E-Mail bleibt die Anzahl in `notification_log` unveraendert.
- [ ] Objektliste ist erreichbar.
- [ ] `/maintenance` ist erreichbar und zeigt faellige bzw. demnaechst faellige Wartungen fuer zugreifbare Objekte.
- [ ] QR-Link fuer Raum oder Geraet leitet auf die geschuetzte Zielseite.
- [ ] Dokumentdownload funktioniert fuer ein vorhandenes Dokument.
- [ ] Objekt-ZIP-Export funktioniert fuer ein vorhandenes aktives Objekt.
- [ ] Geraeteakte, Raumakte und Objektakte sind erreichbar, z. B.:

```text
/assets/print?id=...
/rooms/print?id=...
/objects/print?id=...
/objects/export?id=...
```

- [ ] Druckakten und QR-Druckseiten bleiben auch bei gespeichertem Dark Theme hell, lesbar und QR-scanbar.
- [ ] POST ohne CSRF liefert `403`, z. B. gegen eine Archivierungsroute mit Testdaten.
- [ ] POST auf `/settings/theme` ohne CSRF liefert `403`.
- [ ] Keine sensiblen Dateien werden direkt aus `app/storage` oeffentlich ausgeliefert.

## 7. Release-Abschluss

- [ ] `PROJECT_STATUS.md` fuer den Release-Stand aktualisieren.
- [ ] `docs/RELEASE_NOTES.md` fuer den Release-Stand aktualisieren.
- [ ] Git-Commit/Tag des ausgelieferten Standes notieren.
- [ ] Version/Build in der Fusszeile nach Login pruefen.
- [ ] Backup-Artefakt und `.env` sicher ausserhalb des Servers ablegen.
