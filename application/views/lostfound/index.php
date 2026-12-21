<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<section class="card feature-card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
            <div>
                <h1 class="h3 brand-accent">F11: Lost &amp; Found Board</h1>
                <p class="mb-0">Report items lost or found on campus and help reunite them with their owners.</p>
            </div>
            <a class="btn btn-primary" href="<?= site_url('f11/create') ?>">Create report</a>
        </div>
        <?php if (!empty($flash)): ?><div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if (!$reports): ?>
            <p class="text-secondary">There are no reports yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead><tr><th>Report</th><th>Item</th><th>Location</th><th>Date</th><th>Status</th><th>Reported by</th></tr></thead>
                    <tbody>
                    <?php foreach ($reports as $report): ?>
                        <tr>
                            <td><?= htmlspecialchars(ucfirst($report['report_type']), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><a href="<?= site_url('f11/' . ((int)$report['id'])) ?>"><?= htmlspecialchars($report['title'], ENT_QUOTES, 'UTF-8') ?></a></td>
                            <td><?= htmlspecialchars($report['location'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($report['event_date'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($report['status'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($report['reporter_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
