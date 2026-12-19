<?php $h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }; ?>
<?php if (empty($item)): ?>
    <div class="alert alert-warning">Listing not found.</div>
    <a class="btn btn-outline-secondary" href="<?= site_url('f1') ?>">Back to listings</a>
<?php else: ?>
    <?php
    $isOwner = !empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$item['user_id'];
    $loggedIn = !empty($_SESSION['user_id']);
    ?>
    <section class="card feature-card shadow-sm">
        <div class="card-body">
            <h1 class="h3 brand-accent"><?= $h($item['title']) ?></h1>
            <?php if (!empty($error)): ?><div class="alert alert-danger"><?= $h($error) ?></div><?php endif; ?>

            <?php if ($item['moderation'] !== 'visible'): ?>
                <div class="alert alert-warning">This listing is <?= $h($item['moderation']) ?> by moderation. Other students cannot see it.</div>
            <?php endif; ?>

            <p><strong>Status:</strong> <?= $h(ucfirst($item['status'])) ?></p>
            <p><strong>Category:</strong> <?= $h($item['category']) ?></p>
            <p><strong>Course:</strong> <?= $item['course_code'] ? $h($item['course_code'] . ' - ' . $item['course_name']) : 'Not linked to a course' ?></p>
            <p><strong>Condition:</strong> <?= $h($item['item_condition']) ?></p>
            <p><strong>Listing type:</strong> <?= $h(ucfirst($item['listing_type'])) ?></p>
            <?php if ($item['listing_type'] === 'sell'): ?>
                <p><strong>Price:</strong> Tk <?= number_format((float)$item['price'], 2) ?></p>
            <?php endif; ?>
            <?php if ($item['status'] === 'sold' && $item['sold_price'] !== null): ?>
                <p><strong>Sold for:</strong> Tk <?= number_format((float)$item['sold_price'], 2) ?> on <?= $h($item['sold_at']) ?></p>
            <?php endif; ?>
            <p>
                <strong>Seller:</strong> <a href="<?= site_url('f16/user/' . (int)$item['user_id']) ?>"><?= $h($item['seller_name']) ?></a> (<?= $h($item['seller_department']) ?>)
                <?php $this->load->view('partials/reputation', ['reputation' => $reputation]); ?>
            </p>
            <p><strong>Posted:</strong> <?= $h($item['created_at']) ?></p>
            <p><?= nl2br($h($item['description'] ?? '')) ?></p>
            <?php if (!empty($item['image'])): ?><img class="img-fluid rounded mb-3" style="max-height: 320px;" src="<?= $h($item['image']) ?>" alt="Item picture"><?php endif; ?>

            <?php if (!$isOwner): ?>
                <div class="mb-3">
                    <?php if (!$loggedIn): ?>
                        <a class="btn btn-outline-primary" href="<?= site_url('login') ?>">Sign in to save this item to your wishlist</a>
                    <?php elseif ($inWishlist): ?>
                        <span class="me-2">This item is in your wishlist.</span>
                        <form class="d-inline" method="post" action="<?= site_url('f5/remove/' . ((int)$item['id'])) ?>">
                            <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                            <button class="btn btn-outline-danger btn-sm" type="submit">Remove from wishlist</button>
                        </form>
                    <?php else: ?>
                        <form method="post" action="<?= site_url('f5/add/' . ((int)$item['id'])) ?>">
                            <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                            <button class="btn btn-outline-primary" type="submit">Save to wishlist</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($isOwner): ?>
                <hr>
                <h2 class="h5">Manage your listing</h2>
                <?php
                $action = site_url('f1/' . (int)$item['id'] . '/update');
                $isEdit = true;
                require __DIR__ . '/_form.php';
                ?>
                <form method="post" action="<?= site_url('f1/' . ((int)$item['id']) . '/delete') ?>" class="mt-2" onsubmit="return confirm('Delete this listing?');">
                    <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                    <button class="btn btn-outline-danger" type="submit">Delete listing</button>
                </form>
            <?php endif; ?>
            <a class="btn btn-outline-secondary mt-3" href="<?= site_url('f1') ?>">Back to listings</a>
            <?php if ($loggedIn && !$isOwner): ?>
                <a class="btn btn-link text-danger mt-3" href="<?= site_url('f17?item_id=' . (int)$item['id']) ?>">Report this listing</a>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
