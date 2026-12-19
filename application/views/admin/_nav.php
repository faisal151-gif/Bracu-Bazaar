<?php // Needs: $active ?>
<ul class="nav nav-tabs mb-3">
    <?php foreach (['f18' => 'Reports', 'f18/listings' => 'Listings', 'f18/users' => 'Users', 'f18/settings' => 'Categories & spots', 'f18/logs' => 'Audit log', 'f18/data' => 'Raw data'] as $path => $label): ?>
        <li class="nav-item"><a class="nav-link <?= $active === $path ? 'active fw-semibold' : '' ?>" href="<?= site_url($path) ?>"><?= html_escape($label) ?></a></li>
    <?php endforeach; ?>
</ul>
