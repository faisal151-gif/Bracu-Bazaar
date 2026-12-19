<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<section class="card feature-card shadow-sm mx-auto" style="max-width: 48rem;">
    <div class="card-body">
        <h1 class="h3 brand-accent">Create a Lost &amp; Found Report</h1>
        <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <form method="post" action="<?= site_url('f11/create') ?>">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <div class="mb-3">
                <label class="form-label" for="report_type">Report type</label>
                <select class="form-select" id="report_type" name="report_type" required>
                    <option value="lost" <?= ($form['report_type'] ?? 'lost') === 'lost' ? 'selected' : '' ?>>I lost an item</option>
                    <option value="found" <?= ($form['report_type'] ?? 'lost') === 'found' ? 'selected' : '' ?>>I found an item</option>
                </select>
            </div>
            <div class="mb-3"><label class="form-label" for="title">Item name</label><input class="form-control" id="title" name="title" maxlength="150" value="<?= htmlspecialchars((string)($form['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required></div>
            <div class="mb-3"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="4"><?= htmlspecialchars((string)($form['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea></div>
            <div class="mb-3"><label class="form-label" for="location">Campus location</label><input class="form-control" id="location" name="location" maxlength="150" value="<?= htmlspecialchars((string)($form['location'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required></div>
            <div class="mb-3"><label class="form-label" for="event_date">Date lost/found</label><input class="form-control" type="date" id="event_date" name="event_date" value="<?= htmlspecialchars((string)($form['event_date'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
            <div class="mb-3"><label class="form-label" for="image">Image URL (optional)</label><input class="form-control" type="url" id="image" name="image" value="<?= htmlspecialchars((string)($form['image'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
            <button class="btn btn-primary" type="submit">Publish report</button>
            <a class="btn btn-outline-secondary" href="<?= site_url('f11') ?>">Cancel</a>
        </form>
    </div>
</section>
