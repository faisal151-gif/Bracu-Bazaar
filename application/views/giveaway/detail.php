<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<?php if (empty($giveaway)): ?>
    <div class="alert alert-warning">Giveaway listing not found.</div>
<?php else: ?>
    <section class="card feature-card shadow-sm"><div class="card-body">
        <h1 class="h3 brand-accent"><?= htmlspecialchars($giveaway['item_title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <p><strong>Category:</strong> <?= htmlspecialchars($giveaway['category'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Offered by:</strong> <?= htmlspecialchars($giveaway['owner_name'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Pickup:</strong> <?= htmlspecialchars((string)($giveaway['pickup_location'] ?? 'To be arranged'), ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Status:</strong> <?= htmlspecialchars($giveaway['status'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><?= nl2br(htmlspecialchars((string)($giveaway['item_description'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></p>
        <?php if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$giveaway['user_id']): ?>
            <hr><h2 class="h5">Manage your giveaway</h2>
            <form method="post" action="<?= site_url('f14/' . ((int)$giveaway['id']) . '/update') ?>">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3"><label class="form-label" for="pickup_location">Pickup location</label><input class="form-control" id="pickup_location" name="pickup_location" value="<?= htmlspecialchars((string)($giveaway['pickup_location'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
                <div class="mb-3"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><?php foreach (['available', 'claimed', 'completed', 'withdrawn'] as $status): ?><option value="<?= $status ?>" <?= $giveaway['status'] === $status ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                <button class="btn btn-primary" type="submit">Save changes</button>
            </form>
            <form method="post" action="<?= site_url('f14/' . ((int)$giveaway['id']) . '/delete') ?>" class="mt-2" onsubmit="return confirm('Delete this giveaway?');"><input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-danger" type="submit">Delete giveaway</button></form>
        <?php endif; ?>
        <a class="btn btn-outline-secondary mt-3" href="<?= site_url('f14') ?>">Back to giveaways</a>
    </div></section>
<?php endif; ?>
