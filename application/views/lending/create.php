<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<section class="card feature-card shadow-sm mx-auto" style="max-width: 48rem;">
    <div class="card-body">
        <h1 class="h3 brand-accent">Offer an Item for Lending</h1>
        <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <form method="post" action="<?= site_url('f12/create') ?>">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <div class="mb-3"><label class="form-label" for="item_id">Your available lending item</label><select class="form-select" id="item_id" name="item_id" required><option value="">Select an item</option><?php foreach ($items as $item): ?><option value="<?= (int)$item['id'] ?>" <?= (int)($form['item_id'] ?? 0) === (int)$item['id'] ? 'selected' : '' ?>><?= htmlspecialchars($item['title'] . ' (' . $item['category'] . ')', ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select><?php if (!$items): ?><div class="form-text">Create an available F1 listing with type “Lend” first.</div><?php endif; ?></div>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="available_from">Available from</label><input class="form-control" type="date" id="available_from" name="available_from" value="<?= htmlspecialchars((string)($form['available_from'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
                <div class="col-md-6"><label class="form-label" for="available_until">Available until</label><input class="form-control" type="date" id="available_until" name="available_until" value="<?= htmlspecialchars((string)($form['available_until'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
            </div>
            <div class="my-3"><label class="form-label" for="lending_terms">Lending terms</label><textarea class="form-control" id="lending_terms" name="lending_terms" rows="3" maxlength="255"><?= htmlspecialchars((string)($form['lending_terms'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea></div>
            <button class="btn btn-primary" type="submit" <?= !$items ? 'disabled' : '' ?>>Publish offer</button>
            <a class="btn btn-outline-secondary" href="<?= site_url('f12') ?>">Cancel</a>
        </form>
    </div>
</section>
