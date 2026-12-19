<?php $badges = ['open' => 'bg-primary', 'reviewing' => 'bg-warning text-dark', 'resolved' => 'bg-success', 'dismissed' => 'bg-secondary']; ?>
<section class="card feature-card shadow-sm">
    <div class="card-body">
        <h1 class="h3 brand-accent">F17: Report &amp; Flag System</h1>
        <p class="text-secondary">To report something, use the report link on a listing or on a student's profile.</p>
        <?php $this->load->view('partials/flash', ['flash' => $flash]); ?>

        <?php if ($target !== null): ?>
            <form class="border rounded p-3 mb-4" method="post" action="<?= site_url('f17/create') ?>">
                <input type="hidden" name="_csrf" value="<?= html_escape($csrfToken) ?>">
                <h2 class="h5"><?= html_escape($target['label']) ?></h2>
                <?php if ($target['item_id'] !== null): ?>
                    <input type="hidden" name="item_id" value="<?= (int) $target['item_id'] ?>">
                <?php else: ?>
                    <input type="hidden" name="user_id" value="<?= (int) $target['user_id'] ?>">
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label" for="reason">Reason</label>
                    <select class="form-select" id="reason" name="reason" required>
                        <option value="">Choose a reason</option>
                        <?php foreach ($reasons as $reason): ?>
                            <option value="<?= html_escape($reason) ?>"><?= html_escape($reason) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="details">What happened? (required for "Other")</label>
                    <textarea class="form-control" id="details" name="details" rows="3" maxlength="2000"></textarea>
                </div>
                <button class="btn btn-danger" type="submit">Send report</button>
                <a class="btn btn-outline-secondary" href="<?= site_url('f17') ?>">Cancel</a>
            </form>
        <?php endif; ?>

        <h2 class="h5">Reports you submitted</h2>
        <?php if (!$reports): ?>
            <p class="text-secondary">You have not reported anything.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead><tr><th>#</th><th>About</th><th>Reason</th><th>Details</th><th>Sent</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($reports as $report): ?>
                        <tr>
                            <td><?= (int) $report['id'] ?></td>
                            <td><?= html_escape($report['item_title'] ?? $report['reported_name'] ?? 'Deleted') ?></td>
                            <td><?= html_escape($report['reason']) ?></td>
                            <td><?= html_escape($report['details'] ?? '-') ?></td>
                            <td><?= html_escape(date('d M Y', strtotime($report['created_at']))) ?></td>
                            <td><span class="badge <?= $badges[$report['status']] ?>"><?= html_escape(ucfirst($report['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
