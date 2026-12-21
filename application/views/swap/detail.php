<?php // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration ?>
<?php if (empty($swap)): ?>
    <div class="alert alert-warning">Book swap not found.</div>
<?php else: ?>
    <section class="card feature-card shadow-sm"><div class="card-body">
        <h1 class="h3 brand-accent"><?= htmlspecialchars($swap['offered_title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if (!empty($flash)): ?><div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <p><strong>Requested:</strong> <?= htmlspecialchars((string)($swap['requested_title'] ?? 'Open to offers'), ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Offered by:</strong> <?= htmlspecialchars($swap['proposer_name'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php if (!empty($swap['receiver_name'])): ?><p><strong>Other student:</strong> <?= htmlspecialchars($swap['receiver_name'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <p><strong>Status:</strong> <?= htmlspecialchars($swap['status'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Note:</strong> <?= nl2br(htmlspecialchars((string)($swap['note'] ?? 'No note'), ENT_QUOTES, 'UTF-8')) ?></p>

        <?php if ($swap['status'] === 'open' && $swap['requested_item_id'] !== null && $isRequestedOwner): ?>
            <hr><h2 class="h5">Respond to this swap</h2>
            <p>Your book was requested. Accepting reserves both books until you and the proposer confirm the exchange.</p>
            <form method="post" action="<?= site_url('f13/' . ((int)$swap['id']) . '/respond') ?>" class="d-flex gap-2">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <button class="btn btn-success" name="decision" value="accept" type="submit">Accept swap</button>
                <button class="btn btn-outline-secondary" name="decision" value="reject" type="submit">Reject swap</button>
            </form>
        <?php elseif ($swap['status'] === 'open' && $swap['requested_item_id'] === null && !$isProposer && !empty($_SESSION['user_id'])): ?>
            <hr><h2 class="h5">Offer a book</h2>
            <?php if (!empty($responseBooks)): ?>
                <form method="post" action="<?= site_url('f13/' . ((int)$swap['id']) . '/responses') ?>">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <label class="form-label" for="offered_item_id">Choose your available swap book</label>
                    <select class="form-select mb-3" id="offered_item_id" name="offered_item_id" required>
                        <option value="">Select a book</option>
                        <?php foreach ($responseBooks as $book): ?><option value="<?= (int)$book['id'] ?>"><?= htmlspecialchars($book['title'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                    </select>
                    <button class="btn btn-primary" type="submit">Send book offer</button>
                </form>
            <?php else: ?>
                <p>You need an available F1 book listing with type “Swap” to respond.</p>
                <a class="btn btn-outline-primary" href="<?= site_url('f1/create') ?>">Create a swap book listing</a>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($isProposer && $swap['status'] === 'open' && $swap['requested_item_id'] === null): ?>
            <hr><h2 class="h5">Responses</h2>
            <?php if (empty($responses)): ?><p>No students have offered a book yet.</p><?php else: ?>
                <?php foreach ($responses as $response): ?>
                    <div class="border rounded p-3 mb-2">
                        <p><?= htmlspecialchars($response['responder_name'] . ' offers "' . $response['offered_title'] . '".', ENT_QUOTES, 'UTF-8') ?></p>
                        <form method="post" action="<?= site_url('f13/' . ((int)$swap['id']) . '/responses/' . ((int)$response['id'])) ?>" class="d-flex gap-2">
                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button class="btn btn-success" name="decision" value="accept" type="submit">Accept book offer</button>
                            <button class="btn btn-outline-secondary" name="decision" value="reject" type="submit">Reject book offer</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($swap['status'] === 'accepted' && ($isProposer || (int)$swap['receiver_id'] === (int)($_SESSION['user_id'] ?? 0))): ?>
            <hr><h2 class="h5">Confirm the exchange</h2>
            <p>Each student must confirm they completed the handover. The books will then move to their new owners.</p>
            <ul>
                <li><?= htmlspecialchars($swap['proposer_name'], ENT_QUOTES, 'UTF-8') ?>: <?= $swap['proposer_confirmed_at'] ? 'confirmed' : 'waiting' ?></li>
                <li><?= htmlspecialchars($swap['receiver_name'], ENT_QUOTES, 'UTF-8') ?>: <?= $swap['receiver_confirmed_at'] ? 'confirmed' : 'waiting' ?></li>
            </ul>
            <?php if (($isProposer && !$swap['proposer_confirmed_at']) || ((int)$swap['receiver_id'] === (int)($_SESSION['user_id'] ?? 0) && !$swap['receiver_confirmed_at'])): ?>
                <form method="post" action="<?= site_url('f13/' . ((int)$swap['id']) . '/complete') ?>">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="btn btn-primary" type="submit">Confirm book exchange completed</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($isProposer && $swap['status'] === 'open'): ?>
            <hr><h2 class="h5">Manage your swap offer</h2>
            <form method="post" action="<?= site_url('f13/' . ((int)$swap['id']) . '/update') ?>">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3"><label class="form-label" for="note">Note</label><textarea class="form-control" id="note" name="note" rows="3" maxlength="255"><?= htmlspecialchars((string)($swap['note'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea></div>
                <button class="btn btn-primary" type="submit">Save note</button>
            </form>
            <form method="post" action="<?= site_url('f13/' . ((int)$swap['id']) . '/delete') ?>" class="mt-2" onsubmit="return confirm('Delete this open swap offer?');"><input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-outline-danger" type="submit">Delete open offer</button></form>
        <?php endif; ?>
        <a class="btn btn-outline-secondary mt-3" href="<?= site_url('f13') ?>">Back to swaps</a>
    </div></section>
<?php endif; ?>
