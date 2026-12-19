<?php
// Shows the result of a price suggestion. Needs: $suggestion
$h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
?>
<?php if (!$suggestion['found']): ?>
    <div class="alert alert-warning">No similar sold items found yet, so there is no suggestion. Please choose your own price.</div>
<?php else: ?>
    <div class="alert alert-success">
        <div class="fs-5"><strong>Suggested price: Tk <?= number_format($suggestion['suggested']) ?></strong></div>
        <div>Based on <?= (int)$suggestion['count'] ?> recently sold item(s) matching <?= $h($suggestion['basis']) ?>.</div>
        <div>Average Tk <?= number_format($suggestion['average'], 2) ?> &middot; lowest Tk <?= number_format($suggestion['min'], 2) ?> &middot; highest Tk <?= number_format($suggestion['max'], 2) ?></div>
    </div>
    <div class="table-responsive mb-3">
        <table class="table table-sm table-striped">
            <thead><tr><th>Similar sold item</th><th>Course</th><th>Condition</th><th>Sold price</th><th>Sold on</th></tr></thead>
            <tbody>
            <?php foreach ($suggestion['items'] as $sold): ?>
                <tr>
                    <td><?= $h($sold['title']) ?></td>
                    <td><?= $h($sold['course_code'] ?? '-') ?></td>
                    <td><?= $h($sold['item_condition']) ?></td>
                    <td>Tk <?= number_format((float)$sold['sold_price'], 2) ?></td>
                    <td><?= $h($sold['sold_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
