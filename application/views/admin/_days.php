<?php // Needs: $days, $id. Only used when the decision is "suspend". ?>
<label class="visually-hidden" for="days_<?= html_escape($id) ?>">Suspension length</label>
<select class="form-select form-select-sm" id="days_<?= html_escape($id) ?>" name="days">
    <?php foreach ($days as $count): ?><option value="<?= (int) $count ?>">if suspend: <?= (int) $count ?> days</option><?php endforeach; ?>
</select>
