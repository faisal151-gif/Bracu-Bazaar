<?php
$h = static function ($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};
$statusBadge = static function (string $status): string {
    $map = [
        'open' => 'bg-primary',
        'accepted' => 'bg-success',
        'rejected' => 'bg-danger',
        'withdrawn' => 'bg-secondary',
        'completed' => 'bg-info text-dark',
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
$showNewForm = ($makeOfferItem !== null);
?>
<style>
.f6-timeline { background: #f8f9fa; border: 1px solid #dee2e6; border-radius: .375rem; padding: .85rem 1rem; }
.f6-round { padding: .5rem 0; border-bottom: 1px dashed #d5d9dc; font-size: .9rem; }
.f6-round:last-child { border-bottom: none; }
.f6-buyer { color: #003366; font-weight: 600; }
.f6-seller { color: #8f2d56; font-weight: 600; }
.f6-counter-box { background: #eef4fc; border: 1px solid #c2d7f2; border-radius: .375rem; padding: 1rem; }
</style>

<section class="card feature-card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
            <div>
                <h1 class="h3 brand-accent mb-1">
                    F6: Offer &amp; Bargaining System
                    <?php if ($pendingCount > 0): ?>
                        <span class="badge bg-danger fs-6 align-middle ms-1"><?= (int)$pendingCount ?> awaiting you</span>
                    <?php endif; ?>
                </h1>
                <p class="text-secondary mb-0">Negotiate prices on campus listings through structured multi-round offers (up to <?= (int)$maxRounds ?> moves per deal).</p>
            </div>
            <?php if (!empty($availableItems)): ?>
                <button class="btn btn-primary" type="button" onclick="var el=document.getElementById('newOfferPanel'); el.style.display=(el.style.display==='none'?'block':'none');">
                    + Make an Offer
                </button>
            <?php endif; ?>
        </div>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>

        <!-- Make a New Offer Panel (preselected via ?action=new&item_id=X or toggled via + Make an Offer) -->
        <?php if ($makeOfferItem !== null && (int)$makeOfferItem['user_id'] === $uid): ?>
            <div class="alert alert-warning">You own <strong><?= $h($makeOfferItem['title']) ?></strong>, so you cannot submit a buyer offer on it.</div>
        <?php elseif ($makeOfferItem !== null && ($makeOfferItem['status'] !== 'available' || $makeOfferItem['listing_type'] !== 'sell')): ?>
            <div class="alert alert-warning"><strong><?= $h($makeOfferItem['title']) ?></strong> is currently <?= $h($makeOfferItem['status']) ?> (<?= $h($makeOfferItem['listing_type']) ?>) and not open for new price offers.</div>
        <?php else: ?>
            <div id="newOfferPanel" class="card border-primary mb-4" style="display: <?= $showNewForm ? 'block' : 'none' ?>;">
                <div class="card-body">
                    <h2 class="h5 brand-accent">
                        <?= $makeOfferItem ? 'Make an Offer on: ' . $h($makeOfferItem['title']) : 'Start a New Price Negotiation' ?>
                    </h2>
                    <?php if ($makeOfferItem): ?>
                        <p class="mb-3">
                            <strong>Asking Price:</strong> Tk <?= number_format((float)$makeOfferItem['price'], 2) ?>
                            &bull; <strong>Seller:</strong> <?= $h($makeOfferItem['seller_name']) ?> (<?= $h($makeOfferItem['seller_dept']) ?>)
                        </p>
                    <?php endif; ?>

                    <?php if (!$makeOfferItem && empty($availableItems)): ?>
                        <p class="text-secondary mb-0">No available for-sale listings from other students right now.</p>
                    <?php else: ?>
                        <form method="post" action="<?= site_url('f6/create') ?>" class="row g-3">
                            <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                            <?php if ($makeOfferItem): ?>
                                <input type="hidden" name="item_id" value="<?= (int)$makeOfferItem['id'] ?>">
                            <?php else: ?>
                                <div class="col-md-6">
                                    <label class="form-label" for="offer_item_id">Select Available Listing</label>
                                    <select class="form-select" id="offer_item_id" name="item_id" required>
                                        <?php foreach ($availableItems as $av): ?>
                                            <option value="<?= (int)$av['id'] ?>">
                                                <?= $h($av['title']) ?> — Asking Tk <?= number_format((float)$av['price'], 0) ?> (Seller: <?= $h($av['seller_name']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php endif; ?>

                            <div class="col-md-<?= $makeOfferItem ? '4' : '6' ?>">
                                <label class="form-label" for="offer_price">Your Offer Price (Tk)</label>
                                <input
                                    class="form-control"
                                    type="number"
                                    id="offer_price"
                                    name="price"
                                    min="1"
                                    step="0.01"
                                    placeholder="<?= $makeOfferItem ? (int)round((float)$makeOfferItem['price'] * 0.85) : 'e.g. 500' ?>"
                                    required
                                >
                            </div>

                            <div class="col-md-<?= $makeOfferItem ? '8' : '12' ?>">
                                <label class="form-label" for="offer_note">Optional Note to Seller</label>
                                <input
                                    class="form-control"
                                    type="text"
                                    id="offer_note"
                                    name="note"
                                    maxlength="255"
                                    placeholder="e.g. Can collect today at UB2 cafeteria if you agree!"
                                >
                            </div>

                            <div class="col-12">
                                <button type="submit" class="btn btn-success">Submit Offer</button>
                                <?php if ($makeOfferItem): ?>
                                    <a class="btn btn-outline-secondary" href="<?= site_url('f1/' . ((int)$makeOfferItem['id'])) ?>">View Listing</a>
                                    <a class="btn btn-outline-secondary" href="<?= site_url('f6') ?>">Cancel</a>
                                <?php else: ?>
                                    <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('newOfferPanel').style.display='none';">Cancel</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Selected Negotiation Thread Detail -->
        <?php if ($viewOffer !== null): ?>
            <?php
            $isSeller = ($uid === (int)$viewOffer['seller_id']);
            $myTurn = ($viewOffer['status'] === 'open')
                   && (($isSeller && $viewOffer['last_offer_by'] === 'buyer')
                    || (!$isSeller && $viewOffer['last_offer_by'] === 'seller'));
            ?>
            <div class="card border-2 mb-4" style="border-color: var(--bracu-blue);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 pb-2 mb-3 border-bottom">
                        <div>
                            <h2 class="h5 mb-1">
                                <a href="<?= site_url('f1/' . ((int)$viewOffer['item_id'])) ?>" class="text-decoration-none brand-accent">
                                    <?= $h($viewOffer['title']) ?>
                                </a>
                            </h2>
                            <div class="small text-secondary">
                                Asking Price: <strong>Tk <?= number_format((float)$viewOffer['asking_price'], 2) ?></strong>
                                &bull; Buyer: <strong><?= $h($viewOffer['buyer_name']) ?></strong> (<?= $h($viewOffer['buyer_dept']) ?>)
                                &bull; Seller: <strong><?= $h($viewOffer['seller_name']) ?></strong> (<?= $h($viewOffer['seller_dept']) ?>)
                            </div>
                        </div>
                        <span class="badge <?= $statusBadge((string)$viewOffer['status']) ?> fs-6">
                            <?= $h(strtoupper((string)$viewOffer['status'])) ?>
                        </span>
                    </div>

                    <div class="mb-3">
                        <strong>Current Offer on Table:</strong>
                        <span class="fs-5 fw-bold text-danger ms-1">Tk <?= number_format((float)$viewOffer['current_price'], 2) ?></span>
                        <span class="small text-secondary ms-1">(Last proposed by: <strong><?= $h(ucfirst((string)$viewOffer['last_offer_by'])) ?></strong>)</span>
                    </div>

                    <h3 class="h6">Negotiation Timeline (<?= count($offerRounds) ?> / <?= (int)$maxRounds ?> rounds)</h3>
                    <div class="f6-timeline mb-3">
                        <?php if (empty($offerRounds)): ?>
                            <div class="text-secondary small">No round history recorded.</div>
                        <?php else: ?>
                            <?php $roundNum = 1; ?>
                            <?php foreach ($offerRounds as $rnd): ?>
                                <?php
                                $isBuyerActor = ((int)$rnd['user_id'] === (int)$viewOffer['buyer_id']);
                                $actorLabel = $isBuyerActor ? 'Buyer' : 'Seller';
                                $actorClass = $isBuyerActor ? 'f6-buyer' : 'f6-seller';
                                ?>
                                <div class="f6-round">
                                    <div class="small text-secondary">Round <?= $roundNum++ ?> &bull; <?= $h($fmtTime($rnd['created_at'] ?? null)) ?></div>
                                    <div>
                                        <span class="<?= $actorClass ?>"><?= $h($rnd['full_name']) ?> (<?= $actorLabel ?>):</span>
                                        <strong><?= $h(strtoupper((string)$rnd['action'])) ?></strong>
                                        <?php if ($rnd['price'] !== null): ?>
                                            at <span class="fw-bold text-danger">Tk <?= number_format((float)$rnd['price'], 2) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($rnd['note'])): ?>
                                        <div class="fst-italic text-muted small mt-1">&ldquo;<?= $h($rnd['note']) ?>&rdquo;</div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <?php if ($viewOffer['status'] === 'open'): ?>
                        <?php if ($myTurn): ?>
                            <div class="f6-counter-box">
                                <h4 class="h6 mb-1">It's your turn to respond!</h4>
                                <p class="small text-secondary mb-3">
                                    The other party proposed <strong>Tk <?= number_format((float)$viewOffer['current_price'], 2) ?></strong>. Choose an action below:
                                </p>

                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <form method="post" action="<?= site_url('f6/' . ((int)$viewOffer['id']) . '/accept') ?>" onsubmit="return confirm('Accept this offer of Tk <?= (int)$viewOffer['current_price'] ?>?');">
                                        <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                                        <button type="submit" class="btn btn-success">
                                            &#10004; Accept Offer (Tk <?= number_format((float)$viewOffer['current_price'], 0) ?>)
                                        </button>
                                    </form>

                                    <form method="post" action="<?= site_url('f6/' . ((int)$viewOffer['id']) . '/reject') ?>" onsubmit="return confirm('Decline this negotiation?');">
                                        <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                                        <button type="submit" class="btn btn-outline-danger">&#10008; Reject Offer</button>
                                    </form>
                                </div>

                                <?php if (count($offerRounds) < $maxRounds): ?>
                                    <div class="border-top pt-3">
                                        <strong class="small d-block mb-2">Or Propose a Counter-Offer:</strong>
                                        <form method="post" action="<?= site_url('f6/' . ((int)$viewOffer['id']) . '/counter') ?>" class="row g-2 align-items-center">
                                            <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                                            <div class="col-sm-4 col-md-3">
                                                <input type="number" class="form-control form-control-sm" name="counter_price" min="1" step="0.01" placeholder="Counter Price (Tk)" required>
                                            </div>
                                            <div class="col-sm-5 col-md-6">
                                                <input type="text" class="form-control form-control-sm" name="note" maxlength="255" placeholder="Short note (optional)">
                                            </div>
                                            <div class="col-sm-3 col-md-3">
                                                <button type="submit" class="btn btn-primary btn-sm w-100">Submit Counter</button>
                                            </div>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <p class="small text-danger mb-0">Maximum counter-offer rounds reached. Please Accept, Reject, or discuss in Chat.</p>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info d-flex justify-content-between align-items-center flex-wrap gap-2 mb-0">
                                <span>
                                    Waiting for <strong><?= $viewOffer['last_offer_by'] === 'buyer' ? $h($viewOffer['seller_name']) : $h($viewOffer['buyer_name']) ?></strong>
                                    to respond to the latest proposal.
                                </span>
                                <?php if (!$isSeller): ?>
                                    <form method="post" action="<?= site_url('f6/' . ((int)$viewOffer['id']) . '/withdraw') ?>" onsubmit="return confirm('Withdraw your offer?');">
                                        <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">Withdraw Offer</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($viewOffer['status'] === 'accepted'): ?>
                        <div class="alert alert-success mb-0">
                            <strong>Deal Agreed!</strong> The agreed price is <strong>Tk <?= number_format((float)$viewOffer['current_price'], 2) ?></strong>.<br>
                            <span class="small">Next step: Schedule an on-campus handover meetup or generate your official digital receipt once handed over.</span>
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                <a class="btn btn-warning btn-sm" href="<?= site_url('f8?action=propose&amp;item_id=' . ((int)$viewOffer['item_id']) . '&amp;buyer_id=' . ((int)$viewOffer['buyer_id'])) ?>">
                                    &#128197; Schedule Campus Meetup (F8)
                                </a>
                                <a class="btn btn-primary btn-sm" href="<?= site_url('f7?item_id=' . ((int)$viewOffer['item_id']) . '&amp;buyer_id=' . ((int)$viewOffer['buyer_id'])) ?>">
                                    &#128172; Open Chat (F7)
                                </a>
                                <a class="btn btn-success btn-sm" href="<?= site_url('f10?action=create&amp;item_id=' . ((int)$viewOffer['item_id']) . '&amp;buyer_id=' . ((int)$viewOffer['buyer_id']) . '&amp;offer_id=' . ((int)$viewOffer['id']) . '&amp;final_price=' . (urlencode((string)$viewOffer['current_price']))) ?>">
                                    &#129534; Handover Complete / Issue Receipt (F10)
                                </a>
                            </div>
                        </div>
                    <?php elseif ($viewOffer['status'] === 'completed'): ?>
                        <div class="alert alert-secondary mb-0">
                            This negotiated deal has been completed. <a href="<?= site_url('f10') ?>">View transaction history &amp; digital receipts &raquo;</a>
                        </div>
                    <?php endif; ?>

                    <div class="mt-3 small">
                        <a href="<?= site_url('f6?tab=' . ($h($tab))) ?>">&laquo; Close Thread</a>
                        <span class="mx-2 text-secondary">|</span>
                        <a href="<?= site_url('f7?item_id=' . ((int)$viewOffer['item_id']) . '&amp;buyer_id=' . ((int)$viewOffer['buyer_id'])) ?>">Chat about this item &raquo;</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Tabs: Received Offers vs Sent Offers -->
        <ul class="nav nav-tabs mb-3">
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'received' ? 'active fw-semibold' : '' ?>" href="<?= site_url('f6?tab=received') ?>">
                    Received Offers (Selling) <span class="badge bg-secondary ms-1"><?= count($received) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'sent' ? 'active fw-semibold' : '' ?>" href="<?= site_url('f6?tab=sent') ?>">
                    Sent Offers (Buying) <span class="badge bg-secondary ms-1"><?= count($sent) ?></span>
                </a>
            </li>
        </ul>

        <?php $currentList = ($tab === 'received') ? $received : $sent; ?>
        <?php if (empty($currentList)): ?>
            <p class="text-secondary mb-0">No offers found in this tab yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th><?= $tab === 'received' ? 'From Buyer' : 'To Seller' ?></th>
                            <th>Asking</th>
                            <th>Current Offer</th>
                            <th>Status</th>
                            <th>Turn</th>
                            <th>Last Updated</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($currentList as $row): ?>
                            <?php
                            $isYourTurn = ($row['status'] === 'open')
                                && (($tab === 'received' && $row['last_offer_by'] === 'buyer')
                                 || ($tab === 'sent' && $row['last_offer_by'] === 'seller'));
                            ?>
                            <tr>
                                <td>
                                    <a href="<?= site_url('f1/' . ((int)$row['item_id'])) ?>" class="fw-semibold"><?= $h($row['title']) ?></a>
                                </td>
                                <td><?= $h($row['other_party']) ?></td>
                                <td class="text-secondary">Tk <?= number_format((float)$row['asking_price'], 2) ?></td>
                                <td class="fw-bold text-danger">Tk <?= number_format((float)$row['current_price'], 2) ?></td>
                                <td>
                                    <span class="badge <?= $statusBadge((string)$row['status']) ?>">
                                        <?= $h(strtoupper((string)$row['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($row['status'] !== 'open'): ?>
                                        <span class="text-secondary">-</span>
                                    <?php elseif ($isYourTurn): ?>
                                        <span class="badge bg-warning text-dark">Your Turn!</span>
                                    <?php else: ?>
                                        <span class="text-secondary small">Their Turn</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-secondary"><?= $h($fmtTime($row['updated_at'] ?? null)) ?></td>
                                <td>
                                    <a class="btn btn-sm btn-outline-primary" href="<?= site_url('f6?tab=' . ($h($tab)) . '&amp;offer_id=' . ((int)$row['id'])) ?>">
                                        View Details &raquo;
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
