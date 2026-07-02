<?php /** @var array $polls */ ?>
<h1 class="page-title">Vote</h1>

<section class="card">
    <h2>Create a poll</h2>
    <form method="post" action="<?= e(url('/vote')) ?>" class="stack">
        <?= csrf_field() ?>
        <label>Question
            <input type="text" name="question" required maxlength="200"
                   placeholder="e.g. Best day for a team lunch?">
        </label>
        <div class="poll-option-inputs">
            <label>Option 1
                <input type="text" name="options[]" required maxlength="120" placeholder="Option 1">
            </label>
            <label>Option 2
                <input type="text" name="options[]" required maxlength="120" placeholder="Option 2">
            </label>
            <label>Option 3 <span class="muted">(optional)</span>
                <input type="text" name="options[]" maxlength="120" placeholder="Option 3">
            </label>
            <label>Option 4 <span class="muted">(optional)</span>
                <input type="text" name="options[]" maxlength="120" placeholder="Option 4">
            </label>
        </div>
        <button class="btn btn-primary">Create poll</button>
    </form>
</section>

<section class="poll-list">
    <?php if (!$polls): ?>
        <p class="muted">No polls yet. Start one above.</p>
    <?php endif; ?>

    <?php foreach ($polls as $p): ?>
        <?php $voted = $p['my_vote'] !== null; ?>
        <article class="card poll" id="poll-<?= (int) $p['id'] ?>">
            <div class="card-head">
                <h3><?= e($p['question']) ?></h3>
                <span class="pill pill-open"><?= (int) $p['total'] ?> vote<?= (int) $p['total'] === 1 ? '' : 's' ?></span>
            </div>

            <?php if (!$voted): ?>
                <form method="post" action="<?= e(url('/vote/cast')) ?>" class="stack poll-vote-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="poll_id" value="<?= (int) $p['id'] ?>">
                    <?php foreach ($p['options'] as $o): ?>
                        <label class="poll-choice">
                            <input type="radio" name="option_id" value="<?= (int) $o['id'] ?>" required>
                            <span><?= e($o['label']) ?></span>
                        </label>
                    <?php endforeach; ?>
                    <button class="btn btn-sm btn-primary">Vote</button>
                </form>
            <?php else: ?>
                <div class="poll-results">
                    <?php foreach ($p['options'] as $o): ?>
                        <?php
                            $votes = (int) $o['votes'];
                            $pct   = $p['total'] > 0 ? (int) round($votes * 100 / $p['total']) : 0;
                            $isMine = (int) $o['id'] === $p['my_vote'];
                        ?>
                        <div class="poll-result<?= $isMine ? ' mine' : '' ?>">
                            <div class="poll-result-top">
                                <span class="poll-label"><?= e($o['label']) ?><?= $isMine ? ' ✓' : '' ?></span>
                                <span class="meta"><?= $votes ?> · <?= $pct ?>%</span>
                            </div>
                            <div class="poll-bar"><span style="width: <?= $pct ?>%"></span></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="meta">by <?= e($p['author']) ?> · <?= e($p['created_at']) ?></div>
        </article>
    <?php endforeach; ?>
</section>
