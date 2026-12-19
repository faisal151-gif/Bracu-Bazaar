<?php
$h = static function ($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};
$preview = static function (?string $text, int $max = 42): string {
    if ($text === null || $text === '') {
        return '';
    }
    return strlen($text) > $max ? substr($text, 0, $max) . '...' : $text;
};
?>
<style>
.f7-chat-shell { display: flex; border: 1px solid #ced4da; background: #fff; min-height: 500px; border-radius: .375rem; overflow: hidden; }
.f7-inbox { width: 33%; border-right: 1px solid #ced4da; background: #f8f9fa; overflow-y: auto; max-height: 560px; }
.f7-inbox-head { background: #e7eef7; color: #003366; padding: .75rem 1rem; font-weight: 700; border-bottom: 1px solid #ced4da; }
.f7-conv-item { display: block; padding: .7rem .9rem; border-bottom: 1px solid #e9ecef; color: inherit; text-decoration: none; }
.f7-conv-item:hover { background: #edf2f9; color: inherit; }
.f7-conv-item.active { background: #dbe7fb; border-left: 4px solid #003366; }
.f7-window { width: 67%; display: flex; flex-direction: column; }
.f7-head { background: #f1f5fb; padding: .75rem 1rem; border-bottom: 1px solid #ced4da; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: .5rem; }
.f7-stream { flex: 1; padding: 1rem; overflow-y: auto; background: #fdfdfd; max-height: 400px; display: flex; flex-direction: column; }
.f7-bubble { max-width: 74%; padding: .6rem .85rem; border-radius: .6rem; margin-bottom: .65rem; font-size: .9rem; line-height: 1.45; word-wrap: break-word; }
.f7-me { background: #003366; color: #fff; margin-left: auto; border-bottom-right-radius: 2px; }
.f7-them { background: #e9ecef; color: #202b38; margin-right: auto; border-bottom-left-radius: 2px; }
.f7-time { font-size: .72rem; opacity: .75; margin-top: .25rem; text-align: right; }
.f7-input { padding: .75rem; background: #f8f9fa; border-top: 1px solid #ced4da; display: flex; gap: .5rem; align-items: stretch; }
.f7-input textarea { flex: 1; resize: none; height: 52px; }
@media (max-width: 768px) {
    .f7-chat-shell { flex-direction: column; }
    .f7-inbox, .f7-window { width: 100%; }
    .f7-inbox { max-height: 220px; border-right: none; border-bottom: 1px solid #ced4da; }
}
</style>

<section class="card feature-card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
            <div>
                <h1 class="h3 brand-accent mb-1">
                    F7: Buyer&ndash;Seller Messaging
                    <?php if ($unreadTotal > 0): ?>
                        <span class="badge bg-danger fs-6 align-middle ms-1"><?= (int)$unreadTotal ?> unread</span>
                    <?php endif; ?>
                </h1>
                <p class="text-secondary mb-0">Communicate directly inside BRACU Bazaar about item condition, edition, and campus pickup.</p>
            </div>
            <?php if (!empty($availableItems)): ?>
                <button class="btn btn-primary" type="button" onclick="var el=document.getElementById('startChatBox'); el.style.display=(el.style.display==='none'?'block':'none');">
                    + Start New Chat
                </button>
            <?php endif; ?>
        </div>

        <div class="alert alert-warning d-flex align-items-start gap-2 small">
            <span aria-hidden="true">&#128737;</span>
            <div>
                <strong>Privacy &amp; Safety Notice:</strong> All communications take place securely on-platform. To prevent off-campus fraud and safeguard student privacy, <strong>phone numbers and personal contact digits are automatically masked</strong>. Arrange handovers using the <a href="<?= site_url('f8') ?>" class="alert-link">Campus Meetup Scheduler</a>.
            </div>
        </div>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>

        <?php if (!empty($availableItems)): ?>
            <div id="startChatBox" class="card border-primary mb-3" style="display: none;">
                <div class="card-body py-3">
                    <form method="post" action="<?= site_url('f7/start') ?>" class="row g-2 align-items-end">
                        <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                        <div class="col-md-8">
                            <label class="form-label mb-1 fw-semibold" for="chat_item_id">Choose a Listing to Message the Seller</label>
                            <select class="form-select form-select-sm" id="chat_item_id" name="item_id" required>
                                <?php foreach ($availableItems as $av): ?>
                                    <option value="<?= (int)$av['id'] ?>">
                                        <?= $h($av['title']) ?> — <?= $av['listing_type'] === 'sell' ? 'Tk ' . number_format((float)$av['price'], 0) : ucfirst((string)$av['listing_type']) ?> (Seller: <?= $h($av['seller_name']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">Open Conversation</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('startChatBox').style.display='none';">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="f7-chat-shell">
            <!-- Left Inbox Sidebar -->
            <div class="f7-inbox">
                <div class="f7-inbox-head">Inbox Conversations (<?= count($inbox) ?>)</div>
                <?php if (empty($inbox)): ?>
                    <p class="p-3 text-secondary small mb-0">
                        No conversations yet. Click <strong>+ Start New Chat</strong> above to message a seller about a listing.
                    </p>
                <?php else: ?>
                    <?php foreach ($inbox as $conv): ?>
                        <?php
                        $otherName = ($uid === (int)$conv['buyer_id']) ? $conv['seller_name'] : $conv['buyer_name'];
                        $isActive = ((int)$conv['id'] === (int)$activeConvId);
                        $unread = (int)($conv['unread_count'] ?? 0);
                        ?>
                        <a href="<?= site_url('f7?conv_id=' . ((int)$conv['id'])) ?>" class="f7-conv-item <?= $isActive ? 'active' : '' ?>">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold brand-accent small"><?= $h($otherName) ?></span>
                                <?php if ($unread > 0): ?>
                                    <span class="badge bg-danger rounded-pill"><?= $unread ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-dark text-truncate mt-1">&#128218; <?= $h($conv['item_title']) ?></div>
                            <div class="small text-secondary text-truncate">
                                <?php if (!empty($conv['last_msg'])): ?>
                                    <?= $h($preview((string)$conv['last_msg'])) ?>
                                <?php else: ?>
                                    <em>No messages yet</em>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Right Chat Thread Window -->
            <div class="f7-window">
                <?php if ($activeConv !== null): ?>
                    <?php
                    $isBuyer = ($uid === (int)$activeConv['buyer_id']);
                    $otherPerson = $isBuyer ? $activeConv['seller_name'] : $activeConv['buyer_name'];
                    $otherDept = $isBuyer ? $activeConv['seller_dept'] : $activeConv['buyer_dept'];
                    $roleLabel = $isBuyer ? 'Seller' : 'Buyer';
                    ?>
                    <div class="f7-head">
                        <div>
                            <strong><?= $h($otherPerson) ?></strong>
                            <span class="small text-secondary">(<?= $h($roleLabel) ?> &bull; <?= $h($otherDept) ?>)</span>
                            <div class="small">
                                Item:
                                <a href="<?= site_url('f1/' . ((int)$activeConv['item_id'])) ?>" class="fw-semibold">
                                    <?= $h($activeConv['item_title']) ?>
                                </a>
                                <?php if ($activeConv['listing_type'] === 'sell'): ?>
                                    (Tk <?= number_format((float)$activeConv['item_price'], 2) ?>)
                                <?php else: ?>
                                    (<?= $h(ucfirst((string)$activeConv['listing_type'])) ?>)
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <?php if ($isBuyer && $activeConv['listing_type'] === 'sell' && $activeConv['item_status'] === 'available'): ?>
                                <a class="btn btn-sm btn-outline-primary" href="<?= site_url('f6?action=new&amp;item_id=' . ((int)$activeConv['item_id'])) ?>">
                                    &#128176; Make Offer
                                </a>
                            <?php endif; ?>
                            <a class="btn btn-sm btn-warning" href="<?= site_url('f8?action=propose&amp;item_id=' . ((int)$activeConv['item_id']) . '&amp;buyer_id=' . ((int)$activeConv['buyer_id'])) ?>">
                                &#128197; Meetup
                            </a>
                        </div>
                    </div>

                    <div class="f7-stream" id="f7ChatBox">
                        <?php if (empty($messages)): ?>
                            <p class="text-center text-secondary my-auto small">
                                Start the conversation about &ldquo;<?= $h($activeConv['item_title']) ?>&rdquo;.<br>
                                Ask questions about condition, edition, or schedule a campus handover!
                            </p>
                        <?php else: ?>
                            <?php foreach ($messages as $msg): ?>
                                <?php
                                $isMe = ((int)$msg['sender_id'] === $uid);
                                $ts = !empty($msg['created_at']) ? strtotime((string)$msg['created_at']) : false;
                                ?>
                                <div class="f7-bubble <?= $isMe ? 'f7-me' : 'f7-them' ?>">
                                    <div><?= nl2br($h($msg['body'])) ?></div>
                                    <div class="f7-time">
                                        <?= $ts ? $h(date('d M, h:i A', $ts)) : $h($msg['created_at'] ?? '') ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <form method="post" action="<?= site_url('f7/' . ((int)$activeConv['id']) . '/send') ?>" class="f7-input">
                        <input type="hidden" name="_csrf" value="<?= $h($csrfToken) ?>">
                        <textarea
                            class="form-control"
                            name="body"
                            maxlength="4000"
                            placeholder="Type your message here... (Phone numbers are masked automatically)"
                            required
                        ></textarea>
                        <button type="submit" class="btn btn-primary px-4">Send</button>
                    </form>

                    <script>
                    (function () {
                        var box = document.getElementById('f7ChatBox');
                        if (box) { box.scrollTop = box.scrollHeight; }
                    })();
                    </script>
                <?php else: ?>
                    <div class="m-auto p-4 text-center text-secondary">
                        Select a conversation from the inbox on the left, or click <strong>+ Start New Chat</strong> to message a seller.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
