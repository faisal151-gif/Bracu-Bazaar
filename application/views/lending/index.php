<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<section class="card feature-card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
            <div><h1 class="h3 brand-accent">F12: Item Lending &amp; Borrowing</h1><p class="mb-0">Lend items you rarely use to other students.</p></div>
            <a class="btn btn-primary" href="<?= site_url('f12/create') ?>">Offer an item</a>
        </div>
        <?php if (!empty($flash)): ?><div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if (!$records): ?><p class="text-secondary">No lending offers yet.</p><?php else: ?>
            <div class="table-responsive"><table class="table table-striped align-middle">
                <thead><tr><th>Item</th><th>Owner</th><th>Available</th><th>Status</th><th>Details</th></tr></thead>
                <tbody><?php foreach ($records as $record): ?>
                    <tr>
                        <td><?= htmlspecialchars($record['item_title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($record['owner_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)($record['available_from'] ?? 'Any time'), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars((string)($record['available_until'] ?? 'Open ended'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($record['status'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><a href="<?= site_url('f12/' . ((int)$record['id'])) ?>">View</a></td>
                    </tr>
                <?php endforeach; ?></tbody>
            </table></div>
        <?php endif; ?>
    </div>
</section>
