# DATABASE.md – Datenmodell OpenHausakte

## Grundsätze

- MariaDB verwenden
- UTF-8 / `utf8mb4`
- alle Tabellen mit `id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`
- `created_at`, `updated_at` wo sinnvoll
- Soft-Delete bevorzugt bei wichtigen Daten
- keine harten Löschungen für Historien, sofern vermeidbar
- Prepared Statements verwenden
- Migrationen versionieren und idempotent ausführbar machen

## Hauptentitäten

### users

Benutzer des Systems.

Felder:

- id
- email
- password_hash
- display_name
- role
- is_active
- must_change_password
- theme_preference
- maintenance_email_enabled
- maintenance_email_days_before
- maintenance_telegram_enabled
- maintenance_telegram_days_before
- telegram_chat_id
- maintenance_push_enabled
- maintenance_push_days_before
- last_login_at
- created_at
- updated_at

Globale Rollen:

- admin
- manager
- editor
- readonly

`admin` darf alle aktiven Daten sehen und verwalten. `manager` darf Objekte anlegen und objektbezogene Zugriffe nur fuer Objekte pflegen, auf denen er selbst die effektive Objektrolle `manager` hat. `editor` und `readonly` koennen keine Benutzer- oder Rechteverwaltung nutzen. Nicht-Admins erhalten Zugriff auf Objekte ueber `user_object_permissions`; ihre globale Rolle ist die maximale Berechtigung.
Der Datenbank-Default fuer neue technische Inserts ist `editor`; App-Formulare validieren Rollen serverseitig gegen die erlaubte Liste.
`theme_preference` speichert die Benutzerpraeferenz fuer die Oberflaeche. Erlaubt sind `light` und `dark`; bestehende Benutzer starten mit `light`.
`maintenance_email_enabled` und `maintenance_email_days_before` speichern die persoenliche E-Mail-Wartungserinnerungs-Praeferenz. `maintenance_telegram_enabled`, `maintenance_telegram_days_before` und `telegram_chat_id` speichern die persoenliche Telegram-Praeferenz; der Bot-Token liegt ausschliesslich in `.env`. `maintenance_push_enabled` und `maintenance_push_days_before` speichern die Browser-Push-Praeferenz; die eigentlichen Geraete-Subscriptions liegen in `web_push_subscriptions`, VAPID-Schluessel ausschliesslich in `.env`. Bestehende Benutzer starten mit deaktivierten Erinnerungen und 7 Tagen Vorlauf.

### user_object_permissions

Objektberechtigungen fuer Nicht-Admin-Benutzer.

Felder:

- id
- user_id
- object_id
- permission_role
- created_at
- updated_at

Objektrollen:

- manager
- editor
- readonly

Die effektive Objektrolle ist die niedrigere Rolle aus globaler Rolle und Objektrolle. `readonly` darf lesen, herunterladen, drucken und exportieren, aber keine Fachdaten aendern. `manager` und `editor` duerfen Fachdaten in zugewiesenen Objekten pflegen. Nur Admins duerfen `manager` als Objektrolle vergeben; Objekt-Manager duerfen fuer ihr Objekt nur `editor`, `readonly` oder keine Zuordnung setzen. Neue Objekte erhalten fuer den Ersteller automatisch einen `manager`-Eintrag; andere Nicht-Admins bekommen keinen automatischen Zugriff. `objects.owner_user_id` bleibt als Legacy-/Backfill-Feld erhalten, ist aber nicht mehr die primaere Berechtigungsquelle.

### objects

Ein Objekt ist ein Haus, eine Wohnung, Werkstatt, Büro, Laden oder Kundenobjekt.

Felder:

- id
- owner_user_id
- name
- address_line1
- address_line2
- postal_code
- city
- country
- description
- photo_path
- thumbnail_original_filename
- thumbnail_stored_filename
- thumbnail_mime_type
- thumbnail_file_size
- thumbnail_storage_path
- is_active
- created_at
- updated_at

Objekt-Thumbnails werden aus JPG/JPEG, PNG, WEBP oder AVIF angenommen, serverseitig auf maximal 1600 px Kantenlaenge verkleinert und als normalisierte JPEG-Datei ausserhalb von `public` gespeichert. AVIF ist nur ein Eingabeformat; Speicherung und Auslieferung bleiben JPEG. Bei JPEG-Eingaben wird die EXIF-Ausrichtung vor dem Speichern angewendet, damit Smartphone-Fotos im Thumbnail nicht verdreht erscheinen. Die gespeicherte JPEG-Datei muss unter 5 MB bleiben. Vor dem GD-Decoding werden Bilder auf maximal 8000 px Breite/Hoehe und 36 Megapixel begrenzt.

