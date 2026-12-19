<?php // Needs: $items. Shows why an item was recommended or how popular it is when that is known. ?>
<div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 mb-4">
    <?php foreach ($items as $item): ?>
        <div class="col">
            <div class="card h-100">
                <div class="card-body">
                    <h3 class="h6"><a class="stretched-link" href="<?= site_url('f1/' . (int) $item['id']) ?>"><?= html_escape($item['title']) ?></a></h3>
                    <p class="mb-1 fw-semibold"><?= $item['listing_type'] === 'sell' ? 'Tk ' . number_format((float) $item['price']) : html_escape(ucfirst($item['listing_type'])) ?></p>
                    <p class="small text-secondary mb-0">
                        <?= html_escape($item['category']) ?><?= $item['course_code'] ? ' &middot; ' . html_escape($item['course_code']) : '' ?> &middot; <?= html_escape($item['item_condition']) ?>
                        <?php if ($item['status'] !== 'available'): ?>&middot; <?= html_escape(ucfirst($item['status'])) ?><?php endif; ?>
                    </p>
                    <?php if (isset($item['reason'])): ?>
                        <p class="small mb-0 mt-2"><?= html_escape($item['reason']) ?></p>
                    <?php elseif (isset($item['views'])): ?>
                        <p class="small mb-0 mt-2"><?= (int) $item['views'] ?> view(s), <?= (int) $item['saves'] ?> wishlist save(s) this week</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
