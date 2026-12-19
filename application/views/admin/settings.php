<section class="card feature-card shadow-sm">
    <div class="card-body">
        <h1 class="h3 brand-accent">F18: Categories &amp; Meetup Spots</h1>
        <?php $this->load->view('admin/_nav', ['active' => 'f18/settings']); ?>
        <?php $this->load->view('partials/flash', ['flash' => $flash]); ?>
        <p class="text-secondary">Entries that are switched off stay on old records but cannot be chosen for new ones.</p>

        <div class="row g-4">
            <?php foreach ($lists as $key => [$heading, $entries]): ?>
                <div class="col-lg-6">
                    <h2 class="h5"><?= html_escape($heading) ?></h2>
                    <ul class="list-group mb-3">
                        <?php foreach ($entries as $entry): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span class="<?= $entry['is_active'] ? '' : 'text-secondary text-decoration-line-through' ?>"><?= html_escape($entry['name']) ?></span>
                                <form method="post" action="<?= site_url("f18/settings/{$key}/{$entry['id']}/toggle") ?>">
                                    <input type="hidden" name="_csrf" value="<?= html_escape($csrfToken) ?>">
                                    <button class="btn btn-sm btn-outline-secondary" type="submit"><?= $entry['is_active'] ? 'Switch off' : 'Switch on' ?></button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <form class="d-flex gap-2" method="post" action="<?= site_url("f18/settings/{$key}/add") ?>">
                        <input type="hidden" name="_csrf" value="<?= html_escape($csrfToken) ?>">
                        <label class="visually-hidden" for="name_<?= $key ?>">New entry</label>
                        <input class="form-control" id="name_<?= $key ?>" name="name" maxlength="<?= Site_list_model::LISTS[$key] ?>" placeholder="New entry" required>
                        <button class="btn btn-primary" type="submit">Add</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
