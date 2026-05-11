<?php

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$privacy = $privacy ?? ['contact' => '', 'email' => '', 'has_contact' => false, 'categories' => []];
?>
<section class="page-section page-section-wide legal-page" aria-labelledby="privacy-title">
    <p class="eyebrow">Betreiber-Vorlage</p>
    <h1 id="privacy-title">Datenschutz</h1>
    <p class="lead">Diese Datenschutzseite ist eine technische Vorlage fuer Betreiber einer OpenHausakte-Instanz. Sie ist nicht vollstaendig, nicht rechtlich geprueft und ersetzt keine Rechtsberatung.</p>

    <div class="flash flash-warning legal-notice">
        Betreiber muessen diese Angaben fuer ihre konkrete Installation, ihren Zweck, ihre Rechtsgrundlage, ihre Speicherfristen und ihre Empfaenger pruefen und anpassen.
    </div>

    <div class="content-block">
        <h2>Verantwortlicher / Datenschutzkontakt</h2>
        <?php if (!empty($privacy['has_contact'])): ?>
            <dl class="legal-data-list">
                <?php if (($privacy['contact'] ?? '') !== ''): ?>
                    <div>
                        <dt>Kontakt</dt>
                        <dd><?= nl2br($e($privacy['contact'] ?? '')) ?></dd>
                    </div>
                <?php endif; ?>
                <?php if (($privacy['email'] ?? '') !== ''): ?>
                    <div>
                        <dt>E-Mail</dt>
                        <dd><?= $e($privacy['email'] ?? '') ?></dd>
                    </div>
                <?php endif; ?>
            </dl>
        <?php else: ?>
            <p>Es ist noch kein Datenschutzkontakt hinterlegt. Betreiber sollten `LEGAL_PRIVACY_CONTACT` und/oder `LEGAL_PRIVACY_EMAIL` vor Produktivbetrieb setzen.</p>
        <?php endif; ?>
    </div>

    <div class="content-block">
        <h2>Technische Verarbeitungskategorien</h2>
        <p>OpenHausakte kann je nach Nutzung insbesondere folgende Datenarten verarbeiten:</p>
        <ul class="legal-list">
            <?php foreach (($privacy['categories'] ?? []) as $category): ?>
                <li><?= $e($category) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="content-block">
        <h2>Cookies und Tracking</h2>
        <p>OpenHausakte fuehrt keine Tracking- oder Marketing-Cookies ein. Die App nutzt technisch notwendige Session- und Sicherheitsmechanismen fuer Login, CSRF-Schutz und geschuetzte Bereiche. Deshalb wurde kein separater Cookie-Banner implementiert.</p>
    </div>

    <div class="content-block">
        <h2>Betrieb, Sicherheit und Backups</h2>
        <p>Betreiber sind fuer HTTPS, korrekte `APP_URL`, sichere SMTP-Konfiguration, starke Passwoerter, Rollen- und Objektberechtigungen, geschuetzte Backups, Restore-Tests, Server-Logs und Zugriffsschutz ihrer konkreten Installation verantwortlich.</p>
    </div>
</section>
