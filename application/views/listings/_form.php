<?php
// Shared form for posting (F1 create) and editing (F1 detail) a listing.
// Needs: $data, $action, $isEdit, $courses, $categories, $conditions, $types, $statuses, $csrfToken
$h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
?>
<form method="post" action="<?= $h($action) ?>">
    <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
    <div class="row g-3">
        <div class="col-12">
            <label class="form-label" for="title">Item title</label>
            <input class="form-control" id="title" name="title" maxlength="150" value="<?= $h($data['title']) ?>" required>
        </div>
        <div class="col-12">
            <label class="form-label" for="description">Description</label>
            <textarea class="form-control" id="description" name="description" rows="3"><?= $h($data['description']) ?></textarea>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="category">Category</label>
            <select class="form-select" id="category" name="category">
                <?php foreach ($categories as $c): ?>
                    <option value="<?= $h($c) ?>" <?= $data['category'] === $c ? 'selected' : '' ?>><?= $h($c) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="course_code">Course (optional)</label>
            <select class="form-select" id="course_code" name="course_code">
                <option value="">No course</option>
                <?php foreach ($courses as $course): ?>
                    <option value="<?= $h($course['code']) ?>" <?= $data['course_code'] === $course['code'] ? 'selected' : '' ?>><?= $h($course['code'] . ' - ' . $course['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="item_condition">Condition</label>
            <select class="form-select" id="item_condition" name="item_condition">
                <?php foreach ($conditions as $c): ?>
                    <option value="<?= $h($c) ?>" <?= $data['item_condition'] === $c ? 'selected' : '' ?>><?= $h($c) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="listing_type">Listing type</label>
            <select class="form-select" id="listing_type" name="listing_type">
                <?php foreach ($types as $t): ?>
                    <option value="<?= $h($t) ?>" <?= $data['listing_type'] === $t ? 'selected' : '' ?>><?= $h(ucfirst($t)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="price">Price in Tk (only for "Sell")</label>
            <input class="form-control" type="number" step="0.01" min="0" id="price" name="price" value="<?= $h($data['price']) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="image">Image URL (optional)</label>
            <input class="form-control" type="url" id="image" name="image" value="<?= $h($data['image']) ?>">
        </div>
        <?php if ($isEdit): ?>
            <div class="col-md-4">
                <label class="form-label" for="status">Status</label>
                <select class="form-select" id="status" name="status">
                    <?php foreach ($statuses as $s): ?>
                        <option value="<?= $h($s) ?>" <?= $data['status'] === $s ? 'selected' : '' ?>><?= $h(ucfirst($s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="sold_price">Final sold price in Tk (if sold)</label>
                <input class="form-control" type="number" step="0.01" min="0" id="sold_price" name="sold_price" value="<?= $h($data['sold_price']) ?>">
            </div>
        <?php endif; ?>
    </div>
    <div class="mt-3">
        <?php if ($isEdit): ?>
            <button class="btn btn-primary" type="submit">Save changes</button>
        <?php else: ?>
            <button class="btn btn-primary" type="submit">Publish listing</button>
            <button class="btn btn-outline-secondary" type="submit" name="suggest" value="1" formnovalidate>Suggest price</button>
            <a class="btn btn-outline-secondary" href="<?= site_url('f1') ?>">Cancel</a>
        <?php endif; ?>
    </div>
</form>
