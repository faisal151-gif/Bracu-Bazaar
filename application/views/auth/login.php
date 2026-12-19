<section class="auth-layout auth-layout-login" aria-labelledby="auth-title">
    <aside class="auth-aside">
        <div class="auth-aside-top">
            <span class="auth-kicker">BRAC University · Community marketplace</span>
            <span class="auth-aside-rule" aria-hidden="true"></span>
        </div>
        <div class="auth-aside-copy">
            <p class="auth-eyebrow">Good finds. Familiar faces.</p>
            <h1>Campus things,<br>in good hands.</h1>
            <p class="auth-aside-description">Buy, sell, lend, swap, or pass something on. Your campus community is right here.</p>
        </div>
        <div class="auth-aside-bottom">
            <span class="auth-aside-index">01 <span aria-hidden="true">/</span> 20</span>
            <span>Made for the BRACU community</span>
        </div>
    </aside>

    <div class="auth-panel">
        <div class="auth-form-wrap">
            <p class="auth-eyebrow">Your campus marketplace</p>
            <h2 id="auth-title">Welcome back.</h2>
            <p class="auth-intro">Sign in with your student account to pick up where you left off.</p>

            <?php if ($error): ?>
                <div class="auth-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="post" action="<?= site_url('login') ?>" class="auth-form">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="auth-field">
                    <label for="email">University email</label>
                    <input class="form-control" id="email" name="email" type="email" placeholder="name@bracu.ac.bd" required autocomplete="username">
                </div>
                <div class="auth-field">
                    <label for="password">Password</label>
                    <input class="form-control" id="password" name="password" type="password" placeholder="Enter your password" required autocomplete="current-password">
                </div>
                <button class="auth-submit" type="submit">Sign in <span aria-hidden="true">&rarr;</span></button>
            </form>

            <p class="auth-switch">New to the marketplace? <a href="<?= site_url('register') ?>">Create your account</a></p>
            <p class="auth-note"><span aria-hidden="true">◆</span> For current BRAC University students</p>
        </div>
    </div>
</section>
