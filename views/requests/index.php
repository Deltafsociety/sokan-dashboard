<?php /** @var array $requests */ ?>
<?php $me = (int) current_user()['id']; ?>
<h1 class="page-title">Help requests</h1>

<section class="card">
    <h2>Ask for help</h2>
    <form method="post" action="<?= e(url('/requests')) ?>" class="stack">
        <?= csrf_field() ?>
        <label>What do you need?
            <input type="text" name="title" required maxlength="140" placeholder="e.g. Fix a CSS layout bug">
        </label>
        <label>Details
            <textarea name="description" rows="3" required></textarea>
        </label>
        <button class="btn btn-primary">Post request</button>
    </form>
</section>

<section class="request-list">
    <?php if (!$requests): ?>
        <p class="muted">No requests yet. Be the first to ask!</p>
    <?php endif; ?>

    <?php foreach ($requests as $r): ?>
        <?php
            $mine     = (int) $r['requester_id'] === $me;
            $iHelp    = (int) ($r['helper_id'] ?? 0) === $me;
            $isOpen   = $r['status'] === 'open';
            $isClaim  = $r['status'] === 'claimed';
            $isClosed = in_array($r['status'], ['fulfilled', 'cancelled'], true);
        ?>
        <article class="card request">
            <div class="request-head">
                <h3><?= e($r['title']) ?></h3>
                <span class="pill pill-<?= e($r['status']) ?>"><?= e($r['status']) ?></span>
            </div>
            <p><?= nl2br(e($r['description'])) ?></p>
            <div class="meta">
                by <?= e($r['requester_name']) ?>
                <?php if (!empty($r['helper_name'])): ?>
                    · helper: <strong><?= e($r['helper_name']) ?></strong>
                <?php endif; ?>
                · <?= e($r['created_at']) ?>
            </div>

            <?php // --- Actions ------------------------------------------------ ?>
            <div class="request-actions">
                <?php if ($isOpen && !$mine): ?>
                    <form method="post" action="<?= e(url('/requests/claim')) ?>" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button class="btn btn-sm btn-primary">I'll help</button>
                    </form>
                <?php endif; ?>

                <?php if ($mine && !$isClosed): ?>
                    <details class="fulfill">
                        <summary class="btn btn-sm btn-success">Mark fulfilled &amp; award XP</summary>
                        <form method="post" action="<?= e(url('/requests/fulfill')) ?>" class="stack fulfill-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">

                            <?php if (!empty($r['helper_id'])): ?>
                                <input type="hidden" name="helper_id" value="<?= (int) $r['helper_id'] ?>">
                                <p class="muted">Awarding <strong><?= e($r['helper_name']) ?></strong>.</p>
                            <?php else: ?>
                                <label>Who helped you?
                                    <?= helper_select() ?>
                                </label>
                            <?php endif; ?>

                            <label>How hard was it?
                                <select name="tier" class="tier-select" required>
                                    <?php foreach (xp_tiers() as $key => $t): ?>
                                        <option value="<?= e($key) ?>" data-perhour="<?= $t['per_hour'] ? '1' : '0' ?>">
                                            <?= e($t['label']) ?> — <?= (int) $t['xp'] ?> XP<?= $t['per_hour'] ? '/hr' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label class="hours-field" hidden>Hours taught
                                <input type="number" name="hours" min="0.5" max="24" step="0.5" value="1">
                            </label>
                            <button class="btn btn-sm btn-success">Confirm &amp; award</button>
                        </form>
                    </details>

                    <form method="post" action="<?= e(url('/requests/cancel')) ?>" class="inline"
                          onsubmit="return confirm('Cancel this request?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button class="btn btn-sm btn-ghost">Cancel</button>
                    </form>
                <?php endif; ?>

                <?php if ($iHelp && $isClaim): ?>
                    <span class="muted">You're on it — waiting for <?= e($r['requester_name']) ?> to confirm.</span>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</section>

<?php
/** A <select> of all other members (for awarding when nobody claimed). */
function helper_select(): string
{
    $me = (int) current_user()['id'];
    $stmt = db()->prepare('SELECT id, name FROM users WHERE id != ? ORDER BY name');
    $stmt->execute([$me]);
    $out = '<select name="helper_id" required><option value="">— pick someone —</option>';
    foreach ($stmt->fetchAll() as $u) {
        $out .= '<option value="' . (int) $u['id'] . '">' . e($u['name']) . '</option>';
    }
    return $out . '</select>';
}
?>
