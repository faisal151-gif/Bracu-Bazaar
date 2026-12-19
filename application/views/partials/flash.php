<?php if (!empty($flash)): ?>
    <div class="alert alert-<?= html_escape($flash['type']) ?>" role="status"><?= html_escape($flash['message']) ?></div>
<?php endif; ?>
