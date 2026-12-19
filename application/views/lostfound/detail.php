<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<?php if (empty($report)): ?>
    <div class="alert alert-warning">Lost &amp; Found report not found.</div>
<?php else: ?>
    <section class="card feature-card shadow-sm">
        <div class="card-body">
            <h1 class="h3 brand-accent"><?= htmlspecialchars($report['title'], ENT_QUOTES, 'UTF-8') ?></h1>
            <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <p><strong>Type:</strong> <?= htmlspecialchars(ucfirst($report['report_type']), ENT_QUOTES, 'UTF-8') ?></p>
            <p><strong>Location:</strong> <?= htmlspecialchars($report['location'], ENT_QUOTES, 'UTF-8') ?></p>
            <p><strong>Date:</strong> <?= htmlspecialchars((string)($report['event_date'] ?? 'Not specified'), ENT_QUOTES, 'UTF-8') ?></p>
            <p><strong>Status:</strong> <?= htmlspecialchars($report['status'], ENT_QUOTES, 'UTF-8') ?></p>
            <p><strong>Reported by:</strong> <?= htmlspecialchars($report['reporter_name'], ENT_QUOTES, 'UTF-8') ?></p>
            <p><?= nl2br(htmlspecialchars((string)($report['description'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></p>
            <?php if (!empty($report['image'])): ?><img class="img-fluid rounded mb-3" src="<?= htmlspecialchars($report['image'], ENT_QUOTES, 'UTF-8') ?>" alt="Reported item"><?php endif; ?>
            <?php if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$report['user_id']): ?>
                <hr>
                <h2 class="h5">Update your report</h2>
                <form method="post" action="<?= site_url('f11/' . ((int)$report['id']) . '/update') ?>">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="report_type">Type</label><select class="form-select" id="report_type" name="report_type"><option value="lost" <?= $report['report_type'] === 'lost' ? 'selected' : '' ?>>Lost</option><option value="found" <?= $report['report_type'] === 'found' ? 'selected' : '' ?>>Found</option></select></div>
                        <div class="col-md-6"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><?php foreach (['open', 'matched', 'resolved', 'closed'] as $status): ?><option value="<?= $status ?>" <?= $report['status'] === $status ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                        <div class="col-12"><label class="form-label" for="title">Item name</label><input class="form-control" id="title" name="title" value="<?= htmlspecialchars($report['title'], ENT_QUOTES, 'UTF-8') ?>" required></div>
                        <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3"><?= htmlspecialchars((string)($report['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea></div>
                        <div class="col-md-6"><label class="form-label" for="location">Campus location</label><input class="form-control" id="location" name="location" value="<?= htmlspecialchars($report['location'], ENT_QUOTES, 'UTF-8') ?>" required></div>
                        <div class="col-md-6"><label class="form-label" for="event_date">Date</label><input class="form-control" type="date" id="event_date" name="event_date" value="<?= htmlspecialchars((string)($report['event_date'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
                        <div class="col-12"><label class="form-label" for="image">Image URL</label><input class="form-control" type="url" id="image" name="image" value="<?= htmlspecialchars((string)($report['image'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
                    </div>
                    <button class="btn btn-primary mt-3" type="submit">Save changes</button>
                </form>
                <form method="post" action="<?= site_url('f11/' . ((int)$report['id']) . '/delete') ?>" class="mt-2" onsubmit="return confirm('Delete this report?');"><input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-danger" type="submit">Delete report</button></form>
            <?php endif; ?>
            <a class="btn btn-outline-secondary mt-3" href="<?= site_url('f11') ?>">Back to reports</a>
        </div>
    </section>
<?php endif; ?>
