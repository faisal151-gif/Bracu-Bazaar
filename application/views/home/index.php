<section class="p-4 p-md-5 bg-white rounded-3 shadow-sm mb-4">
    <h1 class="brand-accent">BRACU Bazaar</h1>
    <p class="lead">A campus marketplace for buying, selling, swapping, lending and finding items.</p>
    <a class="btn btn-primary" href="<?= site_url('f3') ?>">Search items</a>
    <a class="btn btn-outline-primary" href="<?= site_url('f1/create') ?>">Post an item</a>
</section>

<?php if ($recommended): ?>
    <h2 class="h4 brand-accent">Recommended for you</h2>
    <?php $this->load->view('partials/item_cards', ['items' => $recommended]); ?>
<?php endif; ?>
<?php if ($trending): ?>
    <h2 class="h4 brand-accent">Trending this week</h2>
    <?php $this->load->view('partials/item_cards', ['items' => $trending]); ?>
<?php endif; ?>
<?php if ($recent): ?>
    <h2 class="h4 brand-accent">Recently viewed</h2>
    <?php $this->load->view('partials/item_cards', ['items' => $recent]); ?>
<?php endif; ?>
