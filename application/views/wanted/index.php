<?php
$h = static function ($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};
$statusBadge = static function (string $status): string {
    $map = [
        'open' => 'bg-primary',
        'fulfilled' => 'bg-success',
        'closed' => 'bg-secondary',
    ];
    return $map[$status] ?? 'bg-secondary';
};
$fmtTime = static function (?string $ts): string {
    if (!$ts) {
        return '-';
    }
    $t = strtotime($ts);
    return $t ? date('d M Y, h:i A', $t) : $ts;
};
?>
<style>
.f9-card { border: 1px solid #c9d5e8; background: #fff; border-radius: .375rem; padding: 1rem; height: 100%; display: flex; flex-direction: column; justify-content: space-between; }
.f9-budget { display: inline-block; background: #eef7ee; color: #198754; border: 1px solid #c3e6cb; font-weight: 600; padding: .2rem .55rem; border-radius: .25rem; font-size: .84rem; }
</style>

<section class="card feature-card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
            <div>
                <h1 class="h3 brand-accent mb-1">F9: Wanted Item Board</h1>
                <p class="text-secondary mb-0">Can't find a textbook, lab material, or calculator? Post a request for BRACU peers to respond with matching listings.</p>
            </div>
            <?php if ($uid > 0): ?>
                <button
                    class="btn btn-primary"
                    type="button"
                    onclick="var el=document.getElementById('postWantedForm'); el.style.display=(el.style.display==='none'?'block':'none');"
                >
                    + Post a Wanted Request
                </button>
            <?php else: ?>
                <a class="btn btn-outline-primary" href="<?= site_url('login') ?>">Sign in to post a request</a>
            <?php endif; ?>
        </div>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>

        <!-- Collapsible Post Wanted Request Form -->
        <?php if ($uid > 0): ?>
            <div id="postWantedForm" class="card border-primary mb-4" style="display: none;">
                <div class="card-body">
                    <h2 class="h5 brand-accent">Post a Wanted Item Request</h2>
                    <form method="post" action="<?= site_url('f9/create') ?>" class="row g-3">
                        <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">

                        <div class="col-md-8">
                            <label class="form-label" for="w_title">What item are you looking for? (Title)</label>
                            <input class="form-control" type="text" id="w_title" name="title" maxlength="150" placeholder="e.g. Discrete Mathematics and Its Applications 7th Ed" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label" for="w_category">Category</label>
                            <select class="form-select" id="w_category" name="category" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $h($cat) ?>"><?= $h($cat) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label" for="w_course_code">Linked BRACU Course (Optional)</label>
                            <select class="form-select" id="w_course_code" name="course_code">
                                <option value="">No course</option>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?= $h($c['code']) ?>"><?= $h($c['code'] . ' - ' . $c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label" for="w_max_budget">Maximum Budget (Tk — 0 if negotiable)</label>
                            <input class="form-control" type="number" id="w_max_budget" name="max_budget" value="0" min="0" step="0.01">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label" for="w_needed_by">Needed By Date (Optional)</label>
                            <input class="form-control" type="date" id="w_needed_by" name="needed_by" min="<?= $h(date('Y-m-d')) ?>">
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="w_description">Additional Notes (condition, edition, urgency)</label>
                            <textarea class="form-control" id="w_description" name="description" rows="3" placeholder="e.g. Prefer clean pages with minimal pencil marks. Can meet anywhere on campus."></textarea>
                        </div>

                        <div class="col-12">
                            <button type="submit" class="btn btn-success">Submit Request to Board</button>
                            <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('postWantedForm').style.display='none';">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- Tabs: Browse Wanted Board vs My Wanted Requests -->
        <ul class="nav nav-tabs mb-3">
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'board' ? 'active fw-semibold' : '' ?>" href="<?= site_url('f9?tab=board') ?>">
                    Browse Wanted Board <span class="badge bg-secondary ms-1"><?= count($openRequests) ?></span>
                </a>
            </li>
            <?php if ($uid > 0): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $tab === 'my_requests' ? 'active fw-semibold' : '' ?>" href="<?= site_url('f9?tab=my_requests') ?>">
                        My Wanted Requests <span class="badge bg-secondary ms-1"><?= count($myRequests) ?></span>
                    </a>
                </li>
            <?php endif; ?>
        </ul>

        <?php if ($tab === 'board'): ?>
            <!-- Filter Bar -->
            <form method="get" action="<?= site_url('f9') ?>" class="row g-2 align-items-end bg-light border rounded p-3 mb-4">
                <input type="hidden" name="tab" value="board">
                <div class="col-md-5">
                    <label class="form-label small mb-1" for="f9_k">Search Keyword</label>
                    <input class="form-control form-control-sm" type="text" id="f9_k" name="k" value="<?= $h($keyword) ?>" placeholder="Book name, calculator, notes...">
                </div>
                <div class="col-sm-6 col-md-3">
                    <label class="form-label small mb-1" for="f9_cat">Category</label>
                    <select class="form-select form-select-sm" id="f9_cat" name="cat">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $h($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= $h($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-6 col-md-2">
                    <label class="form-label small mb-1" for="f9_course">Course Code</label>
                    <input class="form-control form-control-sm" type="text" id="f9_course" name="course" value="<?= $h($course) ?>" placeholder="e.g. CSE370">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                    <?php if ($keyword !== '' || $category !== '' || $course !== ''): ?>
                        <a class="btn btn-outline-secondary btn-sm" href="<?= site_url('f9') ?>">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if (empty($openRequests)): ?>
                <p class="text-secondary mb-0">
                    No open wanted requests matched your filters.
                    <?php if ($keyword !== '' || $category !== '' || $course !== ''): ?>
                        <a href="<?= site_url('f9') ?>">View all open requests</a>
                    <?php endif; ?>
                </p>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($openRequests as $w): ?>
                        <?php
                        $isMine = ($uid > 0 && (int)$w['user_id'] === $uid);
                        $neededTs = !empty($w['needed_by']) ? strtotime((string)$w['needed_by']) : false;
                        ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="f9-card shadow-sm">
                                <div>
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <h2 class="h6 brand-accent mb-0"><?= $h($w['title']) ?></h2>
                                        <span class="badge bg-primary">OPEN</span>
                                    </div>
                                    <div class="small text-secondary mb-2">
                                        <strong><?= $h($w['category']) ?></strong>
                                        <?php if (!empty($w['course_code'])): ?>
                                            &bull; Course: <a href="<?= site_url('f2?course=' . (urlencode((string)$w['course_code']))) ?>" class="fw-semibold"><?= $h($w['course_code']) ?></a>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($w['description'])): ?>
                                        <p class="small text-dark mb-2"><?= nl2br($h($w['description'])) ?></p>
                                    <?php endif; ?>
                                </div>

                                <div class="border-top pt-2 mt-2">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-2">
                                        <span class="f9-budget">
                                            <?= (float)$w['max_budget'] > 0
                                                ? 'Budget: up to Tk ' . number_format((float)$w['max_budget'], 0)
                                                : 'Budget: Negotiable' ?>
                                        </span>
                                        <?php if ($neededTs): ?>
                                            <span class="small text-danger">Needed by <?= $h(date('d M Y', $neededTs)) ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="small text-secondary mb-2">
                                        Requested by: <strong><?= $h($w['requester_name']) ?></strong> (<?= $h($w['requester_dept']) ?>)
                                    </div>

                                    <?php if ($isMine): ?>
                                        <div class="small text-secondary">
                                            Your request &bull; <a href="<?= site_url('f9?tab=my_requests') ?>"><?= (int)$w['response_count'] ?> peer response(s)</a>
                                        </div>
                                    <?php elseif ($uid === 0): ?>
                                        <a class="btn btn-sm btn-outline-primary" href="<?= site_url('login') ?>">Sign in to respond</a>
                                    <?php elseif (!empty($myItems)): ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-success"
                                            onclick="var el=document.getElementById('respond_box_<?= (int)$w['id'] ?>'); el.style.display=(el.style.display==='none'?'block':'none');"
                                        >
                                            &#128161; I Have This Item!
                                        </button>

                                        <div id="respond_box_<?= (int)$w['id'] ?>" class="bg-light border rounded p-2 mt-2" style="display: none;">
                                            <form method="post" action="<?= site_url('f9/' . ((int)$w['id']) . '/respond') ?>">
                                                <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                                                <label class="form-label small mb-1">Select Your Matching Listing</label>
                                                <select class="form-select form-select-sm mb-2" name="item_id" required>
                                                    <?php foreach ($myItems as $mi): ?>
                                                        <option value="<?= (int)$mi['id'] ?>">
                                                            <?= $h($mi['title']) ?> (<?= $mi['listing_type'] === 'sell' ? 'Tk ' . number_format((float)$mi['price'], 0) : ucfirst((string)$mi['listing_type']) ?>)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <input class="form-control form-control-sm mb-2" type="text" name="message" maxlength="255" placeholder="Note (e.g. Clean copy, can meet at UB2)">
                                                <div class="d-flex gap-2">
                                                    <button type="submit" class="btn btn-success btn-sm">Send Response</button>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('respond_box_<?= (int)$w['id'] ?>').style.display='none';">Cancel</button>
                                                </div>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span class="small text-secondary">To respond, <a href="<?= site_url('f1/create') ?>">post an available listing</a> first.</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <!-- My Wanted Requests Tab -->
            <?php if (empty($myRequests)): ?>
                <p class="text-secondary mb-0">You have not posted any wanted item requests yet.</p>
            <?php else: ?>
                <?php foreach ($myRequests as $mw): ?>
                    <?php $responses = $mw['responses'] ?? []; ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 pb-2 mb-2 border-bottom">
                                <div>
                                    <h2 class="h5 brand-accent mb-1"><?= $h($mw['title']) ?></h2>
                                    <div class="small text-secondary">
                                        Category: <strong><?= $h($mw['category']) ?></strong>
                                        <?php if (!empty($mw['course_code'])): ?>
                                            &bull; Course: <strong><?= $h($mw['course_code']) ?></strong>
                                        <?php endif; ?>
                                        &bull; Budget: <strong><?= (float)$mw['max_budget'] > 0 ? 'Tk ' . number_format((float)$mw['max_budget'], 0) : 'Negotiable' ?></strong>
                                        &bull; Posted: <?= $h($fmtTime($mw['created_at'] ?? null)) ?>
                                    </div>
                                </div>
                                <span class="badge <?= $statusBadge((string)$mw['status']) ?>">
                                    <?= $h(strtoupper((string)$mw['status'])) ?>
                                </span>
                            </div>

                            <?php if (!empty($mw['description'])): ?>
                                <p class="small mb-3"><?= nl2br($h($mw['description'])) ?></p>
                            <?php endif; ?>

                            <h3 class="h6">Peer Responses (<?= count($responses) ?> received)</h3>
                            <?php if (empty($responses)): ?>
                                <p class="small text-secondary">No peers have responded yet.</p>
                            <?php else: ?>
                                <div class="table-responsive mb-3">
                                    <table class="table table-sm table-striped align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th>Student</th>
                                                <th>Offered Item</th>
                                                <th>Price</th>
                                                <th>Message</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($responses as $rp): ?>
                                                <tr>
                                                    <td><strong><?= $h($rp['responder_name']) ?></strong> <span class="small text-secondary">(<?= $h($rp['responder_dept']) ?>)</span></td>
                                                    <td><a href="<?= site_url('f1/' . ((int)$rp['item_id'])) ?>" class="fw-semibold"><?= $h($rp['item_title']) ?></a></td>
                                                    <td>
                                                        <?= $rp['listing_type'] === 'sell'
                                                            ? 'Tk ' . number_format((float)$rp['item_price'], 2)
                                                            : $h(ucfirst((string)$rp['listing_type'])) ?>
                                                    </td>
                                                    <td><?= !empty($rp['message']) ? $h($rp['message']) : '-' ?></td>
                                                    <td class="d-flex flex-wrap gap-1">
                                                        <a class="btn btn-sm btn-outline-primary" href="<?= site_url('f7?item_id=' . ((int)$rp['item_id'])) ?>">&#128172; Chat</a>
                                                        <?php if ($rp['listing_type'] === 'sell' && $rp['item_status'] === 'available'): ?>
                                                            <a class="btn btn-sm btn-success" href="<?= site_url('f6?action=new&amp;item_id=' . ((int)$rp['item_id'])) ?>">&#128176; Offer</a>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>

                            <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                                <?php if ($mw['status'] === 'open'): ?>
                                    <form method="post" action="<?= site_url('f9/' . ((int)$mw['id']) . '/status') ?>">
                                        <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                                        <input type="hidden" name="status" value="fulfilled">
                                        <button type="submit" class="btn btn-success btn-sm">Mark Fulfilled</button>
                                    </form>
                                    <form method="post" action="<?= site_url('f9/' . ((int)$mw['id']) . '/status') ?>">
                                        <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                                        <input type="hidden" name="status" value="closed">
                                        <button type="submit" class="btn btn-outline-secondary btn-sm">Close Request</button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="<?= site_url('f9/' . ((int)$mw['id']) . '/status') ?>">
                                        <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                                        <input type="hidden" name="status" value="open">
                                        <button type="submit" class="btn btn-outline-primary btn-sm">Reopen Request</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
