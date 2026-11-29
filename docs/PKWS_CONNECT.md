# PK-WS Connect für OpenHausakte

Der optionale Dienst meldet den technischen Zustand einer ausdrücklich freigeschalteten OpenHausakte-Installation an einen vom Betreiber festgelegten HTTPS-Empfänger. Der Dienst läuft unabhängig von Webanfragen und Wartungserinnerungen.

## Einrichtung

1. Verwenden Sie das lokal bereitgestellte PK-WS-Connect-Image `pkws-connect-product:1` aus Phase 1D. Der Compose-Dienst erwartet das Image auf dem Docker-Host.
2. Legen Sie im PK-WS System Monitor eine Installation mit dem Produkt OpenHausakte an. Übernehmen Sie ihre UUID, Umgebung und das Intervall von 60 bis 3600 Sekunden.
3. Legen Sie auf dem Docker-Host ein Zustandsverzeichnis außerhalb des OpenHausakte-Checkouts an. Die Container-UID und -GID `10001` brauchen dort Schreibzugriff. Der Modus ist `0700`.

```bash
sudo install -d -m 0700 -o 10001 -g 10001 /var/lib/openhausakte/pkws-connect
export PKWS_CONNECT_CLIENT_HOST_STATE_DIR=/var/lib/openhausakte/pkws-connect
export PKWS_CONNECT_CLIENT_RECEIVER_URL=https://kasse.scoobu.org/pk-ws-connect
connect=(docker compose -f docker-compose.yml -f compose.pkws-connect.yml --profile pkws-connect)
"${connect[@]}" config --quiet
```

Erstellen Sie einen einmaligen Kopplungscode im System Monitor und speichern Sie ihn in einer privaten Datei außerhalb des Checkouts. Die Datei braucht UID `10001` und Modus `0400` oder `0600`. `PKWS_CONNECT_PAIRING_CODE_HOST_FILE` enthält ausschließlich den Hostpfad zu dieser Datei. Setzen Sie `PKWS_CONNECT_INSTALLATION_ID`, `PKWS_CONNECT_ENVIRONMENT` und `PKWS_CONNECT_INTERVAL_SECONDS` auf die Werte aus dem Register.

```bash
"${connect[@]}" run --rm --no-deps \
  --volume "${PKWS_CONNECT_PAIRING_CODE_HOST_FILE:?}:/run/pkws-connect-pairing-code:ro" \
  --env PKWS_CONNECT_CLIENT_PAIRING_CODE_FILE=/run/pkws-connect-pairing-code \
  pkws-connect pair "${PKWS_CONNECT_INSTALLATION_ID:?}" "${PKWS_CONNECT_ENVIRONMENT:?}" "${PKWS_CONNECT_INTERVAL_SECONDS:?}"
"${connect[@]}" run --rm --no-deps pkws-connect status
```

Entfernen Sie die Kopplungscode-Datei anschließend. Die Kopplung hinterlegt den installationsspezifischen Schlüssel im privaten Zustandsverzeichnis. Der Versand beginnt nach ausdrücklicher Freigabe und Dienststart.

```bash
"${connect[@]}" run --rm --no-deps pkws-connect enable
"${connect[@]}" up -d pkws-connect
```

Die Standardinstallation verwendet ausschließlich `docker-compose.yml`. Für eine eigene Deployment-Compose-Datei verwenden Sie diese als erste Datei. Der Monitoring-Dienst muss `web` im gemeinsamen internen Docker-Netz erreichen.

## Prüfsignale

Der App-Check prüft `HEAD http://web/login` mit einem Gesamtzeitlimit von zwei Sekunden. Die Anmeldeseite durchläuft den bestehenden Web-/PHP-Einstieg. HTTP `200` gilt als `ok`. Redirects, Netzwerkfehler und andere HTTP-Status gelten als `error`. Ohne cURL ist das Ergebnis `unknown`. Die Telemetrie enthält das technische Prüfergebnis und die im PK-WS-Connect-Protokoll definierten Felder.

Das Overlay bindet den Prüfer und das private Zustandsverzeichnis ein. Es braucht weder Datenbankzugänge noch Upload-, Backup- oder Log-Volumes der Anwendung. Die Anwendungsprobe meldet `app`. Für Prüfungen wie Datenbank, Speicher, Migrationen und Wartungserinnerungen gibt es hier keinen eigenen Nachweis.

Optional kann ein Deployment den belegten 40-stelligen Git-Commit als geschützte Datei mit kleingeschriebenem Hash und einem abschließenden LF bereitstellen. Verwenden Sie einen einzelnen regulären Dateieintrag mit UID `0`, Modus `0444` und einem root-eigenen Elternverzeichnis. Binden Sie ihn im Dienst lesend ein und setzen Sie `PKWS_CONNECT_PRODUCT_REVISION_FILE` auf seinen Containerpfad. Ein fehlender Nachweis ergibt im System Monitor den Versionsstand **Unbekannt**.

## Deaktivierung

Stoppen Sie den Sender zuerst. Danach kann der Deaktivierungsbefehl den lokalen Zustand sperren und aktualisieren.

```bash
"${connect[@]}" stop pkws-connect
"${connect[@]}" run --rm --no-deps pkws-connect disable
"${connect[@]}" run --rm --no-deps pkws-connect status
```

Bei dauerhafter Trennung widerrufen Sie den Schlüssel im System Monitor. Danach löscht `"${connect[@]}" run --rm --no-deps pkws-connect forget` die lokale Kopplung.
