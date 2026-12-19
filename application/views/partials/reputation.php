<?php // Needs: $reputation from Review_model::reputation() ?>
<span class="small text-secondary">
    <?php if ($reputation['reviews'] > 0): ?>
        <span class="stars" aria-hidden="true">&#9733;</span> <?= number_format($reputation['average'], 1) ?>/5 from <?= (int) $reputation['reviews'] ?> review(s)
    <?php else: ?>
        No seller ratings yet
    <?php endif; ?>
</span>
<?php if ($reputation['trusted']): ?>
    <span class="badge bg-success">Trusted Seller</span>
<?php endif; ?>
