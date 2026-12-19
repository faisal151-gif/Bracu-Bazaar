<?php
$h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$base = site_url('f1') . ($mine ? '?mine=1&amp;' : '?');
?>
<section class="card feature-card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
            <div>
                <h1 class="h3 brand-accent">F1: <?= $mine ? 'My Listings' : 'Item Listings' ?></h1>
                <p class="mb-0">Post items for sale and manage each listing through its lifecycle (available, reserved, sold).</p>
            </div>
            <a class="btn btn-primary" href="<?= site_url('f1/create') ?>">Post an item</a>
        </div>

        <div class="mb-3">
            <a class="btn btn-sm <?= $mine ? 'btn-outline-primary' : 'btn-primary' ?>" href="<?= site_url('f1') ?>">All listings</a>
            <a class="btn btn-sm <?= $mine ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= site_url('f1?mine=1') ?>">My listings</a>
            <span class="mx-2 text-secondary">|</span>
            <a class="btn btn-sm <?= $status === '' ? 'btn-secondary' : 'btn-outline-secondary' ?>" href="<?= site_url($mine ? 'f1?mine=1' : 'f1') ?>">Any status</a>
            <?php foreach ($statuses as $s): ?>
                <a class="btn btn-sm <?= $status === $s ? 'btn-secondary' : 'btn-outline-secondary' ?>" href="<?= $base ?>status=<?= $h($s) ?>"><?= $h(ucfirst($s)) ?></a>
            <?php endforeach; ?>
        </div>

        <?php if (!$items): ?>
            <p class="text-secondary">No listings found.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead><tr><th>Item</th><th>Category</th><th>Course</th><th>Condition</th><th>Type</th><th>Price</th><th>Status</th><th>Seller</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><a href="<?= site_url('f1/' . ((int)$item['id'])) ?>"><?= $h($item['title']) ?></a></td>
                            <td><?= $h($item['category']) ?></td>
                            <td><?= $h($item['course_code'] ?? '-') ?></td>
                            <td><?= $h($item['item_condition']) ?></td>
                            <td><?= $h(ucfirst($item['listing_type'])) ?></td>
                            <td><?= $item['listing_type'] === 'sell' ? 'Tk ' . number_format((float)$item['price'], 2) : '-' ?></td>
                            <td><?= $h(ucfirst($item['status'])) ?></td>
                            <td><?= $h($item['seller_name']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
