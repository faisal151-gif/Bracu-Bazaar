<section class="card feature-card shadow-sm">
    <div class="card-body">
        <h1 class="h3 brand-accent">F18: Moderate Listings</h1>
        <?php $this->load->view('admin/_nav', ['active' => 'f18/listings']); ?>
        <?php $this->load->view('partials/flash', ['flash' => $flash]); ?>

        <form class="row g-2 mb-3" method="get" action="<?= site_url('f18/listings') ?>">
            <div class="col-md-3">
                <label class="visually-hidden" for="state">State</label>
                <select class="form-select" id="state" name="state">
                    <?php foreach (['hidden', 'visible', 'removed'] as $option): ?>
                        <option value="<?= $option ?>" <?= $state === $option ? 'selected' : '' ?>><?= ucfirst($option) ?> listings</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5">
                <label class="visually-hidden" for="q">Title</label>
                <input class="form-control" id="q" name="q" value="<?= html_escape($keyword) ?>" placeholder="Title contains">
            </div>
            <div class="col-auto"><button class="btn btn-primary" type="submit">Show</button></div>
        </form>

        <?php if (!$items): ?>
            <p class="text-secondary mb-0">No <?= html_escape($state) ?> listings found.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead><tr><th>Listing</th><th>Seller</th><th>Category</th><th>Status</th><th>Change to</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><a href="<?= site_url('f1/' . (int) $item['id']) ?>"><?= html_escape($item['title']) ?></a></td>
                            <td><?= html_escape($item['seller_name']) ?></td>
                            <td><?= html_escape($item['category']) ?></td>
                            <td><?= html_escape(ucfirst($item['status'])) ?></td>
                            <td>
                                <form class="d-flex gap-1" method="post" action="<?= site_url('f18/listings/' . (int) $item['id']) ?>">
                                    <input type="hidden" name="_csrf" value="<?= html_escape($csrfToken) ?>">
                                    <?php foreach (['visible' => 'Restore', 'hidden' => 'Hide', 'removed' => 'Remove'] as $value => $label): ?>
                                        <?php if ($value !== $state): ?>
                                            <button class="btn btn-sm <?= $value === 'removed' ? 'btn-outline-danger' : 'btn-outline-primary' ?>" type="submit" name="state" value="<?= $value ?>"><?= $label ?></button>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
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
