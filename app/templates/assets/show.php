<?php

use OpenHausakte\Core\Csrf;

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$display = static fn (?string $value): string => $value === null || $value === '' ? 'Nicht hinterlegt' : $e($value);
?>
<section class="page-section page-section-wide" aria-labelledby="asset-title">
    <div class="page-heading">
        <div>
            <nav class="context-breadcrumb" aria-label="Aktueller Pfad">
                <a href="/objects/show?id=<?= (int) $asset['object_id'] ?>"><?= $e($asset['object_name']) ?></a>
                <span aria-hidden="true">/</span>
                <a href="/rooms?object_id=<?= (int) $asset['object_id'] ?>">Raeume</a>
                <span aria-hidden="true">/</span>
                <a href="/assets?room_id=<?= (int) $asset['room_id'] ?>"><?= $e($asset['room_name']) ?></a>
                <span aria-hidden="true">/</span>
                <span aria-current="page"><?= $e($asset['name']) ?></span>
            </nav>
            <h1 id="asset-title"><?= $e($asset['name']) ?></h1>
            <p class="lead"><?= $e($statusLabels[$asset['status']] ?? $asset['status']) ?></p>
        </div>
        <div class="action-row compact-actions">
            <?php if ($canWrite): ?>
                <a class="edit-button" href="/assets/edit?id=<?= (int) $asset['id'] ?>">Bearbeiten</a>
            <?php endif; ?>
            <a class="print-button" href="/assets/print?id=<?= (int) $asset['id'] ?>">Geraeteakte drucken</a>
            <?php if ($canWrite): ?>
                <a class="primary-button" href="/assets/new?room_id=<?= (int) $asset['room_id'] ?>">Weiteres Geraet</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="content-block">
        <div class="section-heading">
            <h2>Schnellaktionen</h2>
        </div>
        <div class="inline-actions">
            <?php if ($canWrite && $maintenanceRules !== []): ?>
                <a class="warning-button" href="/maintenance-rules/complete?id=<?= (int) $maintenanceRules[0]['id'] ?>">Wartung erledigen</a>
            <?php elseif ($canWrite): ?>
                <a class="primary-button" href="/maintenance-rules/new?asset_id=<?= (int) $asset['id'] ?>">Wartungsregel anlegen</a>
            <?php endif; ?>
            <?php if ($canWrite): ?>
                <a class="secondary-button" href="/asset-events/new?asset_id=<?= (int) $asset['id'] ?>">Ereignis erfassen</a>
                <a class="secondary-button" href="/documents/new?asset_id=<?= (int) $asset['id'] ?>">Dokument hochladen</a>
                <a class="edit-button" href="/assets/edit?id=<?= (int) $asset['id'] ?>">Bearbeiten</a>
            <?php endif; ?>
            <a class="print-button" href="/assets/print?id=<?= (int) $asset['id'] ?>">Geraeteakte drucken</a>
        </div>
    </div>

    <div class="content-block">
        <h2>Stammdaten</h2>
        <dl>
            <div>
                <dt>Kategorie</dt>
                <dd><?= $display($asset['category_name'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Hersteller</dt>
                <dd><?= $display($asset['manufacturer'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Modell</dt>
                <dd><?= $display($asset['model'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Seriennummer</dt>
                <dd><?= $display($asset['serial_number'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Inventarnummer</dt>
                <dd><?= $display($asset['inventory_number'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Kaufdatum</dt>
                <dd><?= $display($asset['purchase_date'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Installationsdatum</dt>
                <dd><?= $display($asset['install_date'] ?? null) ?></dd>
            </div>
            <div>
                <dt>Garantie bis</dt>
                <dd><?= $display($asset['warranty_until'] ?? null) ?></dd>
            </div>
        </dl>
    </div>

    <?php if (!empty($asset['main_photo_path']) || !empty($asset['nameplate_photo_path'])): ?>
        <div class="content-block">
            <h2>Fotos</h2>
            <div class="asset-photo-grid">
                <?php if (!empty($asset['main_photo_path'])): ?>
                    <figure>
                        <img src="/assets/photo?id=<?= (int) $asset['id'] ?>&type=main" alt="Hauptfoto von <?= $e($asset['name']) ?>">
                        <figcaption>Hauptfoto</figcaption>
                    </figure>
                <?php endif; ?>
                <?php if (!empty($asset['nameplate_photo_path'])): ?>
                    <figure>
                        <img src="/assets/photo?id=<?= (int) $asset['id'] ?>&type=nameplate" alt="Typenschildfoto von <?= $e($asset['name']) ?>">
                        <figcaption>Typenschild</figcaption>
                    </figure>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="content-block qr-section">
        <div class="section-heading">
            <h2>Geraete-QR-Code</h2>
            <a class="qr-button" href="<?= $e($assetQr['printLink']) ?>">QR-Code drucken</a>
        </div>
        <div class="qr-panel">
            <div class="qr-code-frame" aria-label="QR-Code fuer dieses Geraet">
                <?= $assetQr['svg'] ?>
            </div>
            <div>
                <p><strong><?= $e($asset['object_name']) ?> / <?= $e($asset['room_name']) ?> / <?= $e($asset['name']) ?></strong></p>
                <p class="meta-line">Geschuetzter interner Link zur Detailseite dieses Geraets.</p>
                <p class="qr-link-text"><?= $e($assetQr['relativeLink']) ?></p>
            </div>
        </div>
    </div>

    <?php if (!empty($asset['condition_note']) || !empty($asset['notes'])): ?>
        <div class="content-block">
            <h2>Notizen</h2>
            <?php if (!empty($asset['condition_note'])): ?>
                <p><strong>Zustand:</strong> <?= nl2br($e($asset['condition_note'])) ?></p>
            <?php endif; ?>
            <?php if (!empty($asset['notes'])): ?>
                <p><?= nl2br($e($asset['notes'])) ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="content-block">
        <div class="section-heading">
            <h2>Dokumente</h2>
            <?php if ($canWrite): ?>
                <a class="primary-button" href="/documents/new?asset_id=<?= (int) $asset['id'] ?>">Dokument hochladen</a>
            <?php endif; ?>
        </div>

        <?php if ($documents === []): ?>
            <div class="empty-state">
                <strong>Noch keine Dokumente</strong>
                <p><?= $canWrite ? 'Lade Belege, Rechnungen, Anleitungen, Garantieunterlagen oder Fotos zu diesem Geraet hoch.' : 'Zu diesem Geraet sind noch keine aktiven Dokumente sichtbar.' ?></p>
            </div>
        <?php else: ?>
            <div class="card-list">
                <?php foreach ($documents as $document): ?>
                    <?php
                    $originalFilename = (string) $document['original_filename'];
                    $originalExtension = strtolower(pathinfo($originalFilename, PATHINFO_EXTENSION));
                    $isOptimizedImage = ($document['mime_type'] ?? '') === 'image/jpeg' && in_array($originalExtension, ['jpg', 'jpeg', 'png', 'webp', 'avif'], true);
                    $displayFilename = $isOptimizedImage
                        ? ((pathinfo($originalFilename, PATHINFO_FILENAME) ?: 'bild') . '.jpg')
                        : $originalFilename;
                    ?>
                    <article class="entity-card">
                        <div>
                            <p class="eyebrow"><?= $e($documentTypeLabels[$document['document_type']] ?? $document['document_type']) ?></p>
                            <h3><?= $e($document['title'] ?: $document['original_filename']) ?></h3>
                            <p class="document-meta">
                                <?= $e($displayFilename) ?> · <?= number_format(((int) $document['file_size']) / 1024, 1, ',', '.') ?> KB
                                <?php if ($isOptimizedImage): ?>
                                    · als JPG optimiert
                                <?php endif; ?>
                            </p>
                            <?php if ($isOptimizedImage && $displayFilename !== $originalFilename): ?>
                                <p class="meta-line">Original: <?= $e($originalFilename) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="inline-actions">
                            <a class="download-button" href="/documents/download?id=<?= (int) $document['id'] ?>">Anzeigen</a>
                            <?php if ($canWrite): ?>
                                <form method="post" action="/documents/delete">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $document['id'] ?>">
                                    <button class="danger-button" type="submit">Archivieren</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="content-block">
        <div class="section-heading">
            <h2>Wartungen</h2>
            <?php if ($canWrite): ?>
                <a class="primary-button" href="/maintenance-rules/new?asset_id=<?= (int) $asset['id'] ?>">Wartungsregel anlegen</a>
            <?php endif; ?>
        </div>

        <?php if ($maintenanceRules === []): ?>
            <div class="empty-state">
                <strong>Noch keine Wartungsregeln</strong>
                <p><?= $canWrite ? 'Lege wiederkehrende Pruefungen oder Wartungen fuer dieses Geraet an.' : 'Zu diesem Geraet sind noch keine aktiven Wartungsregeln sichtbar.' ?></p>
            </div>
        <?php else: ?>
            <div class="card-list">
                <?php foreach ($maintenanceRules as $rule): ?>
                    <article class="entity-card">
                        <div>
                            <p class="eyebrow">Faellig am <?= $e($rule['next_due_at']) ?></p>
                            <h3><?= $e($rule['title']) ?></h3>
                            <p>Alle <?= (int) $rule['interval_value'] ?> <?= $e($intervalUnitLabels[$rule['interval_unit']] ?? $rule['interval_unit']) ?></p>
                            <?php if (!empty($rule['last_done_at'])): ?>
                                <p class="meta-line">Zuletzt erledigt: <?= $e($rule['last_done_at']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($rule['description'])): ?>
                                <p><?= nl2br($e($rule['description'])) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="inline-actions">
                            <?php if ($canWrite): ?>
                                <a class="warning-button" href="/maintenance-rules/complete?id=<?= (int) $rule['id'] ?>">Als erledigt markieren</a>
                                <a class="edit-button" href="/maintenance-rules/edit?id=<?= (int) $rule['id'] ?>">Bearbeiten</a>
                                <form method="post" action="/maintenance-rules/delete">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $rule['id'] ?>">
                                    <button class="danger-button" type="submit">Archivieren</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="content-block">
        <h2>Erledigte Wartungen</h2>

        <?php if ($maintenanceEvents === []): ?>
            <div class="empty-state">
                <strong>Noch keine erledigten Wartungen</strong>
                <p>Erledigte Wartungen erscheinen hier und werden zusaetzlich in der Timeline dokumentiert.</p>
            </div>
        <?php else: ?>
            <div class="card-list">
                <?php foreach ($maintenanceEvents as $maintenanceEvent): ?>
                    <article class="entity-card">
                        <div>
                            <p class="eyebrow">Erledigt am <?= $e($maintenanceEvent['done_at']) ?></p>
                            <h3><?= $e($maintenanceEvent['title'] ?: ($maintenanceEvent['rule_title'] ?? 'Wartung')) ?></h3>
                            <?php if (!empty($maintenanceEvent['rule_title'])): ?>
                                <p class="meta-line">Regel: <?= $e($maintenanceEvent['rule_title']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($maintenanceEvent['note'])): ?>
                                <p><?= nl2br($e($maintenanceEvent['note'])) ?></p>
                            <?php endif; ?>
                            <?php if ($maintenanceEvent['cost_amount'] !== null): ?>
                                <p class="meta-line">Kosten: <?= $e((string) $maintenanceEvent['cost_amount']) ?></p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="content-block">
        <div class="section-heading">
            <h2>Timeline</h2>
            <?php if ($canWrite): ?>
                <a class="primary-button" href="/asset-events/new?asset_id=<?= (int) $asset['id'] ?>">Ereignis anlegen</a>
            <?php endif; ?>
        </div>

        <?php if ($events === []): ?>
            <div class="empty-state">
                <strong>Noch keine Ereignisse</strong>
                <p><?= $canWrite ? 'Lege ein Ereignis an, um Kauf, Installation, Defekte, Reparaturen oder Notizen zu dokumentieren.' : 'Zu diesem Geraet sind noch keine aktiven Timeline-Ereignisse sichtbar.' ?></p>
            </div>
        <?php else: ?>
            <div class="timeline-list">
                <?php foreach ($events as $event): ?>
                    <article class="timeline-item">
                        <div>
                            <p class="eyebrow"><?= $e($eventTypeLabels[$event['event_type']] ?? $event['event_type']) ?> · <?= $e($event['event_date']) ?></p>
                            <h3><?= $e($event['title']) ?></h3>
                            <?php if (!empty($event['description'])): ?>
                                <p><?= nl2br($e($event['description'])) ?></p>
                            <?php endif; ?>
                            <?php if ($event['cost_amount'] !== null): ?>
                                <p class="meta-line">Kosten: <?= $e((string) $event['cost_amount']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="inline-actions">
                            <?php if ($canWrite): ?>
                                <a class="edit-button" href="/asset-events/edit?id=<?= (int) $event['id'] ?>">Bearbeiten</a>
                                <form method="post" action="/asset-events/delete">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
                                    <button class="danger-button" type="submit">Archivieren</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="inline-actions">
        <a class="secondary-button" href="/assets?room_id=<?= (int) $asset['room_id'] ?>">Zur Geraeteliste</a>
        <?php if ($canWrite): ?>
            <form method="post" action="/assets/delete">
                <?= Csrf::field() ?>
                <input type="hidden" name="id" value="<?= (int) $asset['id'] ?>">
                <button class="danger-button" type="submit">Geraet archivieren</button>
            </form>
        <?php endif; ?>
    </div>
</section>
