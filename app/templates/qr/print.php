<?php

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="page-section qr-print-page" aria-labelledby="qr-print-title">
    <div class="content-block qr-print-card">
        <p class="eyebrow">OpenHausakte</p>
        <h1 id="qr-print-title"><?= $e($heading) ?></h1>
        <div class="qr-code-frame qr-code-frame-large" aria-label="<?= $e($heading) ?>">
            <?= $qrSvg ?>
        </div>
        <p class="lead"><?= $e($label) ?></p>
        <p class="qr-link-text"><?= $e($relativeLink) ?></p>
        <div class="inline-actions qr-print-actions">
            <button class="primary-button" type="button" onclick="window.print()">Drucken</button>
            <a class="secondary-button" href="<?= $e($backLink) ?>">Zurueck</a>
        </div>
    </div>
</section>
