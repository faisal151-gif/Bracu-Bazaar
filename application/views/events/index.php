<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<section class="card feature-card shadow-sm"><div class="card-body">
    <div class="d-flex justify-content-between align-items-center gap-3 mb-3"><div><h1 class="h3 brand-accent">F15: Semester-End Sale Events</h1><p class="mb-0">Discover time-limited campus sale events.</p></div><a class="btn btn-primary" href="<?= site_url('f15/create') ?>">Create event</a></div>
    <?php if (!$events): ?><p class="text-secondary">No sale events have been scheduled.</p><?php else: ?>
        <div class="table-responsive"><table class="table table-striped align-middle">
            <thead><tr><th>Event</th><th>Location</th><th>Starts</th><th>Ends</th><th>Organizer</th><th>Status</th></tr></thead>
            <tbody><?php foreach ($events as $event): ?><tr>
                <td><a href="<?= site_url('f15/' . ((int)$event['id'])) ?>"><?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?></a></td>
                <td><?= htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($event['starts_at'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($event['ends_at'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($event['organizer_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($event['status'], ENT_QUOTES, 'UTF-8') ?></td>
            </tr><?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</div></section>
