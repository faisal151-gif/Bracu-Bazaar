<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<section class="card feature-card shadow-sm mx-auto" style="max-width: 48rem;"><div class="card-body">
    <h1 class="h3 brand-accent">Create a Campus Sale Event</h1>
    <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <form method="post" action="<?= site_url('f15/create') ?>">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <div class="mb-3"><label class="form-label" for="title">Event name</label><input class="form-control" id="title" name="title" maxlength="150" value="<?= htmlspecialchars((string)($form['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required></div>
        <div class="mb-3"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="4"><?= htmlspecialchars((string)($form['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea></div>
        <div class="mb-3"><label class="form-label" for="location">Campus location</label><input class="form-control" id="location" name="location" maxlength="150" value="<?= htmlspecialchars((string)($form['location'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required></div>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="starts_at">Starts at</label><input class="form-control" type="datetime-local" id="starts_at" name="starts_at" value="<?= htmlspecialchars((string)($form['starts_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="ends_at">Ends at</label><input class="form-control" type="datetime-local" id="ends_at" name="ends_at" value="<?= htmlspecialchars((string)($form['ends_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required></div>
        </div>
        <button class="btn btn-primary mt-3" type="submit">Schedule event</button>
        <a class="btn btn-outline-secondary mt-3" href="<?= site_url('f15') ?>">Cancel</a>
    </form>
</div></section>
