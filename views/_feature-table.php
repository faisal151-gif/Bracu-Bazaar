<section class="card feature-card shadow-sm">
    <div class="card-body">
        <h1 class="h3 brand-accent">F<?= (int)$feature['id'] ?>: <?= htmlspecialchars($feature['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="text-secondary">Feature owner: <?= htmlspecialchars($feature['owner'], ENT_QUOTES, 'UTF-8') ?></p>
        <p class="alert alert-info mb-4">Integration scaffold only. This feature's full workflow has not yet been migrated or implemented.</p>
    </div>
</section>
