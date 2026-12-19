<?php // Needs: $rating (1-5) ?>
<span class="stars" role="img" aria-label="<?= (int) $rating ?> out of 5"><?= str_repeat('&#9733;', (int) $rating) . str_repeat('&#9734;', 5 - (int) $rating) ?></span>
