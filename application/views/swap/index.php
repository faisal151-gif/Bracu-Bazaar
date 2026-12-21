<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<section class="card feature-card shadow-sm"><div class="card-body">
    <div class="d-flex justify-content-between align-items-center gap-3 mb-3"><div><h1 class="h3 brand-accent">F13: Book Swap Exchange</h1><p class="mb-0">Trade books directly with other students.</p></div><a class="btn btn-primary" href="<?= site_url('f13/create') ?>">Offer a book</a></div>
    <?php if (!empty($flash)): ?><div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if (!$swaps): ?><p class="text-secondary">No book swaps are open yet.</p><?php else: ?>
        <div class="table-responsive"><table class="table table-striped align-middle">
            <thead><tr><th>Offered book</th><th>Requested book</th><th>Proposer</th><th>Status</th><th></th></tr></thead>
            <tbody><?php foreach ($swaps as $swap): ?><tr>
                <td><?= htmlspecialchars($swap['offered_title'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)($swap['requested_title'] ?? 'Open to offers'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($swap['proposer_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($swap['status'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><a href="<?= site_url('f13/' . ((int)$swap['id'])) ?>">Details</a></td>
            </tr><?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</div></section>
