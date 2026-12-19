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
?>
<style>
.f10-receipt-wrap { max-width: 720px; margin: 0 auto; background: #fff; border: 2px solid #003366; border-radius: .25rem; padding: 2rem; box-shadow: 0 4px 16px rgba(0, 0, 0, .08); }
.f10-receipt-head { text-align: center; border-bottom: 2px dashed #003366; padding-bottom: 1rem; margin-bottom: 1.25rem; }
.f10-receipt-logo { font-size: 1.55rem; font-weight: 800; color: #003366; letter-spacing: .06em; }
.f10-receipt-sub { font-size: .8rem; color: #5c6b7a; }
.f10-receipt-badge { display: inline-block; background: #198754; color: #fff; padding: .25rem .75rem; font-weight: 700; font-size: .78rem; border-radius: .2rem; margin-top: .5rem; letter-spacing: .04em; }
.f10-party-box { background: #f8fafd; border: 1px solid #dce4ef; border-radius: .25rem; padding: .75rem .9rem; height: 100%; font-size: .86rem; }
.f10-party-box h2 { font-size: .82rem; font-weight: 700; color: #003366; margin-bottom: .45rem; letter-spacing: .04em; }
.f10-total-row td { font-size: 1.05rem; font-weight: 700; color: #003366; background: #f3f7fc; }
.f10-receipt-foot { text-align: center; border-top: 1px dashed #ced4da; padding-top: 1rem; margin-top: 1.25rem; font-size: .76rem; color: #6c757d; }
@media print {
    body { background: #fff !important; }
    .site-header, .site-footer, .no-print { display: none !important; }
    main.container { max-width: 100% !important; width: 100% !important; padding: 0 !important; margin: 0 !important; }
    .f10-receipt-wrap { border: 1px solid #000; box-shadow: none; padding: 1.25rem; max-width: 100%; }
}
</style>

<?php if (!empty($flash)): ?>
    <div class="alert alert-<?= $h($flash['type']) ?> no-print"><?= $h($flash['message']) ?></div>
<?php endif; ?>

<?php if (!empty($accessDenied)): ?>
    <div class="alert alert-danger">Access denied. Only the buyer, seller, or a marketplace administrator can view this receipt.</div>
    <a class="btn btn-outline-secondary" href="<?= site_url('f10') ?>">&laquo; Back to Transaction History</a>
<?php elseif ($tx === null): ?>
    <div class="alert alert-warning">
        <?= $receiptNo !== '' ? 'Receipt #' . $h($receiptNo) . ' was not found.' : 'No receipt number specified.' ?>
    </div>
    <a class="btn btn-outline-secondary" href="<?= site_url('f10') ?>">&laquo; Back to Transaction History</a>
<?php else: ?>
    <?php
    $typeLabel = $typeLabels[$tx['listing_type']] ?? ucfirst((string)$tx['listing_type']);
    $token = strtoupper(hash('sha256', (string)$tx['receipt_no'] . (string)$tx['created_at']));
    ?>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 no-print" style="max-width: 720px; margin: 0 auto;">
        <a class="btn btn-outline-secondary btn-sm" href="<?= site_url('f10') ?>">&laquo; Back to Transaction History</a>
        <button type="button" class="btn btn-success btn-sm" onclick="window.print();">
            &#128438; Print / Save as PDF
        </button>
    </div>

    <div class="f10-receipt-wrap">
        <div class="f10-receipt-head">
            <div class="f10-receipt-logo">BRACU BAZAAR</div>
            <div class="f10-receipt-sub">BRAC UNIVERSITY STUDENT MARKETPLACE</div>
            <div class="f10-receipt-sub">Merul Badda Campus, Dhaka &bull; On-Campus Peer Exchange</div>
            <div class="f10-receipt-badge">&#10004; VERIFIED ON-CAMPUS TRANSACTION</div>
        </div>

        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 border-bottom pb-2 mb-3 small">
            <div>
                <div class="text-secondary">Receipt Number</div>
                <div class="font-monospace fw-bold fs-6 brand-accent"><?= $h($tx['receipt_no']) ?></div>
            </div>
            <div class="text-end">
                <div class="text-secondary">Transaction Date &amp; Time</div>
                <div class="fw-semibold"><?= $h($fmtTime($tx['created_at'] ?? null)) ?></div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-sm-6">
                <div class="f10-party-box">
                    <h2>SELLER DETAILS (STUDENT)</h2>
                    <div><strong>Name:</strong> <?= $h($tx['seller_name']) ?></div>
                    <div><strong>Student ID:</strong> <?= $h($tx['seller_sid']) ?></div>
                    <div><strong>Department:</strong> <?= $h($tx['seller_dept']) ?></div>
                    <div><strong>Institutional Email:</strong> <?= $h($tx['seller_email']) ?></div>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="f10-party-box">
                    <h2>BUYER DETAILS (STUDENT)</h2>
                    <div><strong>Name:</strong> <?= $h($tx['buyer_name']) ?></div>
                    <div><strong>Student ID:</strong> <?= $h($tx['buyer_sid']) ?></div>
                    <div><strong>Department:</strong> <?= $h($tx['buyer_dept']) ?></div>
                    <div><strong>Institutional Email:</strong> <?= $h($tx['buyer_email']) ?></div>
                </div>
            </div>
        </div>

        <div class="table-responsive mb-3">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Item Description</th>
                        <th>Course</th>
                        <th>Condition</th>
                        <th class="text-end">Asking</th>
                        <th class="text-end">Agreed Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <strong><?= $h($tx['item_title']) ?></strong>
                            <div class="small text-secondary">
                                Category: <?= $h($tx['item_category']) ?> &bull; Type: <?= $h($typeLabel) ?>
                            </div>
                        </td>
                        <td><?= !empty($tx['course_code']) ? $h($tx['course_code']) : '-' ?></td>
                        <td><?= $h($tx['item_condition']) ?></td>
                        <td class="text-end text-secondary">Tk <?= number_format((float)$tx['asking_price'], 2) ?></td>
                        <td class="text-end fw-bold">Tk <?= number_format((float)$tx['final_price'], 2) ?></td>
                    </tr>
                    <tr>
                        <td colspan="4" class="text-end small">On-Campus Delivery / Handover Fee:</td>
                        <td class="text-end text-success fw-semibold small">Tk 0.00 (Free)</td>
                    </tr>
                    <tr class="f10-total-row">
                        <td colspan="4" class="text-end">TOTAL CASH PAID:</td>
                        <td class="text-end">Tk <?= number_format((float)$tx['final_price'], 2) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="bg-light border rounded px-3 py-2 small mb-3">
            <div><strong>Payment Method:</strong> <?= $h($tx['payment_method']) ?></div>
            <div><strong>Campus Handover Spot:</strong> <?= $h($tx['meetup_location']) ?></div>
            <?php if (!empty($tx['note'])): ?>
                <div><strong>Deal Note:</strong> <?= $h($tx['note']) ?></div>
            <?php endif; ?>
        </div>

        <div class="f10-receipt-foot">
            <p class="mb-1">This digital receipt confirms the peer-to-peer exchange between verified members of the BRAC University institutional domain.</p>
            <p class="mb-2">Payment was completed via in-person cash handover at an on-campus location in accordance with BRACU Bazaar safety guidelines.</p>
            <div class="font-monospace text-break text-muted" style="font-size: .7rem;">
                Receipt Token: SHA256-<?= $h($token) ?>
            </div>
        </div>
    </div>

    <div class="text-center mt-3 no-print">
        <a class="btn btn-warning btn-sm me-1" href="<?= site_url('f16') ?>">&#9733; Rate this deal</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?= site_url('f10') ?>">&laquo; Back to All Transactions</a>
        <a class="btn btn-primary btn-sm ms-1" href="<?= site_url('') ?>">Marketplace Home</a>
    </div>
<?php endif; ?>
