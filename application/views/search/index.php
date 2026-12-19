<?php $h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }; ?>
<section class="card feature-card shadow-sm">
    <div class="card-body">
        <h1 class="h3 brand-accent">F3: Advanced Search &amp; Filtering</h1>
        <p>Find items quickly across the whole marketplace.</p>

        <form method="get" action="<?= site_url('f3') ?>" class="row g-3 mb-4">
            <div class="col-md-12">
                <label class="form-label" for="q">Keywords</label>
                <input class="form-control" id="q" name="q" placeholder="e.g. CSE110 textbook" value="<?= $h($f['q']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="category">Category</label>
                <select class="form-select" id="category" name="category">
                    <option value="">Any</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $h($c) ?>" <?= $f['category'] === $c ? 'selected' : '' ?>><?= $h($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="course">Course</label>
                <select class="form-select" id="course" name="course">
                    <option value="">Any</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= $h($c['code']) ?>" <?= $f['course'] === $c['code'] ? 'selected' : '' ?>><?= $h($c['code']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="condition">Condition</label>
                <select class="form-select" id="condition" name="condition">
                    <option value="">Any</option>
                    <?php foreach ($conditions as $c): ?>
                        <option value="<?= $h($c) ?>" <?= $f['condition'] === $c ? 'selected' : '' ?>><?= $h($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="type">Listing type</label>
                <select class="form-select" id="type" name="type">
                    <option value="">Any</option>
                    <?php foreach ($types as $t): ?>
                        <option value="<?= $h($t) ?>" <?= $f['type'] === $t ? 'selected' : '' ?>><?= $h(ucfirst($t)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="status">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">Any</option>
                    <?php foreach ($statuses as $s): ?>
                        <option value="<?= $h($s) ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= $h(ucfirst($s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="min">Min price</label>
                <input class="form-control" type="number" min="0" step="0.01" id="min" name="min" value="<?= $h($f['min']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="max">Max price</label>
                <input class="form-control" type="number" min="0" step="0.01" id="max" name="max" value="<?= $h($f['max']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="sort">Sort by</label>
                <select class="form-select" id="sort" name="sort">
                    <option value="newest" <?= $f['sort'] === 'newest' ? 'selected' : '' ?>>Newest first</option>
                    <option value="price_low" <?= $f['sort'] === 'price_low' ? 'selected' : '' ?>>Price: low to high</option>
                    <option value="price_high" <?= $f['sort'] === 'price_high' ? 'selected' : '' ?>>Price: high to low</option>
                    <option value="title" <?= $f['sort'] === 'title' ? 'selected' : '' ?>>Title A-Z</option>
                </select>
            </div>
            <div class="col-12">
                <button class="btn btn-primary" type="submit">Search</button>
                <a class="btn btn-outline-secondary" href="<?= site_url('f3') ?>">Clear filters</a>
            </div>
        </form>

        <h2 class="h5"><?= count($items) ?> item(s) found</h2>
        <?php if (!$items): ?>
            <p class="text-secondary">Nothing matches your search. Try fewer filters.</p>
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
