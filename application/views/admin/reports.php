<section class="card feature-card shadow-sm">
    <div class="card-body">
        <h1 class="h3 brand-accent">F18: Admin Moderation Panel</h1>
        <?php $this->load->view('admin/_nav', ['active' => 'f18']); ?>
        <?php $this->load->view('partials/flash', ['flash' => $flash]); ?>

        <div class="row g-3 text-center bg-light border rounded p-3 mb-4 mx-0">
            <?php foreach ($stats as $label => $value): ?>
                <div class="col-6 col-md-3">
                    <div class="small text-secondary"><?= html_escape($label) ?></div>
                    <div class="fs-4 fw-bold brand-accent"><?= (int) $value ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="mb-3">
            <?php foreach (['active' => 'Active', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed'] as $value => $label): ?>
                <a class="btn btn-sm <?= $status === $value ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= site_url('f18?status=' . $value) ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </div>

        <?php if (!$reports): ?>
            <p class="text-secondary mb-0">No <?= html_escape($status) ?> reports.</p>
        <?php endif; ?>
        <?php foreach ($reports as $report): ?>
            <div class="border rounded p-3 mb-3">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <h2 class="h6 mb-1">#<?= (int) $report['id'] ?>: <?= html_escape($report['reason']) ?></h2>
                    <span class="small text-secondary"><?= html_escape(ucfirst($report['status'])) ?>, <?= html_escape(date('d M Y, h:i A', strtotime($report['created_at']))) ?></span>
                </div>
                <p class="mb-1">
                    <?php if ($report['item_title'] !== null): ?>
                        Listing <a href="<?= site_url('f1/' . (int) $report['item_id']) ?>"><?= html_escape($report['item_title']) ?></a> (<?= html_escape($report['moderation']) ?>) by
                    <?php endif; ?>
                    <?php if ($report['reported_name'] !== null): ?>
                        <a href="<?= site_url('f16/user/' . (int) $report['reported_user_id']) ?>"><?= html_escape($report['reported_name']) ?></a>
                        <span class="small text-secondary">(<?= html_escape($report['account_status']) ?>, <?= (int) $report['warning_count'] ?> warning(s))</span>
                    <?php endif; ?>
                </p>
                <?php if ($report['details']): ?><p class="mb-1"><?= nl2br(html_escape($report['details'])) ?></p><?php endif; ?>
                <p class="small text-secondary mb-2">Reported by <?= html_escape($report['reporter_name']) ?></p>

                <?php if ($status === 'active'): ?>
                    <form class="row g-2" method="post" action="<?= site_url('f18/reports/' . (int) $report['id']) ?>">
                        <input type="hidden" name="_csrf" value="<?= html_escape($csrfToken) ?>">
                        <div class="col-md-4">
                            <label class="visually-hidden" for="decision_<?= (int) $report['id'] ?>">Decision</label>
                            <select class="form-select form-select-sm" id="decision_<?= (int) $report['id'] ?>" name="decision" required>
                                <option value="">Choose a decision</option>
                                <?php if ($report['status'] === 'open'): ?><option value="reviewing">Mark as under review</option><?php endif; ?>
                                <option value="dismiss">Dismiss: no problem found</option>
                                <?php if ($report['item_title'] !== null): ?><option value="remove_listing">Remove the listing</option><?php endif; ?>
                                <?php if ($report['reported_role'] === 'student'): ?>
                                    <option value="warn">Warn the student</option>
                                    <option value="suspend">Suspend the student</option>
                                    <option value="ban">Ban the student</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-2"><?php $this->load->view('admin/_days', ['days' => $days, 'id' => 'report_' . (int) $report['id']]); ?></div>
                        <div class="col-md-4">
                            <label class="visually-hidden" for="note_<?= (int) $report['id'] ?>">Note</label>
                            <input class="form-control form-control-sm" id="note_<?= (int) $report['id'] ?>" name="note" maxlength="150" placeholder="Reason told to the student (optional)">
                        </div>
                        <div class="col-md-2"><button class="btn btn-sm btn-primary w-100" type="submit">Apply</button></div>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
