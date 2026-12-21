<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<?php if (empty($giveaway)): ?>
    <div class="alert alert-warning">Giveaway listing not found.</div>
<?php else: ?>
    <section class="card feature-card shadow-sm"><div class="card-body">
        <h1 class="h3 brand-accent"><?= htmlspecialchars($giveaway['item_title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if (!empty($flash)): ?><div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <p><strong>Category:</strong> <?= htmlspecialchars($giveaway['category'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Offered by:</strong> <?= htmlspecialchars($giveaway['owner_name'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Pickup:</strong> <?= htmlspecialchars((string)($giveaway['pickup_location'] ?? 'To be arranged'), ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Status:</strong> <?= htmlspecialchars($giveaway['status'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php if ($giveaway['status'] === 'claimed'): ?><p>The item is reserved for <?= htmlspecialchars((string)($giveaway['claimant_name'] ?? 'the claimant'), ENT_QUOTES, 'UTF-8') ?>.</p><?php endif; ?>
        <p><?= nl2br(htmlspecialchars((string)($giveaway['item_description'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></p>
        <?php if ($giveaway['status'] === 'available' && !empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] !== (int)$giveaway['user_id']): ?>
            <form method="post" action="<?= site_url('f14/' . ((int)$giveaway['id']) . '/claim') ?>" onsubmit="return confirm('Claim this giveaway? It will be reserved for you.');">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <button class="btn btn-success" type="submit">Claim this giveaway</button>
            </form>
        <?php elseif ($giveaway['status'] === 'available' && empty($_SESSION['user_id'])): ?>
            <p><a href="<?= site_url('login') ?>">Sign in</a> to claim this item.</p>
        <?php endif; ?>
        <?php if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$giveaway['user_id'] && $giveaway['status'] === 'available'): ?>
            <hr><h2 class="h5">Manage your giveaway</h2>
            <form method="post" action="<?= site_url('f14/' . ((int)$giveaway['id']) . '/update') ?>">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3"><label class="form-label" for="pickup_location">Pickup location</label><input class="form-control" id="pickup_location" name="pickup_location" value="<?= htmlspecialchars((string)($giveaway['pickup_location'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
                <button class="btn btn-primary" type="submit">Save pickup location</button>
            </form>
            <form method="post" action="<?= site_url('f14/' . ((int)$giveaway['id']) . '/withdraw') ?>" class="mt-2" onsubmit="return confirm('Withdraw this giveaway?');"><input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-danger" type="submit">Withdraw giveaway</button></form>
            <form method="post" action="<?= site_url('f14/' . ((int)$giveaway['id']) . '/delete') ?>" class="mt-2" onsubmit="return confirm('Delete this giveaway listing?');"><input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-secondary" type="submit">Delete giveaway listing</button></form>
        <?php elseif (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$giveaway['user_id'] && $giveaway['status'] === 'claimed'): ?>
            <hr><h2 class="h5">Complete the handover</h2>
            <p>After giving the item to the claimant, confirm the handover to transfer the listing to them.</p>
            <form method="post" action="<?= site_url('f14/' . ((int)$giveaway['id']) . '/complete') ?>" onsubmit="return confirm('Confirm that the item has been handed over?');">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <button class="btn btn-primary" type="submit">Confirm handover complete</button>
            </form>
        <?php endif; ?>
        <a class="btn btn-outline-secondary mt-3" href="<?= site_url('f14') ?>">Back to giveaways</a>
    </div></section>
<?php endif; ?>
