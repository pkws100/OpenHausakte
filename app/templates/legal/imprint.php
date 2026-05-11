<?php

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$imprint = $imprint ?? ['enabled' => true, 'fields' => [], 'has_operator_details' => false];
?>
<section class="page-section page-section-wide legal-page" aria-labelledby="imprint-title">
    <p class="eyebrow">Betreiberangaben</p>
    <h1 id="imprint-title">Impressum</h1>
    <p class="lead">Diese Seite stellt die technischen Felder bereit, die Betreiber einer OpenHausakte-Instanz fuer ihre eigenen Pflichtangaben konfigurieren koennen.</p>

    <?php $imprintEnabled = (bool) ($imprint['enabled'] ?? true); ?>

    <?php if (!$imprintEnabled): ?>
        <div class="flash flash-warning legal-notice">
            Das Impressum ist in dieser Installation aktuell nicht aktiviert. Vor einem oeffentlichen oder betrieblichen Produktivbetrieb muss der Betreiber pruefen, ob und welche Angaben erforderlich sind.
        </div>
    <?php endif; ?>

    <?php if ($imprintEnabled && empty($imprint['has_operator_details'])): ?>
        <div class="flash flash-warning legal-notice">
            Diese Installation wurde noch nicht vollstaendig mit Betreiberangaben konfiguriert. Der Betreiber dieser OpenHausakte-Instanz muss die Angaben vor Produktivbetrieb ergaenzen.
        </div>
    <?php endif; ?>

    <?php if ($imprintEnabled): ?>
        <div class="content-block">
            <h2>Angaben des Betreibers</h2>
            <dl class="legal-data-list">
                <?php foreach (($imprint['fields'] ?? []) as $field): ?>
                    <?php if (($field['value'] ?? '') !== ''): ?>
                        <div>
                            <dt><?= $e($field['label'] ?? '') ?></dt>
                            <dd><?= nl2br($e($field['value'] ?? '')) ?></dd>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </dl>
            <?php if (empty($imprint['has_operator_details'])): ?>
                <p>Es sind noch keine Betreiberangaben hinterlegt.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="content-block">
        <h2>Hinweis</h2>
        <p>OpenHausakte ist ein self-hosted Open-Source-Projekt. Diese Seite ist eine technische Grundlage und keine Rechtsberatung. Betreiber muessen die Angaben fuer ihren konkreten Einsatzfall selbst pruefen und pflegen.</p>
    </div>
</section>
