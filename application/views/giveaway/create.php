<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<section class="card feature-card shadow-sm mx-auto" style="max-width: 48rem;"><div class="card-body">
    <h1 class="h3 brand-accent">Offer an Item for Free</h1>
    <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <form method="post" action="<?= site_url('f14/create') ?>">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <div class="mb-3"><label class="form-label" for="item_id">Your available giveaway listing</label><select class="form-select" id="item_id" name="item_id" required><option value="">Select an item</option><?php foreach ($items as $item): ?><option value="<?= (int)$item['id'] ?>" <?= (int)($form['item_id'] ?? 0) === (int)$item['id'] ? 'selected' : '' ?>><?= htmlspecialchars($item['title'] . ' (' . $item['category'] . ')', ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select><?php if (!$items): ?><div class="form-text">Create an available item listing with type “giveaway” first.</div><?php endif; ?></div>
        <div class="mb-3"><label class="form-label" for="pickup_location">Campus pickup location</label><input class="form-control" id="pickup_location" name="pickup_location" maxlength="150" value="<?= htmlspecialchars((string)($form['pickup_location'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
        <button class="btn btn-primary" type="submit" <?= !$items ? 'disabled' : '' ?>>Publish giveaway</button>
        <a class="btn btn-outline-secondary" href="<?= site_url('f14') ?>">Cancel</a>
    </form>
</div></section>
