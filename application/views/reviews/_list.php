<?php // Needs: $reviews, $prefix ("From" or "To"), $empty ?>
<?php if (!$reviews): ?>
    <p class="text-secondary"><?= html_escape($empty) ?></p>
<?php else: ?>
    <ul class="list-group">
        <?php foreach ($reviews as $review): ?>
            <li class="list-group-item">
                <?php $this->load->view('partials/stars', ['rating' => $review['rating']]); ?>
                <span class="ms-1"><?= html_escape($prefix) ?> <a href="<?= site_url('f16/user/' . (int) $review['other_id']) ?>"><?= html_escape($review['other_name']) ?></a> for <?= html_escape($review['item_title']) ?></span>
                <span class="small text-secondary"><?= html_escape(date('d M Y', strtotime($review['created_at']))) ?></span>
                <?php if ($review['comment']): ?><div><?= nl2br(html_escape($review['comment'])) ?></div><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
