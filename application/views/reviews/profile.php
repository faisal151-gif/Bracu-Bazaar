<?php if ($user === null): ?>
    <div class="alert alert-warning">Student not found.</div>
<?php else: ?>
    <section class="card feature-card shadow-sm">
        <div class="card-body">
            <h1 class="h3 brand-accent"><?= html_escape($user['full_name']) ?></h1>
            <p class="text-secondary"><?= html_escape($user['department']) ?></p>
            <?php $this->load->view('reviews/_summary', ['reputation' => $reputation]); ?>
            <h2 class="h5">Reviews</h2>
            <?php $this->load->view('reviews/_list', ['reviews' => $received, 'prefix' => 'From', 'empty' => 'No reviews yet.']); ?>
            <?php if ($currentUserId > 0 && $currentUserId !== (int) $user['id']): ?>
                <a class="btn btn-link text-danger px-0 mt-3" href="<?= site_url('f17?user_id=' . (int) $user['id']) ?>">Report this student</a>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
