<?php
$h = static function ($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};
$fmtTime = static function (?string $ts): string {
    if (!$ts) {
        return '-';
    }
    $t = strtotime($ts);
    return $t ? date('d M Y, h:i A', $t) : $ts;
};
$showDealForm = ($dealItem !== null && $dealBuyer !== null && $dealSeller !== null);
?>
<style>
.f10-spot { display: inline-block; background: #e8f0fe; color: #003366; padding: .2rem .5rem; border-radius: .25rem; font-weight: 600; font-size: .82rem; }
</style>

<section class="card feature-card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
            <div>
                <h1 class="h3 brand-accent mb-1">F10: Transaction History &amp; Digital Receipts</h1>
                <p class="text-secondary mb-0">Every completed campus handover is permanently recorded with an official BRACU digital receipt for both parties.</p>
            </div>
            <?php if (!$showDealForm && !empty($completableDeals)): ?>
                <button
                    class="btn btn-success"
                    type="button"
                    onclick="var el=document.getElementById('pickDealPanel'); el.style.display=(el.style.display==='none'?'block':'none');"
                >
                    &#129534; Record Completed Handover
                </button>
            <?php endif; ?>
        </div>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>

        <!-- Quick Deal Picker when user clicks Record Completed Handover directly on /f10 -->
        <?php if (!$showDealForm && !empty($completableDeals)): ?>
            <div id="pickDealPanel" class="card border-success mb-4" style="display: none;">
                <div class="card-body">
                    <h2 class="h5 text-success">Select a Deal to Complete Handover &amp; Issue Receipt</h2>
                    <p class="small text-secondary mb-2">Choose an accepted offer, confirmed campus meetup, or available listing handover:</p>
                    <div class="list-group">
                        <?php foreach ($completableDeals as $d): ?>
                            <a href="<?= $h($d['url']) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <span><?= $h($d['label']) ?></span>
                                <span class="badge bg-success">Prepare Receipt &raquo;</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Deal Completion Form (?action=create&item_id=...) -->
        <?php if ($showDealForm): ?>
            <div class="card border-2 border-success mb-4">
                <div class="card-body">
                    <h2 class="h5 text-success">Record Completed Handover &amp; Issue Receipt</h2>
                    <p class="small text-secondary">Confirm the final agreed cash price and campus handover location. Both parties will instantly receive a verified digital receipt.</p>

                    <div class="table-responsive mb-3">
                        <table class="table table-sm table-bordered mb-0">
                            <tbody>
                                <tr><th style="width: 160px;">Item Title</th><td><strong><?= $h($dealItem['title']) ?></strong></td></tr>
                                <tr><th>Original Asking</th><td>Tk <?= number_format((float)$dealItem['price'], 2) ?></td></tr>
                                <tr><th>Seller</th><td><?= $h($dealSeller['full_name']) ?> (<?= $h($dealSeller['department']) ?>)</td></tr>
                                <tr><th>Buyer</th><td><?= $h($dealBuyer['full_name']) ?> (<?= $h($dealBuyer['department']) ?>)</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <form method="post" action="<?= site_url('f10/create') ?>" class="row g-3" onsubmit="return confirm('Confirm deal completion and issue official digital receipt?');">
                        <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                        <input type="hidden" name="item_id" value="<?= (int)$dealItem['id'] ?>">
                        <input type="hidden" name="buyer_id" value="<?= (int)$dealBuyer['id'] ?>">
                        <input type="hidden" name="offer_id" value="<?= (int)$preOfferId ?>">
                        <input type="hidden" name="meetup_id" value="<?= (int)$preMeetupId ?>">

                        <div class="col-md-4">
                            <label class="form-label" for="final_price">Final Cash Amount Paid (Tk)</label>
                            <input class="form-control" type="number" id="final_price" name="final_price" value="<?= $h((string)$prePrice) ?>" min="0" step="0.01" required>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label" for="tx_location">Campus Handover Location</label>
                            <input class="form-control" type="text" id="tx_location" name="location" maxlength="120" value="<?= $h($preLocation) ?>" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="tx_note">Handover Note / Confirmation Details (Optional)</label>
                            <input class="form-control" type="text" id="tx_note" name="note" maxlength="255" placeholder="e.g. Handed over in person on campus, cash received in full.">
                        </div>

                        <div class="col-12">
                            <button type="submit" class="btn btn-success">&#10004; Complete Handover &amp; Generate Digital Receipt</button>
                            <a class="btn btn-outline-secondary" href="<?= site_url('f10') ?>">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- Summary Statistics Banner -->
        <div class="row g-3 text-center bg-light border rounded p-3 mb-4 mx-0">
            <div class="col-6 col-md-3">
                <div class="small text-secondary">Total Deals Completed</div>
                <div class="fs-4 fw-bold brand-accent"><?= (int)$stats['total_deals'] ?></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="small text-secondary">Total Purchases Spent</div>
                <div class="fs-5 fw-bold text-danger">Tk <?= number_format((float)$stats['purchases_spent'], 2) ?></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="small text-secondary">Total Sales Earned</div>
                <div class="fs-5 fw-bold text-success">Tk <?= number_format((float)$stats['sales_earned'], 2) ?></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="small text-secondary">Campus Payment Mode</div>
                <div class="fw-semibold mt-1 small">Cash on Delivery (Meetup)</div>
            </div>
        </div>

        <!-- Tabs: Purchases vs Sales -->
        <ul class="nav nav-tabs mb-3">
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'purchases' ? 'active fw-semibold' : '' ?>" href="<?= site_url('f10?tab=purchases') ?>">
                    My Purchases (Items I Bought) <span class="badge bg-secondary ms-1"><?= count($purchases) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'sales' ? 'active fw-semibold' : '' ?>" href="<?= site_url('f10?tab=sales') ?>">
                    My Sales (Items I Sold) <span class="badge bg-secondary ms-1"><?= count($sales) ?></span>
                </a>
            </li>
        </ul>

        <?php
        $list = ($tab === 'purchases') ? $purchases : $sales;
        $counterpartyHeader = ($tab === 'purchases') ? 'Seller' : 'Buyer';
        ?>
        <?php if (empty($list)): ?>
            <p class="text-secondary mb-0">No transactions recorded in this tab yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>Receipt #</th>
                            <th>Item Details</th>
                            <th>Course</th>
                            <th><?= $h($counterpartyHeader) ?></th>
                            <th>Final Paid</th>
                            <th>Handover Spot</th>
                            <th>Date</th>
                            <th>Digital Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($list as $tx): ?>
                            <tr>
                                <td class="font-monospace fw-semibold"><?= $h($tx['receipt_no']) ?></td>
                                <td>
                                    <?php if (!empty($tx['item_id'])): ?>
                                        <a href="<?= site_url('f1/' . ((int)$tx['item_id'])) ?>" class="fw-semibold"><?= $h($tx['item_title']) ?></a>
                                    <?php else: ?>
                                        <strong><?= $h($tx['item_title']) ?></strong>
                                    <?php endif; ?>
                                    <div class="small text-secondary">(<?= $h($tx['item_condition']) ?>)</div>
                                </td>
                                <td><?= !empty($tx['course_code']) ? '<strong>' . $h($tx['course_code']) . '</strong>' : '-' ?></td>
                                <td>
                                    <div><?= $h($tx['counterparty_name']) ?></div>
                                    <div class="small text-secondary"><?= $h($tx['counterparty_dept']) ?></div>
                                </td>
                                <td class="fw-bold text-danger">Tk <?= number_format((float)$tx['final_price'], 2) ?></td>
                                <td><span class="f10-spot">&#128205; <?= $h($tx['meetup_location']) ?></span></td>
                                <td class="small text-secondary"><?= $h($fmtTime($tx['created_at'] ?? null)) ?></td>
                                <td>
                                    <a class="btn btn-sm btn-primary" href="<?= site_url('f10/receipt?receipt_no=' . (urlencode((string)$tx['receipt_no']))) ?>">
                                        &#129534; View Receipt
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
