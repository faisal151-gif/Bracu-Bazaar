<?php $h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }; ?>
<section class="card feature-card shadow-sm">
    <div class="card-body">
        <h1 class="h3 brand-accent">F2: Course-Based Book Catalogue</h1>
        <p>Books, notes and lab materials are linked to BRACU course codes. Pick a course to see exactly what it needs.</p>

        <?php if (!empty($error)): ?><div class="alert alert-danger"><?= $h($error) ?></div><?php endif; ?>

        <form method="get" action="<?= site_url('f2') ?>" class="row g-3 mb-4">
            <div class="col-md-5">
                <label class="form-label" for="course">Course</label>
                <select class="form-select" id="course" name="course">
                    <option value="">All courses</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= $h($c['code']) ?>" <?= $course === $c['code'] ? 'selected' : '' ?>><?= $h($c['code'] . ' - ' . $c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="category">Material type</label>
                <select class="form-select" id="category" name="category">
                    <option value="">All materials</option>
                    <?php foreach ($materials as $m): ?>
                        <option value="<?= $h($m) ?>" <?= $category === $m ? 'selected' : '' ?>><?= $h($m) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button class="btn btn-primary" type="submit">Show materials</button>
            </div>
        </form>

        <h2 class="h5">
            <?php if ($selected): ?>
                Available for <?= $h($selected['code'] . ' - ' . $selected['name']) ?>
            <?php else: ?>
                Available course materials
            <?php endif; ?>
        </h2>
        <?php if (!$items): ?>
            <p class="text-secondary">No available materials found for this choice yet.</p>
        <?php else: ?>
            <div class="table-responsive mb-4">
                <table class="table table-striped align-middle">
                    <thead><tr><th>Course</th><th>Item</th><th>Type</th><th>Condition</th><th>Price</th><th>Seller</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= $h($item['course_code']) ?></td>
                            <td><a href="<?= site_url('f1/' . ((int)$item['id'])) ?>"><?= $h($item['title']) ?></a></td>
                            <td><?= $h($item['category']) ?></td>
                            <td><?= $h($item['item_condition']) ?></td>
                            <td><?= $item['listing_type'] === 'sell' ? 'Tk ' . number_format((float)$item['price'], 2) : $h(ucfirst($item['listing_type'])) ?></td>
                            <td><?= $h($item['seller_name']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <h2 class="h5">All courses</h2>
        <div class="table-responsive mb-4">
            <table class="table table-sm align-middle">
                <thead><tr><th>Code</th><th>Course name</th><th>Available items</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($courses as $c): ?>
                    <tr>
                        <td><?= $h($c['code']) ?></td>
                        <td><?= $h($c['name']) ?></td>
                        <td><?= (int)$c['item_count'] ?></td>
                        <td><a href="<?= site_url('f2?course=' . (urlencode($c['code']))) ?>">View materials</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h2 class="h5">Add a course</h2>
        <?php if (empty($_SESSION['user_id'])): ?>
            <p class="text-secondary"><a href="<?= site_url('login') ?>">Sign in</a> to add a missing course code.</p>
        <?php else: ?>
            <form method="post" action="<?= site_url('f2/add-course') ?>" class="row g-3">
                <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                <div class="col-md-3">
                    <label class="form-label" for="code">Course code</label>
                    <input class="form-control" id="code" name="code" maxlength="10" placeholder="CSE221" value="<?= $h($newCourse['code']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="name">Course name</label>
                    <input class="form-control" id="name" name="name" maxlength="100" placeholder="Algorithms" value="<?= $h($newCourse['name']) ?>" required>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button class="btn btn-outline-primary" type="submit">Add course</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>
