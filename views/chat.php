<?php /** @var array $messages */ ?>
<?php
    $me     = (int) current_user()['id'];
    $lastId = $messages ? (int) $messages[array_key_last($messages)]['id'] : 0;
?>
<h1 class="page-title">Chat</h1>

<section class="card chat-card">
    <div id="chat-log" class="chat-log" data-last-id="<?= $lastId ?>" data-me="<?= $me ?>">
        <?php if (!$messages): ?>
            <p class="muted" id="chat-empty">No messages yet — say hello.</p>
        <?php endif; ?>
        <?php foreach ($messages as $m): ?>
            <div class="chat-msg<?= (int) $m['user_id'] === $me ? ' mine' : '' ?>">
                <div class="chat-msg-head">
                    <span class="chat-author"><?= e($m['author']) ?></span>
                    <span class="meta"><?= e($m['created_at']) ?></span>
                </div>
                <div class="chat-bubble"><?= nl2br(e($m['body'])) ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <form id="chat-form" method="post" action="<?= e(url('/chat')) ?>" class="chat-composer">
        <?= csrf_field() ?>
        <input type="text" name="body" id="chat-input" autocomplete="off"
               maxlength="1000" placeholder="Type a message…" required>
        <button class="btn btn-primary">Send</button>
    </form>
</section>
