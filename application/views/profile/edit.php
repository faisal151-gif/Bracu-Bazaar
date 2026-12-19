<?php
$h = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm profile-card">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-4 border-bottom">
                    <div>
                        <h1 class="h3 mb-1">Edit Profile</h1>
                        <p class="text-muted small mb-0">Update your account details or change your password below.</p>
                    </div>
                    <a href="<?= site_url('profile') ?>" class="btn btn-outline-secondary btn-sm">Back to profile</a>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" role="alert"><?= $h($error) ?></div>
                <?php endif; ?>

                <form method="post" action="<?= site_url('profile/edit') ?>" novalidate>
                    <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">

                    <h2 class="h6 text-uppercase text-muted mb-3">Personal Details</h2>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="full_name" class="form-label">Full name</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" maxlength="100" value="<?= $h($formData['full_name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="student_id" class="form-label">Student ID</label>
                            <input type="text" class="form-control" id="student_id" name="student_id" maxlength="20" value="<?= $h($formData['student_id']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="department" class="form-label">Department</label>
                            <input type="text" class="form-control" id="department" name="department" maxlength="100" value="<?= $h($formData['department']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">University email</label>
                            <input type="email" class="form-control" id="email" name="email" maxlength="100" value="<?= $h($formData['email']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone number</label>
                            <input type="text" class="form-control" id="phone" name="phone" maxlength="15" value="<?= $h($formData['phone']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="address" class="form-label">Address</label>
                            <input type="text" class="form-control" id="address" name="address" maxlength="255" value="<?= $h($formData['address']) ?>" required>
                        </div>
                    </div>

                    <h2 class="h6 text-uppercase text-muted mb-1">Change Password <span class="text-lowercase fw-normal">(optional)</span></h2>
                    <p class="text-muted small mb-3">Leave these fields blank if you want to keep your current password.</p>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label for="current_password" class="form-label">Current password</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" autocomplete="current-password">
                        </div>
                        <div class="col-md-4">
                            <label for="new_password" class="form-label">New password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" minlength="8" placeholder="Min. 8 characters" autocomplete="new-password">
                        </div>
                        <div class="col-md-4">
                            <label for="new_password_confirmation" class="form-label">Confirm new password</label>
                            <input type="password" class="form-control" id="new_password_confirmation" name="new_password_confirmation" minlength="8" autocomplete="new-password">
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                        <button type="submit" class="btn btn-primary">Save changes</button>
                        <a href="<?= site_url('profile') ?>" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
