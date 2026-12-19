<?php $h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }; ?>
<section class="card feature-card shadow-sm mx-auto" style="max-width: 48rem;">
    <div class="card-body">
        <h1 class="h3 brand-accent">F1: Post an Item</h1>
        <?php if (!empty($error)): ?><div class="alert alert-danger"><?= $h($error) ?></div><?php endif; ?>
        <?php if ($suggestion !== null): ?>
            <?php require dirname(__DIR__) . '/price-suggestion/_result.php'; ?>
            <?php if ($suggestion['found']): ?>
                <p class="text-secondary">The suggested price was filled into the price box below. You can change it before publishing.</p>
            <?php endif; ?>
        <?php endif; ?>
        <?php
        $action = site_url('f1/create');
        $isEdit = false;
        require __DIR__ . '/_form.php';
        ?>
    </div>
</section>
