<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<?php if (empty($record)): ?>
    <div class="alert alert-warning">Lending offer not found.</div>
<?php else: ?>
    <section class="card feature-card shadow-sm"><div class="card-body">
        <h1 class="h3 brand-accent"><?= htmlspecialchars($record['item_title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <p><strong>Owner:</strong> <?= htmlspecialchars($record['owner_name'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Availability:</strong> <?= htmlspecialchars((string)($record['available_from'] ?? 'Any time'), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars((string)($record['available_until'] ?? 'Open ended'), ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Status:</strong> <?= htmlspecialchars($record['status'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Terms:</strong> <?= nl2br(htmlspecialchars((string)($record['lending_terms'] ?? 'No special terms'), ENT_QUOTES, 'UTF-8')) ?></p>
        <?php if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$record['owner_id']): ?>
            <hr><h2 class="h5">Manage your lending offer</h2>
            <form method="post" action="<?= site_url('f12/' . ((int)$record['id']) . '/update') ?>">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label" for="available_from">Available from</label><input class="form-control" type="date" id="available_from" name="available_from" value="<?= htmlspecialchars((string)($record['available_from'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
                    <div class="col-md-6"><label class="form-label" for="available_until">Available until</label><input class="form-control" type="date" id="available_until" name="available_until" value="<?= htmlspecialchars((string)($record['available_until'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
                    <div class="col-md-8"><label class="form-label" for="lending_terms">Terms</label><input class="form-control" id="lending_terms" name="lending_terms" value="<?= htmlspecialchars((string)($record['lending_terms'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
                    <div class="col-md-4"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><?php foreach (['available', 'requested', 'borrowed', 'returned', 'closed'] as $status): ?><option value="<?= $status ?>" <?= $record['status'] === $status ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                </div>
                <button class="btn btn-primary mt-3" type="submit">Save changes</button>
            </form>
            <form method="post" action="<?= site_url('f12/' . ((int)$record['id']) . '/delete') ?>" class="mt-2" onsubmit="return confirm('Delete this lending offer?');"><input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-danger" type="submit">Delete offer</button></form>
        <?php endif; ?>
        <a class="btn btn-outline-secondary mt-3" href="<?= site_url('f12') ?>">Back to lending offers</a>
    </div></section>
<?php endif; ?>
