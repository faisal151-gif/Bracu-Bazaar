<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<section class="card feature-card shadow-sm"><div class="card-body">
    <div class="d-flex justify-content-between align-items-center gap-3 mb-3"><div><h1 class="h3 brand-accent">F14: Free Giveaway Corner</h1><p class="mb-0">Find useful items offered free by students.</p></div><a class="btn btn-primary" href="<?= site_url('f14/create') ?>">Offer a giveaway</a></div>
    <?php if (!$giveaways): ?><p class="text-secondary">No giveaway items are posted yet.</p><?php else: ?>
        <div class="table-responsive"><table class="table table-striped align-middle">
            <thead><tr><th>Item</th><th>Category</th><th>Pickup location</th><th>Offered by</th><th>Status</th><th></th></tr></thead>
            <tbody><?php foreach ($giveaways as $giveaway): ?><tr>
                <td><?= htmlspecialchars($giveaway['item_title'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($giveaway['category'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)($giveaway['pickup_location'] ?? 'To be arranged'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($giveaway['owner_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($giveaway['status'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><a href="<?= site_url('f14/' . ((int)$giveaway['id'])) ?>">Details</a></td>
            </tr><?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</div></section>
