<?php $h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }; ?>
<section class="card feature-card shadow-sm">
    <div class="card-body">
        <h1 class="h3 brand-accent">F4: Smart Price Suggestion</h1>
        <p>Pick the kind of item you want to sell. We look at similar items that were recently sold and suggest a fair price.</p>

        <form method="get" action="<?= site_url('f4') ?>" class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label" for="category">Category</label>
                <select class="form-select" id="category" name="category">
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $h($c) ?>" <?= $category === $c ? 'selected' : '' ?>><?= $h($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="course">Course (optional)</label>
                <select class="form-select" id="course" name="course">
                    <option value="">Any / no course</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= $h($c['code']) ?>" <?= $course === $c['code'] ? 'selected' : '' ?>><?= $h($c['code'] . ' - ' . $c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="condition">Condition</label>
                <select class="form-select" id="condition" name="condition">
                    <option value="">Any condition</option>
                    <?php foreach ($conditions as $c): ?>
                        <option value="<?= $h($c) ?>" <?= $condition === $c ? 'selected' : '' ?>><?= $h($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <button class="btn btn-primary" type="submit">Suggest a price</button>
                <a class="btn btn-outline-secondary" href="<?= site_url('f1/create') ?>">Post an item</a>
            </div>
        </form>

        <?php if ($submitted): ?>
            <?php require __DIR__ . '/_result.php'; ?>
        <?php endif; ?>
    </div>
</section>
