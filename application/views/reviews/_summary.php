<div class="row g-3 text-center bg-light border rounded p-3 mb-4 mx-0">
    <div class="col-6 col-md-3">
        <div class="small text-secondary">Reputation score</div>
        <div class="fs-4 fw-bold brand-accent"><?= $reputation['reviews'] > 0 ? (int) $reputation['score'] . '/100' : 'New' ?></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="small text-secondary">Average seller rating</div>
        <div class="fs-4 fw-bold"><?= $reputation['reviews'] > 0 ? number_format($reputation['average'], 1) . '/5' : '-' ?></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="small text-secondary">Completed sales</div>
        <div class="fs-4 fw-bold"><?= (int) $reputation['sales'] ?></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="small text-secondary">Badge</div>
        <div class="mt-1">
            <?php if ($reputation['trusted']): ?>
                <span class="badge bg-success fs-6">Trusted Seller</span>
            <?php else: ?>
                <span class="small">Trusted Seller at <?= Review_model::TRUSTED_SCORE ?>/100</span>
            <?php endif; ?>
        </div>
    </div>
</div>
