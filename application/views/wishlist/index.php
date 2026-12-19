<?php $h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }; ?>
<section class="card feature-card shadow-sm">
    <div class="card-body">
        <h1 class="h3 brand-accent">F5: Wishlist &amp; Price-Drop Alerts</h1>
        <p>Items you saved. You will be told here when their price or status changes.</p>

        <?php if ($alerts): ?>
            <h2 class="h5">Alerts</h2>
            <?php foreach ($alerts as $alert): ?>
                <div class="alert alert-info d-flex justify-content-between align-items-center">
                    <div>
                        <a href="<?= site_url('f1/' . ((int)$alert['item_id'])) ?>"><?= $h($alert['message']) ?></a>
                        <small class="text-secondary d-block"><?= $h($alert['created_at']) ?></small>
                    </div>
                    <form method="post" action="<?= site_url('f5/dismiss/' . ((int)$alert['id'])) ?>">
                        <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                        <button class="btn btn-sm btn-outline-secondary" type="submit">Dismiss</button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <h2 class="h5 mt-3">Saved items</h2>
        <?php if (!$rows): ?>
            <p class="text-secondary">Your wishlist is empty. Open an item from <a href="<?= site_url('f1') ?>">Listings</a> or <a href="<?= site_url('f3') ?>">Search</a> and press "Save to wishlist".</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead><tr><th>Item</th><th>Price when saved</th><th>Price now</th><th>Change</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $saved = (float)$row['price_when_saved'];
                        $now = (float)$row['price'];
                        ?>
                        <tr>
                            <td><a href="<?= site_url('f1/' . ((int)$row['item_id'])) ?>"><?= $h($row['title']) ?></a></td>
                            <td><?= $row['listing_type'] === 'sell' ? 'Tk ' . number_format($saved, 2) : '-' ?></td>
                            <td><?= $row['listing_type'] === 'sell' ? 'Tk ' . number_format($now, 2) : $h(ucfirst($row['listing_type'])) ?></td>
                            <td>
                                <?php if ($row['listing_type'] !== 'sell'): ?>
                                    -
                                <?php elseif ($now < $saved): ?>
                                    <span class="badge bg-success">Price dropped by Tk <?= number_format($saved - $now, 2) ?></span>
                                <?php elseif ($now > $saved): ?>
                                    <span class="badge bg-warning text-dark">Price up by Tk <?= number_format($now - $saved, 2) ?></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">No change</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $h(ucfirst($row['status'])) ?></td>
                            <td>
                                <form method="post" action="<?= site_url('f5/remove/' . ((int)$row['item_id'])) ?>">
                                    <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
