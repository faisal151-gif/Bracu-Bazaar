<section class="card feature-card shadow-sm">
    <div class="card-body">
        <h1 class="h3 brand-accent">F19: Personalized Recommendations &amp; Trending</h1>
        <?php $this->load->view('partials/flash', ['flash' => $flash]); ?>

        <h2 class="h5 mt-3">Recommended for you</h2>
        <?php if ($currentUserId === 0): ?>
            <p class="text-secondary"><a href="<?= site_url('login') ?>">Sign in</a> to get recommendations based on what you view and save.</p>
        <?php elseif (!$recommended): ?>
            <p class="text-secondary">Nothing to recommend yet. Open a few <a href="<?= site_url('f1') ?>">listings</a> or save items to your wishlist first.</p>
        <?php else: ?>
            <?php $this->load->view('partials/item_cards', ['items' => $recommended]); ?>
        <?php endif; ?>

        <h2 class="h5">Trending this week</h2>
        <?php if (!$trending): ?>
            <p class="text-secondary">No listing was viewed or saved in the last 7 days.</p>
        <?php else: ?>
            <?php $this->load->view('partials/item_cards', ['items' => $trending]); ?>
        <?php endif; ?>

        <?php if ($currentUserId > 0): ?>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h5 mb-0">Recently viewed</h2>
                <?php if ($recent): ?>
                    <form method="post" action="<?= site_url('f19/clear-history') ?>">
                        <input type="hidden" name="_csrf" value="<?= html_escape($csrfToken) ?>">
                        <button class="btn btn-sm btn-outline-secondary" type="submit">Clear history</button>
                    </form>
                <?php endif; ?>
            </div>
            <?php if (!$recent): ?>
                <p class="text-secondary mb-0">Listings you open will appear here.</p>
            <?php else: ?>
                <?php $this->load->view('partials/item_cards', ['items' => $recent]); ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
