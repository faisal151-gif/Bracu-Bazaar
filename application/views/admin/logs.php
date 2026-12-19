<section class="card feature-card shadow-sm">
    <div class="card-body">
        <h1 class="h3 brand-accent">F18: Audit Log</h1>
        <?php $this->load->view('admin/_nav', ['active' => 'f18/logs']); ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead><tr><th>When</th><th>Administrator</th><th>Action</th><th>Details</th><th>Report</th></tr></thead>
                <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td class="text-nowrap"><?= html_escape(date('d M Y, h:i A', strtotime($log['created_at']))) ?></td>
                        <td><?= html_escape($log['admin_name']) ?></td>
                        <td><?= html_escape($log['action']) ?></td>
                        <td><?= html_escape($log['details'] ?? '') ?></td>
                        <td><?= $log['report_id'] ? '#' . (int) $log['report_id'] : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
