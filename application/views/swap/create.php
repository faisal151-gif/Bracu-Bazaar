<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<section class="card feature-card shadow-sm mx-auto" style="max-width: 48rem;"><div class="card-body">
    <h1 class="h3 brand-accent">Create a Book Swap</h1>
    <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <form method="post" action="<?= site_url('f13/create') ?>">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <div class="mb-3"><label class="form-label" for="offered_item_id">Book you are offering</label><select class="form-select" id="offered_item_id" name="offered_item_id" required><option value="">Select one of your available swap books</option><?php foreach ($items as $item): ?><option value="<?= (int)$item['id'] ?>" <?= (int)($form['offered_item_id'] ?? 0) === (int)$item['id'] ? 'selected' : '' ?>><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select><?php if (!$items): ?><div class="form-text">Create an available F1 listing with type “Swap” and category “Book” first.</div><?php endif; ?></div>
        <div class="mb-3"><label class="form-label" for="requested_item_id">Book you want (optional)</label><select class="form-select" id="requested_item_id" name="requested_item_id"><option value="">Open to offers</option><?php foreach ($requestedBooks as $book): ?><option value="<?= (int)$book['id'] ?>" <?= (int)($form['requested_item_id'] ?? 0) === (int)$book['id'] ? 'selected' : '' ?>><?= htmlspecialchars($book['title'] . ' — ' . $book['owner_name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
        <div class="mb-3"><label class="form-label" for="note">Note</label><textarea class="form-control" id="note" name="note" rows="3" maxlength="255"><?= htmlspecialchars((string)($form['note'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea></div>
        <button class="btn btn-primary" type="submit" <?= !$items ? 'disabled' : '' ?>>Publish swap offer</button>
        <a class="btn btn-outline-secondary" href="<?= site_url('f13') ?>">Cancel</a>
    </form>
</div></section>
