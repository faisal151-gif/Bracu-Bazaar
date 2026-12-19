<section class="card feature-card shadow-sm">
    <div class="card-body">
        <h1 class="h3 brand-accent">F18: Moderate Users</h1>
        <?php $this->load->view('admin/_nav', ['active' => 'f18/users']); ?>
        <?php $this->load->view('partials/flash', ['flash' => $flash]); ?>

        <form class="row g-2 mb-3" method="get" action="<?= site_url('f18/users') ?>">
            <div class="col-md-6">
                <label class="visually-hidden" for="q">Search users</label>
                <input class="form-control" id="q" name="q" value="<?= html_escape($keyword) ?>" placeholder="Name, email or student ID">
            </div>
            <div class="col-auto"><button class="btn btn-primary" type="submit">Search</button></div>
        </form>

        <div class="table-responsive position-relative">
            <table class="table table-striped align-middle">
                <thead><tr><th>User</th><th>Listings</th><th>Reports</th><th>Warnings</th><th>Account</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <?php $id = (int) $user['id']; ?>
                    <tr>
                        <td>
                            <a href="<?= site_url('f16/user/' . $id) ?>"><?= html_escape($user['full_name']) ?></a>
                            <div class="small text-secondary"><?= html_escape($user['student_id']) ?>, <?= html_escape($user['email']) ?></div>
                        </td>
                        <td><?= (int) $user['listing_count'] ?></td>
                        <td><?= (int) $user['report_count'] ?></td>
                        <td><?= (int) $user['warning_count'] ?></td>
                        <td>
                            <?= html_escape(ucfirst($user['account_status'])) ?>
                            <?php if ($user['account_status'] === 'suspended'): ?><div class="small text-secondary">until <?= html_escape(date('d M Y', strtotime($user['suspended_until']))) ?></div><?php endif; ?>
                        </td>
                        <td>
                            <?php if ($user['role'] === 'admin'): ?>
                                <span class="text-secondary">Administrator</span>
                            <?php else: ?>
                                <form class="d-flex flex-wrap gap-1" method="post" action="<?= site_url('f18/users/' . $id) ?>">
                                    <input type="hidden" name="_csrf" value="<?= html_escape($csrfToken) ?>">
                                    <label class="visually-hidden" for="decision_<?= $id ?>">Action</label>
                                    <select class="form-select form-select-sm w-auto" id="decision_<?= $id ?>" name="decision" required>
                                        <option value="">Choose</option>
                                        <option value="warn">Warn</option>
                                        <option value="suspend">Suspend</option>
                                        <option value="ban">Ban</option>
                                        <?php if ($user['account_status'] !== 'active'): ?><option value="reinstate">Reinstate</option><?php endif; ?>
                                    </select>
                                    <div><?php $this->load->view('admin/_days', ['days' => $days, 'id' => 'user_' . $id]); ?></div>
                                    <label class="visually-hidden" for="note_<?= $id ?>">Note</label>
                                    <input class="form-control form-control-sm w-auto" id="note_<?= $id ?>" name="note" maxlength="150" placeholder="Reason (optional)">
                                    <button class="btn btn-sm btn-primary" type="submit">Apply</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
