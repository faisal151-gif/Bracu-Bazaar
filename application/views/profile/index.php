<?php
$h = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$nameParts = preg_split('/\s+/', trim((string)($profile['full_name'] ?? 'U')));
$initials = strtoupper(substr($nameParts[0] ?? 'U', 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
$memberSince = !empty($profile['created_at']) ? date('F j, Y', strtotime((string)$profile['created_at'])) : '—';
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm profile-card">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-4 mb-4 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <div class="profile-avatar-lg" aria-hidden="true"><?= $h($initials) ?></div>
                        <div>
                            <h1 class="h3 mb-1"><?= $h($profile['full_name']) ?></h1>
                            <div class="d-flex align-items-center gap-2 text-muted small">
                                <span class="badge bg-primary text-capitalize"><?= $h($profile['role'] ?? 'student') ?></span>
                                <span>ID: <?= $h($profile['student_id']) ?></span>
                            </div>
                        </div>
                    </div>
                    <a href="<?= site_url('profile/edit') ?>" class="btn btn-primary">
                        Edit profile
                    </a>
                </div>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success" role="alert"><?= $h($success) ?></div>
                <?php endif; ?>

                <h2 class="h6 text-uppercase text-muted mb-3">Profile Information</h2>
                <div class="profile-info-grid">
                    <div class="profile-info-item">
                        <span class="profile-info-label">Full name</span>
                        <span class="profile-info-value"><?= $h($profile['full_name']) ?></span>
                    </div>
                    <div class="profile-info-item">
                        <span class="profile-info-label">Student ID</span>
                        <span class="profile-info-value"><?= $h($profile['student_id']) ?></span>
                    </div>
                    <div class="profile-info-item">
                        <span class="profile-info-label">Department</span>
                        <span class="profile-info-value"><?= $h($profile['department']) ?></span>
                    </div>
                    <div class="profile-info-item">
                        <span class="profile-info-label">University email</span>
                        <span class="profile-info-value"><?= $h($profile['email']) ?></span>
                    </div>
                    <div class="profile-info-item">
                        <span class="profile-info-label">Phone number</span>
                        <span class="profile-info-value"><?= $h($profile['phone']) ?></span>
                    </div>
                    <div class="profile-info-item">
                        <span class="profile-info-label">Member since</span>
                        <span class="profile-info-value"><?= $h($memberSince) ?></span>
                    </div>
                    <div class="profile-info-item profile-info-wide">
                        <span class="profile-info-label">Address</span>
                        <span class="profile-info-value"><?= $h($profile['address']) ?></span>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
                    <a href="<?= site_url('profile/edit') ?>" class="btn btn-outline-primary">Edit info &amp; password</a>
                    <a href="<?= site_url('') ?>" class="btn btn-outline-secondary">Back to marketplace</a>
                </div>
            </div>
        </div>
    </div>
</div>
