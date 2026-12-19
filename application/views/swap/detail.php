<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<?php if (empty($swap)): ?>
    <div class="alert alert-warning">Book swap not found.</div>
<?php else: ?>
    <section class="card feature-card shadow-sm"><div class="card-body">
        <h1 class="h3 brand-accent"><?= htmlspecialchars($swap['offered_title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <p><strong>Requested:</strong> <?= htmlspecialchars((string)($swap['requested_title'] ?? 'Open to offers'), ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Offered by:</strong> <?= htmlspecialchars($swap['proposer_name'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Status:</strong> <?= htmlspecialchars($swap['status'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Note:</strong> <?= nl2br(htmlspecialchars((string)($swap['note'] ?? 'No note'), ENT_QUOTES, 'UTF-8')) ?></p>
        <?php if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$swap['proposer_id']): ?>
            <hr><h2 class="h5">Manage your swap offer</h2>
            <form method="post" action="<?= site_url('f13/' . ((int)$swap['id']) . '/update') ?>">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3"><label class="form-label" for="note">Note</label><textarea class="form-control" id="note" name="note" rows="3" maxlength="255"><?= htmlspecialchars((string)($swap['note'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea></div>
                <div class="mb-3"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><?php foreach (['open', 'accepted', 'rejected', 'completed', 'cancelled'] as $status): ?><option value="<?= $status ?>" <?= $swap['status'] === $status ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                <button class="btn btn-primary" type="submit">Save changes</button>
            </form>
            <form method="post" action="<?= site_url('f13/' . ((int)$swap['id']) . '/delete') ?>" class="mt-2" onsubmit="return confirm('Delete this swap offer?');"><input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-danger" type="submit">Delete offer</button></form>
        <?php endif; ?>
        <a class="btn btn-outline-secondary mt-3" href="<?= site_url('f13') ?>">Back to swaps</a>
    </div></section>
<?php endif; ?>
