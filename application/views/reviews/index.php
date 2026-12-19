<section class="card feature-card shadow-sm">
    <div class="card-body">
        <h1 class="h3 brand-accent">F16: Ratings &amp; Seller Reputation</h1>
        <p class="text-secondary">After a completed deal, the buyer and the seller rate each other.</p>
        <?php $this->load->view('partials/flash', ['flash' => $flash]); ?>
        <?php $this->load->view('reviews/_summary', ['reputation' => $reputation]); ?>

        <h2 class="h5">Deals waiting for your rating</h2>
        <?php if (!$pending): ?>
            <p class="text-secondary">You have rated all your completed deals.</p>
        <?php endif; ?>
        <?php foreach ($pending as $deal): ?>
            <form class="border rounded p-3 mb-3" method="post" action="<?= site_url('f16/' . (int) $deal['id'] . '/review') ?>">
                <input type="hidden" name="_csrf" value="<?= html_escape($csrfToken) ?>">
                <p class="mb-2">
                    <strong><?= html_escape($deal['item_title']) ?></strong> for Tk <?= number_format((float) $deal['final_price']) ?>
                    <span class="text-secondary">with <?= html_escape($deal['other_name']) ?> (<?= html_escape($deal['other_role']) ?>), <?= html_escape(date('d M Y', strtotime($deal['created_at']))) ?></span>
                </p>
                <div class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label" for="rating_<?= (int) $deal['id'] ?>">Rating</label>
                        <select class="form-select" id="rating_<?= (int) $deal['id'] ?>" name="rating" required>
                            <option value="">Choose</option>
                            <?php foreach ([5 => 'Excellent', 4 => 'Good', 3 => 'Okay', 2 => 'Poor', 1 => 'Very poor'] as $value => $label): ?>
                                <option value="<?= $value ?>"><?= $value ?> - <?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label" for="comment_<?= (int) $deal['id'] ?>">Review (optional)</label>
                        <input class="form-control" id="comment_<?= (int) $deal['id'] ?>" name="comment" maxlength="1000">
                    </div>
                    <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Submit</button></div>
                </div>
            </form>
        <?php endforeach; ?>

        <h2 class="h5 mt-4">Ratings you received</h2>
        <?php $this->load->view('reviews/_list', ['reviews' => $received, 'prefix' => 'From', 'empty' => 'Nobody has rated you yet.']); ?>

        <h2 class="h5 mt-4">Ratings you gave</h2>
        <?php $this->load->view('reviews/_list', ['reviews' => $given, 'prefix' => 'To', 'empty' => 'You have not rated anyone yet.']); ?>
    </div>
</section>
