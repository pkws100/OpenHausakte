# Mobile-Upload-Abnahme

Diese Abnahme schliesst den offenen MVP-Punkt `Upload ist auf Smartphone bedienbar`. Sie wird nur auf einem echten HTTPS-Zielsystem und mit echten Smartphones bestanden. Lokale Browser-Smokes, Desktop-Responsive-Tests, Simulatoren oder reine Tablet-Tests reichen fuer diesen Punkt nicht aus.

Die Ziel-URL muss aus der produktiven `.env` stammen:

```text
APP_URL=<APP_URL>
```

## Vorbedingungen

- [ ] Lokales Qualitaets-Gate ist vor dem Test gruen:

```bash
bash scripts/test-local-quality.sh
```

- [ ] Zielsystem ist per HTTPS erreichbar.
- [ ] `APP_URL` zeigt exakt auf die HTTPS-Adresse des Zielsystems.
- [ ] `SESSION_COOKIE_SECURE=true` ist auf dem Zielsystem gesetzt.
- [ ] `APP_VERSION` und `APP_BUILD` sind fuer das Zielsystem dokumentiert.
- [ ] PWA-App-Shell-Smoke gegen das Zielsystem ist gruen:

```bash
bash scripts/smoke-pwa-shell.sh <APP_URL>
```

- [ ] Ein Testbenutzer mit Schreibrecht ist vorhanden.
- [ ] Ein kleines Testobjekt darf fuer die Abnahme angelegt und danach archiviert werden.
- [ ] Es stehen mindestens ein echtes iPhone und ein echtes Android-Smartphone bereit.
- [ ] iPad, Android-Tablet oder Foldable-Grossbildmodus duerfen zusaetzlich getestet werden, ersetzen aber kein Smartphone.

## Testmatrix

Jede Pflichtzeile wird einzeln geprueft und mit Geraet, Betriebssystem, Browser/App-Kontext, Displaygroesse, Orientierung und Datum dokumentiert.

| Plattform | Kontext | Pflicht |
| --- | --- | --- |
| iPhone | Safari normaler Tab | Ja |
| iPhone | Home-Screen-PWA | Ja |
| Android-Smartphone | Chrome normaler Tab | Ja |
| Android-Smartphone | installierte PWA | Ja |
| iPad oder Android-Tablet | Browser/PWA nach Bedarf | Optional |

Wenn iPhone oder Android-Smartphone nicht verfuegbar ist, bleibt die MVP-Abnahme offen. Der fehlende Teil wird in `PROJECT_STATUS.md` als bekannte Grenze dokumentiert.

## Durchfuehrung pro Matrix-Zeile

1. Den vorgesehenen Kontext herstellen:
   - Safari-/Chrome-Tab: App im normalen Browser-Tab unter `<APP_URL>` oeffnen.
   - iPhone Home-Screen-PWA: App in Safari ueber `Zum Home-Bildschirm` hinzufuegen und danach vom Home-Bildschirm starten.
   - Android installierte PWA: App ueber Chrome installieren und danach aus dem Launcher starten.
2. Erst im gestarteten Zielkontext anmelden. Fuer PWA-Zeilen zaehlt nur der Login innerhalb der gestarteten PWA.
3. Testobjekt anlegen oder vorhandenes Testobjekt oeffnen.
4. Raum anlegen und Raumfoto pruefen:
   - Kamera-Capture ausloesen und speichern.
   - Dateiauswahl ausloesen und speichern.
5. Geraet im Raum anlegen und Geraete-Hauptfoto pruefen:
   - Kamera-Capture ausloesen und speichern.
   - Dateiauswahl ausloesen und speichern.
6. Typenschildfoto pruefen:
   - Kamera-Capture ausloesen und speichern.
   - Dateiauswahl ausloesen und speichern.
7. Raumdokument hochladen:
   - PDF oder erlaubtes Bild ueber Dateiauswahl speichern.
8. Geraetedokument hochladen:
   - PDF oder erlaubtes Bild ueber Dateiauswahl speichern.
9. `Beleg als Scan erfassen` fuer Raum oder Geraet ausfuehren:
   - Kamera-Capture ausloesen und speichern.
   - Dateiauswahl mit Bild ausloesen und speichern.
10. Hochgeladene Fotos und Dokumente in den Detailansichten oeffnen.
11. Light- und Dark-Theme pruefen: Formulare, Buttons, Dateinamen und Fehlermeldungen muessen lesbar bleiben.
12. Mobile Usability im Hochformat pruefen:
   - keine horizontale Scrollleiste in Formularen und Detailansichten
   - Uploadfelder, Labels, Dateinamen und Fehlermeldungen sind nicht abgeschnitten
   - lange Dateinamen bleiben lesbar oder brechen sinnvoll um
   - Tastatur und Browser-Zoom verdecken keine Pflichtaktionen dauerhaft
13. Netzwerk kurz deaktivieren und App erneut oeffnen: Es darf nur die gecachte Shell oder der Offline-Hinweis erscheinen; keine schreibende Offline-Erfassung wird erwartet.
14. Netzwerk wieder aktivieren und pruefen, dass die App normal weiter nutzbar ist.