Der importfaehige Objekt-Bundle-Import nutzt die bestehenden Tabellen. Beim Import werden neue IDs und neue QR-Tokens erzeugt; `owner_user_id`, Dokument-Uploads und erstellende Benutzerverweise werden auf den importierenden Admin gesetzt. Benutzer, Passwort-Hashes, Rollen und alte Objektberechtigungen werden nicht aus dem Bundle importiert. Wartungshistorien aus eigenen Bundles bleiben importierbar, auch wenn ein alter Historieneintrag nur noch auf eine nicht exportierte archivierte Wartungsregel verwies; der Regelbezug wird dann im Bundle geloest.

### rooms

Räume oder Bereiche innerhalb eines Objekts.

Felder:

- id
- object_id
- name
- description
- photo_path
- sort_order
- qr_token
- created_at
- updated_at

Raumfotos werden aus JPG/JPEG, PNG, WEBP oder AVIF angenommen, serverseitig auf maximal 2400 px Kantenlaenge verkleinert und als normalisierte JPEG-Datei ausserhalb von `public` gespeichert. AVIF ist nur ein Eingabeformat; Speicherung und Auslieferung bleiben JPEG.

Beispiele:

- Küche
- Bad
- Heizraum
- Keller
- Garage
- PV-Anlage
- Serverraum
- Außenbereich

### asset_categories

Kategorien für Geräte/Anlagen.

Felder:

- id
- name
- icon
- description
- sort_order
- created_at
- updated_at

Startkategorien:

- Haushalt
- Heizung
- Klima/Lüftung
- Elektro
- Netzwerk/IT
- PV/Energie
- Sanitär
- Sicherheit
- Werkzeug/Maschinen
- Kassen-/Bürotechnik
- Sonstiges

### assets

Geräte, Anlagen oder technische Gegenstände.

Felder:

- id
- room_id
- category_id
- name
- manufacturer
- model
- serial_number
- inventory_number
- purchase_date
- install_date
- warranty_until
- status
- condition_note
- notes
- main_photo_path
- nameplate_photo_path
- qr_token
- created_at
- updated_at

Statuswerte im MVP:

- active
- defective
- repaired
- replaced
- disposed
- archived

Pflichtfelder im MVP:

- room_id
- name

Alles andere optional.

Geraete-Hauptfotos und Typenschildfotos werden aus JPG/JPEG, PNG, WEBP oder AVIF angenommen, serverseitig auf maximal 2400 px Kantenlaenge verkleinert und als normalisierte JPEG-Datei ausserhalb von `public` gespeichert. AVIF ist nur ein Eingabeformat; Speicherung und Auslieferung bleiben JPEG. Die Auslieferung erfolgt nur ueber geschuetzte Routen.

### documents

Dokumente und Dateien zu Objekten, Räumen, Geräten oder Wartungen.

Felder:

- id
- related_type
- related_id
- document_type
- original_filename
- stored_filename
- storage_path
- mime_type
- file_size
- checksum_sha256
- title
- description
- uploaded_by_user_id
- created_at
- updated_at

related_type:

- object
- room
- asset
- maintenance_event
- asset_event

document_type:

- invoice
- receipt
- warranty
- manual
- photo
- repair_invoice
- maintenance_report
- certificate
- other

Neue Raum- und Geraete-Dokumente mit Bilddateien (JPG/JPEG, PNG, WEBP, AVIF) werden serverseitig auf maximal 2400 px Kantenlaenge verkleinert und als normalisierte JPEG-Datei gespeichert. AVIF ist nur ein Eingabeformat; Speicherung und Auslieferung bleiben JPEG. Bei JPEG-Eingaben wird die EXIF-Ausrichtung angewendet. PDFs bleiben unveraendert als PDF gespeichert. Die gespeicherte normalisierte Bilddatei muss unter 10 MB bleiben. Vor dem GD-Decoding werden Bilder auf maximal 8000 px Breite/Hoehe und 36 Megapixel begrenzt.

### maintenance_rules

Wiederkehrende Wartungsregeln.

Felder:

- id
- asset_id
- title
- description
- interval_value
- interval_unit
- last_done_at
- next_due_at
- is_active
- created_at
- updated_at

interval_unit:

- days
- months
- years

