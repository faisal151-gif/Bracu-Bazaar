<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<?php if (empty($event)): ?>
    <div class="alert alert-warning">Sale event not found.</div>
<?php else: ?>
    <section class="card feature-card shadow-sm"><div class="card-body">
        <h1 class="h3 brand-accent"><?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if (!empty($flash)): ?><div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <p><?= nl2br(htmlspecialchars((string)($event['description'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></p>
        <p><strong>Location:</strong> <?= htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Starts:</strong> <?= htmlspecialchars($event['starts_at'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Ends:</strong> <?= htmlspecialchars($event['ends_at'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Organizer:</strong> <?= htmlspecialchars($event['organizer_name'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Status:</strong> <?= htmlspecialchars($event['status'], ENT_QUOTES, 'UTF-8') ?></p>
        <h2 class="h5 mt-4">Event items</h2>
        <?php if (!$items): ?><p class="text-secondary">No items have been linked to this event.</p><?php else: ?>
            <ul><?php foreach ($items as $item): ?><li>
                <?= htmlspecialchars($item['title'] . ' — ' . $item['category'] . ' — Tk ' . $item['price'], ENT_QUOTES, 'UTF-8') ?>
                <?php if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$event['user_id']): ?>
                    <form method="post" action="<?= site_url('f15/' . ((int)$event['id']) . '/items/' . ((int)$item['id']) . '/remove') ?>" class="d-inline">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <button class="btn btn-sm btn-outline-danger ms-2" type="submit">Remove from event</button>
                    </form>
                <?php endif; ?>
            </li><?php endforeach; ?></ul>
        <?php endif; ?>
        <?php if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$event['user_id'] && in_array($event['status'], ['scheduled', 'active'], true)): ?>
            <hr><h2 class="h5">Add your sale listings</h2>
            <p class="text-secondary">Only your available, visible F1 listings with listing type “Sell” are shown. Linked listings remain available in the marketplace.</p>
            <?php if (!empty($availableItems)): ?>
                <form method="post" action="<?= site_url('f15/' . ((int)$event['id']) . '/items') ?>" class="d-flex gap-2">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <select class="form-select" name="item_id" required>
                        <option value="">Select a listing</option>
                        <?php foreach ($availableItems as $availableItem): ?><option value="<?= (int)$availableItem['id'] ?>"><?= htmlspecialchars($availableItem['title'] . ' — Tk ' . $availableItem['price'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                    </select>
                    <button class="btn btn-primary" type="submit">Add listing</button>
                </form>
            <?php else: ?>
                <p class="text-secondary">You have no eligible listings to add.</p>
            <?php endif; ?>
        <?php endif; ?>
        <?php if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$event['user_id']): ?>
            <hr><h2 class="h5">Manage your event</h2>
            <form method="post" action="<?= site_url('f15/' . ((int)$event['id']) . '/update') ?>">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3"><label class="form-label" for="title">Event name</label><input class="form-control" id="title" name="title" value="<?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?>" required></div>
                <div class="mb-3"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3"><?= htmlspecialchars((string)($event['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea></div>
                <div class="mb-3"><label class="form-label" for="location">Location</label><input class="form-control" id="location" name="location" value="<?= htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8') ?>" required></div>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label" for="starts_at">Starts at</label><input class="form-control" type="datetime-local" id="starts_at" name="starts_at" value="<?= htmlspecialchars(date('Y-m-d\TH:i', strtotime($event['starts_at'])), ENT_QUOTES, 'UTF-8') ?>" required></div>
                    <div class="col-md-6"><label class="form-label" for="ends_at">Ends at</label><input class="form-control" type="datetime-local" id="ends_at" name="ends_at" value="<?= htmlspecialchars(date('Y-m-d\TH:i', strtotime($event['ends_at'])), ENT_QUOTES, 'UTF-8') ?>" required></div>
                    <div class="col-md-6"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><?php foreach (['scheduled', 'active', 'ended', 'cancelled'] as $status): ?><option value="<?= $status ?>" <?= $event['status'] === $status ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                </div>
                <button class="btn btn-primary mt-3" type="submit">Save changes</button>
            </form>
            <form method="post" action="<?= site_url('f15/' . ((int)$event['id']) . '/delete') ?>" class="mt-2" onsubmit="return confirm('Delete this sale event?');"><input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-danger" type="submit">Delete event</button></form>
        <?php endif; ?>
        <a class="btn btn-outline-secondary mt-3" href="<?= site_url('f15') ?>">Back to events</a>
    </div></section>
<?php endif; ?>
