<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<?php if (empty($report)): ?>
    <div class="alert alert-warning">Lost &amp; Found report not found.</div>
<?php else: ?>
    <section class="card feature-card shadow-sm">
        <div class="card-body">
            <h1 class="h3 brand-accent"><?= htmlspecialchars($report['title'], ENT_QUOTES, 'UTF-8') ?></h1>
            <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php if (!empty($flash)): ?><div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <p><strong>Type:</strong> <?= htmlspecialchars(ucfirst($report['report_type']), ENT_QUOTES, 'UTF-8') ?></p>
            <p><strong>Location:</strong> <?= htmlspecialchars($report['location'], ENT_QUOTES, 'UTF-8') ?></p>
            <p><strong>Date:</strong> <?= htmlspecialchars((string)($report['event_date'] ?? 'Not specified'), ENT_QUOTES, 'UTF-8') ?></p>
            <p><strong>Status:</strong> <?= htmlspecialchars($report['status'], ENT_QUOTES, 'UTF-8') ?></p>
            <p><strong>Reported by:</strong> <?= htmlspecialchars($report['reporter_name'], ENT_QUOTES, 'UTF-8') ?></p>
            <p><?= nl2br(htmlspecialchars((string)($report['description'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></p>
            <?php if (!empty($report['image'])): ?><img class="img-fluid rounded mb-3" src="<?= htmlspecialchars($report['image'], ENT_QUOTES, 'UTF-8') ?>" alt="Reported item"><?php endif; ?>
            <?php if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$report['user_id']): ?>
                <?php if ($report['status'] === 'open' && !empty($matchCandidates)): ?>
                    <hr><h2 class="h5">Propose a possible match</h2>
                    <form method="post" action="<?= site_url('f11/' . ((int)$report['id']) . '/match') ?>">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="input-group">
                            <select class="form-select" name="target_report_id" required>
                                <option value="">Select a matching report</option>
                                <?php foreach ($matchCandidates as $candidate): ?>
                                    <option value="<?= (int)$candidate['id'] ?>"><?= htmlspecialchars(ucfirst($candidate['report_type']) . ': ' . $candidate['title'] . ' — ' . $candidate['location'] . ' (' . $candidate['reporter_name'] . ')', ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-outline-primary" type="submit">Propose match</button>
                        </div>
                    </form>
                <?php endif; ?>
                <?php if (!empty($incomingMatches)): ?>
                    <hr><h2 class="h5">Match proposals to your report</h2>
                    <?php foreach ($incomingMatches as $match): ?>
                        <div class="border rounded p-3 mb-2">
                            <p class="mb-2"><?= htmlspecialchars($match['proposer_name'] . ' says this may match ' . $match['source_type'] . ' report "' . $match['source_title'] . '" at ' . $match['source_location'] . '.', ENT_QUOTES, 'UTF-8') ?></p>
                            <form method="post" action="<?= site_url('f11/match/' . ((int)$match['match_id']) . '/respond') ?>" class="d-flex gap-2">
                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <button class="btn btn-success" name="decision" value="accept" type="submit">Confirm match</button>
                                <button class="btn btn-outline-secondary" name="decision" value="decline" type="submit">Decline</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php if (!empty($outgoingMatches)): ?>
                    <hr><h2 class="h5">Pending match proposals</h2>
                    <ul><?php foreach ($outgoingMatches as $match): ?><li>Waiting for <?= htmlspecialchars($match['receiver_name'], ENT_QUOTES, 'UTF-8') ?> to confirm <?= htmlspecialchars($match['target_type'] . ' report "' . $match['target_title'] . '"', ENT_QUOTES, 'UTF-8') ?>.</li><?php endforeach; ?></ul>
                <?php endif; ?>
            <?php endif; ?>
            <?php if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$report['user_id']
                && $report['status'] === 'open' && empty($incomingMatches) && empty($outgoingMatches)): ?>
                <hr>
                <h2 class="h5">Update your report</h2>
                <form method="post" action="<?= site_url('f11/' . ((int)$report['id']) . '/update') ?>">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="report_type">Type</label><select class="form-select" id="report_type" name="report_type"><option value="lost" <?= $report['report_type'] === 'lost' ? 'selected' : '' ?>>Lost</option><option value="found" <?= $report['report_type'] === 'found' ? 'selected' : '' ?>>Found</option></select></div>
                        <div class="col-12"><label class="form-label" for="title">Item name</label><input class="form-control" id="title" name="title" value="<?= htmlspecialchars($report['title'], ENT_QUOTES, 'UTF-8') ?>" required></div>
                        <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3"><?= htmlspecialchars((string)($report['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea></div>
                        <div class="col-md-6"><label class="form-label" for="location">Campus location</label><input class="form-control" id="location" name="location" value="<?= htmlspecialchars($report['location'], ENT_QUOTES, 'UTF-8') ?>" required></div>
                        <div class="col-md-6"><label class="form-label" for="event_date">Date</label><input class="form-control" type="date" id="event_date" name="event_date" value="<?= htmlspecialchars((string)($report['event_date'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
                        <div class="col-12"><label class="form-label" for="image">Image URL</label><input class="form-control" type="url" id="image" name="image" value="<?= htmlspecialchars((string)($report['image'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
                    </div>
                    <button class="btn btn-primary mt-3" type="submit">Save changes</button>
                </form>
                <form method="post" action="<?= site_url('f11/' . ((int)$report['id']) . '/delete') ?>" class="mt-2" onsubmit="return confirm('Delete this report?');"><input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-danger" type="submit">Delete report</button></form>
            <?php endif; ?>
            <a class="btn btn-outline-secondary mt-3" href="<?= site_url('f11') ?>">Back to reports</a>
        </div>
    </section>
<?php endif; ?>
