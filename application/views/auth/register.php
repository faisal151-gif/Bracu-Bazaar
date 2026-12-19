<section class="auth-layout auth-layout-register" aria-labelledby="auth-title">
    <aside class="auth-aside">
        <div class="auth-aside-top">
            <span class="auth-kicker">BRAC University · Community marketplace</span>
            <span class="auth-aside-rule" aria-hidden="true"></span>
        </div>
        <div class="auth-aside-copy">
            <p class="auth-eyebrow">A little more circular.</p>
            <h1>Find it here.<br>Pass it on.</h1>
            <p class="auth-aside-description">The books, useful things, and good deals you need—shared by people on your campus.</p>
        </div>
        <div class="auth-aside-bottom">
            <span class="auth-aside-index">02 <span aria-hidden="true">/</span> 20</span>
            <span>Made for the BRACU community</span>
        </div>
    </aside>

    <div class="auth-panel">
        <div class="auth-form-wrap auth-form-wrap-register">
            <p class="auth-eyebrow">Join the community</p>
            <h2 id="auth-title">Create your account.</h2>
            <p class="auth-intro">A few details to get your campus marketplace started.</p>

            <?php if (!empty($error)): ?>
                <div class="auth-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="post" action="<?= site_url('register') ?>" class="auth-form">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="auth-fields-grid">
                    <div class="auth-field">
                        <label for="full_name">Full name</label>
                        <input class="form-control" id="full_name" name="full_name" maxlength="100" placeholder="As shown on your student ID" value="<?= htmlspecialchars($registrationData['full_name'], ENT_QUOTES, 'UTF-8') ?>" required autocomplete="name">
                    </div>
                    <div class="auth-field">
                        <label for="student_id">Student ID</label>
                        <input class="form-control" id="student_id" name="student_id" maxlength="20" placeholder="Your BRACU ID" value="<?= htmlspecialchars($registrationData['student_id'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="auth-field">
                        <label for="department">Department</label>
                        <input class="form-control" id="department" name="department" maxlength="100" placeholder="e.g. Computer Science" value="<?= htmlspecialchars($registrationData['department'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="auth-field">
                        <label for="email">University email</label>
                        <input class="form-control" type="email" id="email" name="email" maxlength="100" placeholder="name@bracu.ac.bd" value="<?= htmlspecialchars($registrationData['email'], ENT_QUOTES, 'UTF-8') ?>" required autocomplete="email">
                    </div>
                    <div class="auth-field">
                        <label for="phone">Phone number</label>
                        <input class="form-control" id="phone" name="phone" maxlength="15" placeholder="Your contact number" value="<?= htmlspecialchars($registrationData['phone'], ENT_QUOTES, 'UTF-8') ?>" required autocomplete="tel">
                    </div>
                    <div class="auth-field">
                        <label for="address">Address</label>
                        <input class="form-control" id="address" name="address" maxlength="255" placeholder="Area or neighborhood" value="<?= htmlspecialchars($registrationData['address'], ENT_QUOTES, 'UTF-8') ?>" required autocomplete="street-address">
                    </div>
                    <div class="auth-field">
                        <label for="password">Password</label>
                        <input class="form-control" type="password" id="password" name="password" minlength="8" placeholder="At least 8 characters" required autocomplete="new-password">
                    </div>
                    <div class="auth-field">
                        <label for="password_confirmation">Confirm password</label>
                        <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" minlength="8" placeholder="Enter it once more" required autocomplete="new-password">
                    </div>
                </div>
                <button class="auth-submit" type="submit">Create account <span aria-hidden="true">&rarr;</span></button>
            </form>

            <p class="auth-switch">Already have an account? <a href="<?= site_url('login') ?>">Sign in</a></p>
            <p class="auth-note"><span aria-hidden="true">◆</span> Your details stay within the BRACU community</p>
        </div>
    </div>
</section>
