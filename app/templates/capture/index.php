<?php

$e = static fn (?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$cards = $cards ?? [];
$breadcrumb = $breadcrumb ?? [];
$emptyState = $emptyState ?? null;
?>
<section class="page-section page-section-wide" aria-labelledby="capture-title">
    <?php if ($breadcrumb !== []): ?>
        <nav class="context-breadcrumb" aria-label="Kontext">
            <?php foreach ($breadcrumb as $index => $item): ?>
                <?php if ($index > 0): ?>
                    <span aria-hidden="true">/</span>
                <?php endif; ?>
                <?php if (!empty($item['url']) && $index < count($breadcrumb) - 1): ?>
                    <a href="<?= $e($item['url']) ?>"><?= $e($item['label'] ?? '') ?></a>
                <?php else: ?>
                    <?php if ($index === count($breadcrumb) - 1): ?>
                        <span aria-current="page"><?= $e($item['label'] ?? '') ?></span>
                    <?php else: ?>
                        <span><?= $e($item['label'] ?? '') ?></span>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <div class="page-heading">
        <div>
            <p class="eyebrow">Erfassungsassistent</p>
            <h1 id="capture-title"><?= $e($heading ?? 'Erfassen') ?></h1>
            <?php if (!empty($lead)): ?>
                <p class="lead"><?= $e($lead) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($cards !== []): ?>
        <div class="card-list">
            <?php foreach ($cards as $card): ?>
                <article class="entity-card">
                    <div>
                        <?php if (!empty($card['eyebrow'])): ?>
                            <p class="eyebrow"><?= $e($card['eyebrow']) ?></p>
                        <?php endif; ?>
                        <h2><?= $e($card['title'] ?? '') ?></h2>
                        <?php if (!empty($card['description'])): ?>
                            <p><?= $e($card['description']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($card['meta'])): ?>
                            <p class="meta-line"><?= $e($card['meta']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="inline-actions">
                        <a class="<?= $e($card['buttonClass'] ?? 'secondary-button') ?>" href="<?= $e($card['url'] ?? '#') ?>">
                            <?= $e($card['action'] ?? 'Auswaehlen') ?>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (is_array($emptyState)): ?>
        <div class="empty-state">
            <strong><?= $e($emptyState['title'] ?? '') ?></strong>
            <?php if (!empty($emptyState['message'])): ?>
                <p><?= $e($emptyState['message']) ?></p>
            <?php endif; ?>
            <?php if (!empty($emptyState['actionUrl']) && !empty($emptyState['actionLabel'])): ?>
                <div class="inline-actions">
                    <a class="primary-button" href="<?= $e($emptyState['actionUrl']) ?>"><?= $e($emptyState['actionLabel']) ?></a>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="action-row compact-actions">
        <?php if (!empty($backUrl)): ?>
            <a class="secondary-button" href="<?= $e($backUrl) ?>"><?= $e($backLabel ?? 'Zurueck') ?></a>
        <?php endif; ?>
        <?php if (($backUrl ?? '') !== '/dashboard'): ?>
            <a class="secondary-button" href="/dashboard">Zum Dashboard</a>
        <?php endif; ?>
    </div>
</section>
