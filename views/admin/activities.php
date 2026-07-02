<?php /** @var array $activities */ ?>
<h1 class="page-title">📣 Broadcast a special activity</h1>

<section class="card">
    <p class="muted">This pops up for everyone in the space to accept or decline.</p>
    <form method="post" action="<?= e(url('/admin/activities')) ?>" class="stack">
        <?= csrf_field() ?>
        <label>Type
            <select name="kind">
                <option value="tea">🍵 Tea time</option>
                <option value="lunch">🍽️ Lunch time</option>
                <option value="game">🎮 Game time</option>
                <option value="custom">✨ Custom</option>
            </select>
        </label>
        <label>Title
            <input type="text" name="title" required maxlength="120" placeholder="Tea time in the lounge!">
        </label>
        <label>Message <span class="muted">(optional)</span>
            <textarea name="message" rows="2" placeholder="Kettle's on — join us in 5."></textarea>
        </label>
        <button class="btn btn-primary">Send to everyone</button>
    </form>
</section>

<h2 class="mt">Past broadcasts</h2>
<section class="feed-list">
    <?php if (!$activities): ?>
        <p class="muted">No broadcasts yet.</p>
    <?php endif; ?>
    <?php foreach ($activities as $a): ?>
        <article class="card">
            <div class="request-head">
                <h3><?= e($a['title']) ?></h3>
                <span class="pill pill-<?= e($a['kind']) ?>"><?= e($a['kind']) ?></span>
            </div>
            <?php if ($a['message'] !== ''): ?><p><?= nl2br(e($a['message'])) ?></p><?php endif; ?>
            <div class="tallies">
                <span class="tally accepted">✅ <?= (int) $a['accepted'] ?> accepted</span>
                <span class="tally declined">❌ <?= (int) $a['declined'] ?> declined</span>
                <span class="tally pending">⏳ <?= (int) $a['pending'] ?> pending</span>
            </div>
            <div class="meta"><?= e($a['creator']) ?> · <?= e($a['created_at']) ?></div>
        </article>
    <?php endforeach; ?>
</section>
