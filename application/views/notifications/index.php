<section class="card feature-card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h1 class="h3 brand-accent mb-0">F20: Notification Center</h1>
            <form method="post" action="<?= site_url('f20/read-all') ?>">
                <input type="hidden" name="_csrf" value="<?= html_escape($csrfToken) ?>">
                <button class="btn btn-outline-primary btn-sm" type="submit" <?= $unreadNotifications === 0 ? 'disabled' : '' ?>>Mark all as read</button>
            </form>
        </div>
        <?php $this->load->view('partials/flash', ['flash' => $flash]); ?>

        <form class="row g-2 mb-3" method="get" action="<?= site_url('f20') ?>">
            <div class="col-auto">
                <label class="visually-hidden" for="show">Show</label>
                <select class="form-select form-select-sm" id="show" name="show" onchange="this.form.submit()">
                    <option value="">All notifications</option>
                    <option value="unread" <?= $filter === 'unread' ? 'selected' : '' ?>>Unread only</option>
                    <?php foreach ($types as $type => $label): ?>
                        <option value="<?= $type ?>" <?= $filter === $type ? 'selected' : '' ?>><?= html_escape($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-sm btn-outline-secondary" type="submit">Show</button></div>
        </form>

        <?php if (!$notifications): ?>
            <p class="text-secondary">No notifications here.</p>
        <?php else: ?>
            <ul class="list-group mb-4">
                <?php foreach ($notifications as $n): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center gap-3 <?= $n['is_read'] ? '' : 'notification-unread' ?>">
                        <div>
                            <a href="<?= site_url('f20/' . (int) $n['id'] . '/open') ?>" class="<?= $n['is_read'] ? 'text-secondary' : 'fw-semibold' ?>"><?= html_escape($n['message']) ?></a>
                            <div class="small text-secondary"><?= html_escape(date('d M Y, h:i A', strtotime($n['created_at']))) ?></div>
                        </div>
                        <?php if (!$n['is_read']): ?>
                            <form method="post" action="<?= site_url('f20/' . (int) $n['id'] . '/read') ?>">
                                <input type="hidden" name="_csrf" value="<?= html_escape($csrfToken) ?>">
                                <button class="btn btn-sm btn-outline-secondary text-nowrap" type="submit">Mark read</button>
                            </form>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <h2 class="h5">Preferences</h2>
        <form method="post" action="<?= site_url('f20/preferences') ?>">
            <input type="hidden" name="_csrf" value="<?= html_escape($csrfToken) ?>">
            <p class="text-secondary mb-2">Choose what you want to be notified about. Messages about your own account are always sent.</p>
            <div class="row row-cols-1 row-cols-md-2 mb-3">
                <?php foreach ($types as $type => $label): ?>
                    <div class="col">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="type_<?= $type ?>" name="types[]" value="<?= $type ?>" <?= $preferences[$type] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="type_<?= $type ?>"><?= html_escape($label) ?></label>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="email" name="email" value="1" <?= $emailEnabled ? 'checked' : '' ?>>
                <label class="form-check-label" for="email">Also email me about accepted offers and overdue returns</label>
            </div>
            <button class="btn btn-primary" type="submit">Save preferences</button>
        </form>
    </div>
</section>
