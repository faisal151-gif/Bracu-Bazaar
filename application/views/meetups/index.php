<?php
$h = static function ($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};
$statusBadge = static function (string $status): string {
    $map = [
        'proposed' => 'bg-warning text-dark',
        'confirmed' => 'bg-success',
        'declined' => 'bg-danger',
        'cancelled' => 'bg-secondary',
        'completed' => 'bg-primary',
    ];
    return $map[$status] ?? 'bg-secondary';
};
$showProposePanel = ($proposeItem !== null && $proposeBuyer !== null && $proposeSeller !== null);
?>
<style>
.f8-card { border: 1px solid #ced4da; border-left: 5px solid #003366; background: #fff; border-radius: .375rem; padding: 1rem 1.25rem; margin-bottom: 1rem; }
.f8-card-confirmed { border-left-color: #198754; background: #f6fff8; }
.f8-spot { display: inline-block; background: #e8f0fe; color: #003366; padding: .2rem .55rem; border-radius: .25rem; font-weight: 600; font-size: .85rem; }
</style>

<section class="card feature-card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
            <div>
                <h1 class="h3 brand-accent mb-1">
                    F8: Campus Meetup Scheduler
                    <?php if ($pendingCount > 0): ?>
                        <span class="badge bg-danger fs-6 align-middle ms-1"><?= (int)$pendingCount ?> awaiting confirmation</span>
                    <?php endif; ?>
                </h1>
                <p class="text-secondary mb-0">Arrange safe, on-campus in-person handovers at designated BRAC University spots (cash-on-delivery exchange only).</p>
            </div>
            <?php if (!empty($proposableDeals)): ?>
                <button class="btn btn-primary" type="button" onclick="var el=document.getElementById('proposeMeetupPanel'); el.style.display=(el.style.display==='none'?'block':'none');">
                    + Schedule Campus Meetup
                </button>
            <?php endif; ?>
        </div>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>

        <!-- Propose Campus Meetup Panel -->
        <?php if ($showProposePanel || !empty($proposableDeals)): ?>
            <div id="proposeMeetupPanel" class="card border-primary mb-4" style="display: <?= $showProposePanel ? 'block' : 'none' ?>;">
                <div class="card-body">
                    <h2 class="h5 brand-accent">Propose Campus Meetup</h2>
                    <?php if ($showProposePanel): ?>
                        <p class="mb-3">
                            <strong>Item:</strong> <a href="<?= site_url('f1/' . ((int)$proposeItem['id'])) ?>"><?= $h($proposeItem['title']) ?></a>
                            &bull; <strong>Buyer:</strong> <?= $h($proposeBuyer['full_name']) ?>
                            &bull; <strong>Seller:</strong> <?= $h($proposeSeller['full_name']) ?>
                        </p>
                    <?php endif; ?>

                    <form method="post" action="<?= site_url('f8/propose') ?>" class="row g-3">
                        <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                        <?php if ($showProposePanel): ?>
                            <input type="hidden" name="item_id" value="<?= (int)$proposeItem['id'] ?>">
                            <input type="hidden" name="buyer_id" value="<?= (int)$proposeBuyer['id'] ?>">
                        <?php else: ?>
                            <div class="col-md-12">
                                <label class="form-label" for="deal_pair">Select Listing / Active Deal</label>
                                <select class="form-select" id="deal_pair" name="deal_pair" required>
                                    <?php foreach ($proposableDeals as $deal): ?>
                                        <option value="<?= $h($deal['pair']) ?>"><?= $h($deal['label']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="col-md-6">
                            <label class="form-label" for="meetup_location">Designated BRACU Safe Spot</label>
                            <select class="form-select" id="meetup_location" name="location" required>
                                <?php foreach ($safeLocations as $loc): ?>
                                    <option value="<?= $h($loc) ?>"><?= $h($loc) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label" for="meetup_date">Campus Date</label>
                            <input class="form-control" type="date" id="meetup_date" name="meetup_date" min="<?= $h(date('Y-m-d')) ?>" value="<?= $h(date('Y-m-d')) ?>" required>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label" for="meetup_time">Time</label>
                            <input class="form-control" type="time" id="meetup_time" name="meetup_time" value="13:30" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="meetup_note">Handover Note / Instructions (Optional)</label>
                            <input
                                class="form-control"
                                type="text"
                                id="meetup_note"
                                name="note"
                                maxlength="255"
                                placeholder="e.g. Meet beside the main cafeteria elevators after CSE lecture."
                            >
                        </div>

                        <div class="col-12">
                            <button type="submit" class="btn btn-success">Send Meetup Proposal</button>
                            <?php if ($showProposePanel): ?>
                                <a class="btn btn-outline-secondary" href="<?= site_url('f8') ?>">Cancel</a>
                            <?php else: ?>
                                <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('proposeMeetupPanel').style.display='none';">Cancel</button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- Tabs: Active vs Past Meetups -->
        <ul class="nav nav-tabs mb-3">
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'active' ? 'active fw-semibold' : '' ?>" href="<?= site_url('f8?tab=active') ?>">
                    Upcoming &amp; Active Meetups <span class="badge bg-secondary ms-1"><?= count($activeMeetups) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'past' ? 'active fw-semibold' : '' ?>" href="<?= site_url('f8?tab=past') ?>">
                    Past / Resolved Meetups <span class="badge bg-secondary ms-1"><?= count($pastMeetups) ?></span>
                </a>
            </li>
        </ul>

        <?php $list = ($tab === 'active') ? $activeMeetups : $pastMeetups; ?>
        <?php if (empty($list)): ?>
            <p class="text-secondary mb-0">No <?= $h($tab) ?> campus meetups found.</p>
        <?php else: ?>
            <?php foreach ($list as $m): ?>
                <?php
                $isConfirmed = ($m['status'] === 'confirmed');
                $otherParty = ($uid === (int)$m['buyer_id'])
                    ? $m['seller_name'] . ' (Seller)'
                    : $m['buyer_name'] . ' (Buyer)';
                $needsMyResponse = ($m['status'] === 'proposed') && ((int)$m['proposed_by'] !== $uid);
                $dateTs = strtotime((string)$m['meetup_date']);
                $timeTs = strtotime((string)$m['meetup_time']);
                ?>
                <div class="f8-card <?= $isConfirmed ? 'f8-card-confirmed' : '' ?>">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                        <div>
                            <h2 class="h5 mb-1">
                                <a href="<?= site_url('f1/' . ((int)$m['item_id'])) ?>" class="text-decoration-none brand-accent">
                                    <?= $h($m['item_title']) ?>
                                </a>
                            </h2>
                            <span class="small text-secondary">Handover with: <strong><?= $h($otherParty) ?></strong></span>
                        </div>
                        <span class="badge <?= $statusBadge((string)$m['status']) ?>">
                            <?= $h(strtoupper((string)$m['status'])) ?>
                        </span>
                    </div>

                    <div class="row g-3 my-1 small">
                        <div class="col-sm-6 col-md-4">
                            <div class="text-secondary">Designated Location</div>
                            <span class="f8-spot mt-1">&#128205; <?= $h($m['location']) ?></span>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="text-secondary">Scheduled Date</div>
                            <div class="fw-semibold mt-1">&#128197; <?= $dateTs ? $h(date('l, d M Y', $dateTs)) : $h($m['meetup_date']) ?></div>
                        </div>
                        <div class="col-sm-6 col-md-2">
                            <div class="text-secondary">Scheduled Time</div>
                            <div class="fw-semibold mt-1">&#128338; <?= $timeTs ? $h(date('h:i A', $timeTs)) : $h($m['meetup_time']) ?></div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="text-secondary">Proposed By</div>
                            <div class="fw-semibold mt-1"><?= $h($m['proposer_name']) ?></div>
                        </div>
                    </div>

                    <?php if (!empty($m['note'])): ?>
                        <div class="bg-light border-start border-3 px-3 py-2 mt-2 small" style="border-color: var(--bracu-blue) !important;">
                            <strong>Note:</strong> &ldquo;<?= $h($m['note']) ?>&rdquo;
                        </div>
                    <?php endif; ?>

                    <?php if ($m['status'] === 'proposed'): ?>
                        <?php if ($needsMyResponse): ?>
                            <div class="d-flex flex-wrap gap-2 mt-3">
                                <form method="post" action="<?= site_url('f8/' . ((int)$m['id']) . '/confirm') ?>" onsubmit="return confirm('Confirm this campus meetup?');">
                                    <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                                    <button type="submit" class="btn btn-success btn-sm">&#10004; Confirm Meetup</button>
                                </form>

                                <form method="post" action="<?= site_url('f8/' . ((int)$m['id']) . '/decline') ?>" onsubmit="return confirm('Decline this meetup proposal?');">
                                    <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">&#10008; Decline</button>
                                </form>

                                <button
                                    type="button"
                                    class="btn btn-outline-secondary btn-sm"
                                    onclick="var el=document.getElementById('resched_<?= (int)$m['id'] ?>'); el.style.display=(el.style.display==='none'?'block':'none');"
                                >
                                    Reschedule Time / Place
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 pt-2 border-top">
                                <span class="small text-secondary">Waiting for <strong><?= $h($otherParty) ?></strong> to confirm or reschedule.</span>
                                <div class="d-flex gap-2">
                                    <button
                                        type="button"
                                        class="btn btn-outline-secondary btn-sm"
                                        onclick="var el=document.getElementById('resched_<?= (int)$m['id'] ?>'); el.style.display=(el.style.display==='none'?'block':'none');"
                                    >
                                        Reschedule
                                    </button>
                                    <form method="post" action="<?= site_url('f8/' . ((int)$m['id']) . '/cancel') ?>" onsubmit="return confirm('Cancel this proposal?');">
                                        <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Cancel Proposal</button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($m['status'] === 'confirmed'): ?>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 pt-2 border-top border-success">
                            <span class="text-success fw-semibold small">&#10004; Handover agreed! Meet in person on campus with cash.</span>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-success btn-sm" href="<?= site_url('f10?action=create&amp;item_id=' . ((int)$m['item_id']) . '&amp;buyer_id=' . ((int)$m['buyer_id']) . '&amp;meetup_id=' . ((int)$m['id']) . '&amp;location=' . (urlencode((string)$m['location']))) ?>">
                                    &#129534; Handover Complete &amp; Issue Receipt (F10)
                                </a>
                                <a class="btn btn-outline-primary btn-sm" href="<?= site_url('f7?item_id=' . ((int)$m['item_id']) . '&amp;buyer_id=' . ((int)$m['buyer_id'])) ?>">
                                    &#128172; Chat
                                </a>
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary btn-sm"
                                    onclick="var el=document.getElementById('resched_<?= (int)$m['id'] ?>'); el.style.display=(el.style.display==='none'?'block':'none');"
                                >
                                    Reschedule
                                </button>
                                <form method="post" action="<?= site_url('f8/' . ((int)$m['id']) . '/cancel') ?>" onsubmit="return confirm('Cancel this confirmed meetup?');">
                                    <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Cancel</button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (in_array($m['status'], ['proposed', 'confirmed'], true)): ?>
                        <div id="resched_<?= (int)$m['id'] ?>" class="bg-light border rounded p-3 mt-3" style="display: none;">
                            <form method="post" action="<?= site_url('f8/' . ((int)$m['id']) . '/reschedule') ?>" class="row g-2">
                                <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                                <div class="col-md-5">
                                    <label class="form-label small mb-1">New Campus Safe Spot</label>
                                    <select class="form-select form-select-sm" name="location" required>
                                        <?php foreach ($safeLocations as $loc): ?>
                                            <option value="<?= $h($loc) ?>" <?= $loc === $m['location'] ? 'selected' : '' ?>><?= $h($loc) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-sm-6 col-md-3">
                                    <label class="form-label small mb-1">New Date</label>
                                    <input class="form-control form-control-sm" type="date" name="meetup_date" min="<?= $h(date('Y-m-d')) ?>" value="<?= $h($m['meetup_date'] >= date('Y-m-d') ? $m['meetup_date'] : date('Y-m-d')) ?>" required>
                                </div>
                                <div class="col-sm-6 col-md-2">
                                    <label class="form-label small mb-1">New Time</label>
                                    <input class="form-control form-control-sm" type="time" name="meetup_time" value="<?= $h(substr((string)$m['meetup_time'], 0, 5)) ?>" required>
                                </div>
                                <div class="col-md-9">
                                    <input class="form-control form-control-sm" type="text" name="note" maxlength="255" placeholder="Reason / note (e.g. Free after 4 PM instead)">
                                </div>
                                <div class="col-md-3 d-flex gap-2">
                                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Send Reschedule</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('resched_<?= (int)$m['id'] ?>').style.display='none';">Close</button>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
