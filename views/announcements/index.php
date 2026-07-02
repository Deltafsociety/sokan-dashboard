<?php /** @var array $announcements */ ?>
<h1 class="page-title">Soot</h1>

<section class="card">
    <h2>Post to Soot</h2>
    <form method="post" action="<?= e(url('/announcements')) ?>" class="stack">
        <?= csrf_field() ?>
        <label>Title
            <input type="text" name="title" required maxlength="140">
        </label>
        <label>Message
            <textarea name="body" rows="3" required></textarea>
        </label>
        <button class="btn btn-primary">Post</button>
    </form>
</section>

<section class="feed-list">
    <?php if (!$announcements): ?>
        <p class="muted">Nothing on Soot yet.</p>
    <?php else: ?>
        <?php foreach ($announcements as $a): ?>
            <article class="card" id="announcement-<?= (int) $a['id'] ?>">
                <h3><?= e($a['title']) ?></h3>
                <p><?= nl2br(e($a['body'])) ?></p>
                <div class="listing-foot">
                    <span class="meta"><?= e($a['author']) ?> · <?= e($a['created_at']) ?></span>
                    <div class="react-bar" data-type="announcement" data-id="<?= (int) $a['id'] ?>">
                        <form method="post" action="<?= e(url('/react')) ?>" class="inline react-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="target_type" value="announcement">
                            <input type="hidden" name="target_id" value="<?= (int) $a['id'] ?>">
                            <input type="hidden" name="value" value="1">
                            <input type="hidden" name="return" value="/announcements">
                            <button class="react-btn like<?= (int) $a['mine'] === 1 ? ' active' : '' ?>"
                                    data-value="1" aria-label="Like this announcement">
                                ▲ <span class="react-count" data-kind="likes"><?= (int) $a['likes'] ?></span>
                            </button>
                        </form>
                        <form method="post" action="<?= e(url('/react')) ?>" class="inline react-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="target_type" value="announcement">
                            <input type="hidden" name="target_id" value="<?= (int) $a['id'] ?>">
                            <input type="hidden" name="value" value="-1">
                            <input type="hidden" name="return" value="/announcements">
                            <button class="react-btn dislike<?= (int) $a['mine'] === -1 ? ' active' : '' ?>"
                                    data-value="-1" aria-label="Dislike this announcement">
                                ▼ <span class="react-count" data-kind="dislikes"><?= (int) $a['dislikes'] ?></span>
                            </button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
