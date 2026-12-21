<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<?php if (empty($record)): ?>
    <div class="alert alert-warning">Lending offer not found.</div>
<?php else: ?>
    <section class="card feature-card shadow-sm"><div class="card-body">
        <h1 class="h3 brand-accent"><?= htmlspecialchars($record['item_title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if (!empty($flash)): ?><div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <p><strong>Owner:</strong> <?= htmlspecialchars($record['owner_name'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Availability:</strong> <?= htmlspecialchars((string)($record['available_from'] ?? 'Any time'), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars((string)($record['available_until'] ?? 'Open ended'), ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Status:</strong> <?= htmlspecialchars($record['status'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Terms:</strong> <?= nl2br(htmlspecialchars((string)($record['lending_terms'] ?? 'No special terms'), ENT_QUOTES, 'UTF-8')) ?></p>
        <?php if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$record['owner_id']): ?>
            <?php if ($record['status'] === 'requested' && $record['borrower_id']): ?>
                <hr><h2 class="h5">Borrow request</h2>
                <p><?= htmlspecialchars($record['borrower_name'], ENT_QUOTES, 'UTF-8') ?> requested to borrow this item.</p>
                <form method="post" action="<?= site_url('f12/' . ((int)$record['id']) . '/respond') ?>" class="d-flex gap-2">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="btn btn-success" name="decision" value="accept" type="submit">Accept request</button>
                    <button class="btn btn-outline-secondary" name="decision" value="reject" type="submit">Reject request</button>
                </form>
            <?php elseif ($record['status'] === 'borrowed'): ?>
                <hr><p><?= htmlspecialchars((string)$record['borrower_name'], ENT_QUOTES, 'UTF-8') ?> has borrowed this item.</p>
                <form method="post" action="<?= site_url('f12/' . ((int)$record['id']) . '/return') ?>">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="btn btn-success" type="submit">Mark returned</button>
                </form>
            <?php elseif (in_array($record['status'], ['returned', 'closed'], true)): ?>
                <form method="post" action="<?= site_url('f12/' . ((int)$record['id']) . '/reopen') ?>">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="btn btn-outline-primary" type="submit">Make available again</button>
                </form>
            <?php elseif ($record['status'] === 'available'): ?>
                <form method="post" action="<?= site_url('f12/' . ((int)$record['id']) . '/close') ?>">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="btn btn-outline-secondary" type="submit">Close offer</button>
                </form>
            <?php endif; ?>
            <hr><h2 class="h5">Manage your lending offer</h2>
            <form method="post" action="<?= site_url('f12/' . ((int)$record['id']) . '/update') ?>">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label" for="available_from">Available from</label><input class="form-control" type="date" id="available_from" name="available_from" value="<?= htmlspecialchars((string)($record['available_from'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
                    <div class="col-md-6"><label class="form-label" for="available_until">Available until</label><input class="form-control" type="date" id="available_until" name="available_until" value="<?= htmlspecialchars((string)($record['available_until'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
                    <div class="col-md-8"><label class="form-label" for="lending_terms">Terms</label><input class="form-control" id="lending_terms" name="lending_terms" value="<?= htmlspecialchars((string)($record['lending_terms'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
                </div>
                <button class="btn btn-primary mt-3" type="submit">Save changes</button>
            </form>
            <?php if (in_array($record['status'], ['available', 'closed'], true)): ?><form method="post" action="<?= site_url('f12/' . ((int)$record['id']) . '/delete') ?>" class="mt-2" onsubmit="return confirm('Delete this lending offer?');"><input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-danger" type="submit">Delete offer</button></form><?php endif; ?>
        <?php elseif (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] !== (int)$record['owner_id'] && $record['status'] === 'available'): ?>
            <hr><form method="post" action="<?= site_url('f12/' . ((int)$record['id']) . '/request') ?>">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <button class="btn btn-primary" type="submit">Request to borrow</button>
            </form>
        <?php elseif (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$record['borrower_id'] && $record['status'] === 'requested'): ?>
            <p class="text-info">Your request is waiting for the owner.</p>
        <?php endif; ?>
        <a class="btn btn-outline-secondary mt-3" href="<?= site_url('f12') ?>">Back to lending offers</a>
    </div></section>
<?php endif; ?>