## Negative Uploadtests

Diese Tests werden mindestens in einem iPhone-Kontext und einem Android-Kontext ausgefuehrt; bei einem Fehlschlag muss der betroffene Kontext mit Reproduktion dokumentiert werden.

- [ ] Nicht erlaubte Datei, z. B. `.html` oder `.php`, beim normalen Dokumentupload auswaehlen.
- [ ] Datei ueber dem erlaubten Limit auswaehlen. Erwartet sind 20 MB je Datei als App-Grenze und 50 MB Gesamtrequest als Webserver-/PHP-Grenze.
- [ ] Nach jedem abgelehnten Upload bleibt das Formular nutzbar.
- [ ] Die Fehlermeldung ist auf dem Smartphone sichtbar und verstaendlich.
- [ ] Es entsteht kein kaputter Dokument-, Foto- oder Timeline-Datensatz.

## Erwartetes Ergebnis

- Upload-Buttons und Dateiauswahl sind auf Smartphone-Groesse erreichbar und touch-tauglich.
- Kamera-Capture startet in allen Pflichtkontexten fuer Raumfoto, Geraete-Hauptfoto, Typenschildfoto und Scan-Upload.
- Dateiauswahl startet in allen Pflichtkontexten fuer alle Uploadarten.
- Uploads werden serverseitig angenommen, normalisiert und in Detailansichten angezeigt.
- Raumfoto, Geraete-Hauptfoto und Typenschildfoto werden ueber geschuetzte Routen ausgeliefert.
- Raum- und Geraetedokumente erscheinen in den jeweiligen Dokumentlisten.
- Scan-Uploads werden als JPEG abgelegt und als `Scan: ...` angezeigt.
- Fehler bei zu grossen oder falschen Dateien bleiben verstaendlich und fuehren nicht zu kaputten Datensaetzen.
- PWA-Start, Login und Uploads funktionieren innerhalb der installierten PWA-Kontexte.
- Offline-Verhalten bleibt bewusst lesend/hinweisend; es gibt keine irrefuehrende Offline-Speicherung.

## Ergebnisprotokoll

Nach der Abnahme ausfuellen und in `PROJECT_STATUS.md` zusammenfassen.

```text
Datum:
APP_URL:
APP_VERSION:
APP_BUILD:
Tester:

iPhone:
- Geraet:
- Displaygroesse / Orientierung:
- iOS-Version:
- Safari-Version:
- Safari normaler Tab: bestanden / offen / fehlgeschlagen
- Home-Screen-PWA: bestanden / offen / fehlgeschlagen
- Raumfoto Kamera:
- Raumfoto Dateiauswahl:
- Geraete-Hauptfoto Kamera:
- Geraete-Hauptfoto Dateiauswahl:
- Typenschildfoto Kamera:
- Typenschildfoto Dateiauswahl:
- Raumdokument Dateiauswahl:
- Geraetedokument Dateiauswahl:
- Scan-Upload Kamera:
- Scan-Upload Dateiauswahl:
- Negative Uploadtests:
- Theme:
- Mobile Usability:
- Offline-Hinweis:
- Notizen:

Android-Smartphone:
- Geraet:
- Displaygroesse / Orientierung:
- Android-Version:
- Chrome-Version:
- Chrome normaler Tab: bestanden / offen / fehlgeschlagen
- installierte PWA: bestanden / offen / fehlgeschlagen
- Raumfoto Kamera:
- Raumfoto Dateiauswahl:
- Geraete-Hauptfoto Kamera:
- Geraete-Hauptfoto Dateiauswahl:
- Typenschildfoto Kamera:
- Typenschildfoto Dateiauswahl:
- Raumdokument Dateiauswahl:
- Geraetedokument Dateiauswahl:
- Scan-Upload Kamera:
- Scan-Upload Dateiauswahl:
- Negative Uploadtests:
- Theme:
- Mobile Usability:
- Offline-Hinweis:
- Notizen:

Optionale Tablet-Zusatztests:
- Geraet:
- Kontext:
- Ergebnis:
- Notizen:
```

## Abhaken nach bestandener Abnahme

Erst wenn alle Pflichtzeilen der Testmatrix bestanden sind:

- `TASKS.md`: `Kamera-/Dateiupload mobil testen` auf `[x]` setzen.
- `ACCEPTANCE_CRITERIA.md`: `Upload ist auf Smartphone bedienbar` auf `[x]` setzen.
- `PROJECT_STATUS.md`: Datum, `APP_URL`, `APP_VERSION`, `APP_BUILD`, Geraete, Browser/App-Kontexte, Ergebnis und bekannte Grenzen dokumentieren.

Wenn ein Teil fehlschlaegt, bleiben die Checkboxen offen. Der Fehler wird mit Geraet, Kontext, Reproduktionsschritten und betroffener Upload-Art in `PROJECT_STATUS.md` dokumentiert.