Beispiele:

- Rauchmelder prüfen jährlich
- Klimaanlage reinigen alle 6 Monate
- Wasserfilter wechseln alle 6 Monate
- Heizung warten jährlich

### maintenance_events

Konkrete erledigte Wartungen.

Felder:

- id
- maintenance_rule_id
- asset_id
- done_at
- title
- done_by
- cost_amount
- cost_currency
- note
- created_by_user_id
- created_at
- updated_at

Nach Erfassung einer Wartung muss `maintenance_rules.last_done_at` und `next_due_at` aktualisiert werden.

### notification_log

Protokoll fuer serverseitige Benachrichtigungen.

Felder:

- id
- user_id
- maintenance_rule_id
- notification_type
- due_date
- sent_at
- channel
- status
- error_message
- dedupe_key
- created_at
- updated_at

`channel` ist `email`, `telegram` oder `push`. `notification_type` unterscheidet `due` und `upcoming`. `dedupe_key` ist eindeutig und verhindert, dass dieselbe Wartungsregel fuer denselben Benutzer, dasselbe Faelligkeitsdatum und denselben Kanal mehrfach als erfolgreich versendet protokolliert wird. Fehlgeschlagene Versuche werden ohne Dedupe-Key gespeichert, damit ein spaeterer Versand erneut moeglich bleibt.

### web_push_subscriptions

Browser-Push-Subscriptions pro Benutzer und Geraet/Browser.

Felder:

- id
- user_id
- endpoint_hash
- endpoint
- public_key
- auth_token
- content_encoding
- user_agent
- is_active
- failure_count
- last_seen_at
- last_success_at
- last_failure_at
- created_at
- updated_at

`endpoint_hash` ist eindeutig und vermeidet einen direkten UNIQUE-Index auf das lange Endpoint-Textfeld. Abgelaufene Subscriptions werden deaktiviert, sobald der Browser-Push-Dienst `404` oder `410` meldet.

### asset_events

Timeline-Ereignisse pro Gerät.

Felder:

- id
- asset_id
- event_type
- event_date
- title
- description
- cost_amount
- cost_currency
- created_by_user_id
- created_at
- updated_at

event_type:

- created
- purchased
- installed
- document_uploaded
- maintenance_done
- defect
- repaired
- replaced
- disposed
- note

### tags

Freie Tags.

Felder:

- id
- name
- color
- created_at
- updated_at

### asset_tags

Zuordnung Asset ↔ Tag.

Felder:

- asset_id
- tag_id

Composite Primary Key:

- asset_id
- tag_id

### settings

Globale Einstellungen.

Felder:

- id
- setting_key
- setting_value
- created_at
- updated_at

Mögliche Werte:

- app_name
- default_timezone
- upload_max_mb
- instance_id

## Beziehungen

- users 1:n objects
- objects 1:n rooms
- rooms 1:n assets
- asset_categories 1:n assets
- assets 1:n maintenance_rules
- assets 1:n maintenance_events
- assets 1:n asset_events
- users 1:n notification_log
- users 1:n web_push_subscriptions
- maintenance_rules 1:n notification_log
- documents polymorph zu object/room/asset/maintenance_event/asset_event
- assets n:m tags

## Migrationsvorgabe

Codex soll ein einfaches Migrationssystem bauen:

- Migrationen liegen in `app/database/migrations`
- Dateinamen z. B. `001_create_users.sql`
- ausgeführte Migrationen werden in Tabelle `schema_migrations` gespeichert
- Migrationen dürfen mehrfach gestartet werden, ohne Daten zu zerstören
- Befehl z. B. `php bin/migrate.php`

## Seed-Daten

Für Entwicklung:

- Admin-User aus `.env`
- Beispielobjekt optional nur im Dev-Modus
- Standardkategorien automatisch anlegen

## Indexe

Mindestens:

- users.email UNIQUE
- objects.owner_user_id
- rooms.object_id
- assets.room_id
- assets.category_id
- assets.serial_number
- assets.qr_token UNIQUE
- rooms.qr_token UNIQUE
- documents.related_type, documents.related_id
- maintenance_rules.asset_id
- maintenance_rules.next_due_at
- maintenance_events.asset_id
- asset_events.asset_id
- asset_events.event_date

## Datenschutz

Dokumente können sensible Daten enthalten. Dokumente dürfen nicht direkt öffentlich aus `/public/uploads` ausgeliefert werden. Zugriff muss über eine geschützte Download-Route erfolgen.
