<?php
/** @var array $user @var int $totalXp @var int $level @var int $toNext @var int $rank
 *  @var array $myRequests @var array $helpingRequests @var array $announcements
 *  @var array $listings @var array $polls */
?>
<h1 class="page-title">Hey <?= e($user['name']) ?> 👋</h1>

<section class="stat-grid">
    <div class="card stat">
        <div class="stat-label">Total XP</div>
        <div class="stat-value"><?= (int) $totalXp ?></div>
    </div>
    <div class="card stat">
        <div class="stat-label">Level</div>
        <div class="stat-value"><?= (int) $level ?></div>
        <div class="stat-sub"><?= (int) $toNext ?> XP to next</div>
    </div>
    <div class="card stat">
        <div class="stat-label">Leaderboard rank</div>
        <div class="stat-value">#<?= (int) $rank ?></div>
    </div>
</section>

<div class="two-col">
    <section class="card">
        <div class="card-head">
            <h2>Your open requests</h2>
            <a class="btn btn-sm btn-primary" href="<?= e(url('/requests')) ?>">New request</a>
        </div>
        <?php if (!$myRequests): ?>
            <p class="muted">No open requests. Need a hand with something? Post a request.</p>
        <?php else: ?>
            <ul class="list">
                <?php foreach ($myRequests as $r): ?>
                    <li>
                        <a href="<?= e(url('/requests')) ?>"><?= e($r['title']) ?></a>
                        <span class="pill pill-<?= e($r['status']) ?>"><?= e($r['status']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($helpingRequests): ?>
            <h3 class="mt">You're helping with</h3>
            <ul class="list">
                <?php foreach ($helpingRequests as $r): ?>
                    <li>
                        <a href="<?= e(url('/requests')) ?>"><?= e($r['title']) ?></a>
                        <span class="muted">for <?= e($r['requester_name']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Latest from Soot</h2>
            <a class="btn btn-sm btn-ghost" href="<?= e(url('/announcements')) ?>">All</a>
        </div>
        <?php if (!$announcements): ?>
            <p class="muted">Nothing posted yet.</p>
        <?php else: ?>
            <ul class="feed">
                <?php foreach ($announcements as $a): ?>
                    <li>
                        <strong><?= e($a['title']) ?></strong>
                        <p><?= nl2br(e($a['body'])) ?></p>
                        <span class="meta"><?= e($a['author']) ?> · <?= e($a['created_at']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<div class="two-col">
    <section class="card">
        <div class="card-head">
            <h2>Marketplace</h2>
            <a class="btn btn-sm btn-primary" href="<?= e(url('/marketplace')) ?>">Offer a service</a>
        </div>
        <?php if (!$listings): ?>
            <p class="muted">No listings yet. Offer a skill and start earning XP.</p>
        <?php else: ?>
            <ul class="list">
                <?php foreach ($listings as $l): ?>
                    <li>
                        <a href="<?= e(url('/marketplace')) ?>#listing-<?= (int) $l['id'] ?>"><?= e($l['title']) ?></a>
                        <span class="level-badge"><?= e(price_range_label($l['price_min'], $l['price_max'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Open polls</h2>
            <a class="btn btn-sm btn-ghost" href="<?= e(url('/vote')) ?>">All</a>
        </div>
        <?php if (!$polls): ?>
            <p class="muted">No polls yet. Start one for the group.</p>
        <?php else: ?>
            <ul class="list">
                <?php foreach ($polls as $p): ?>
                    <li>
                        <a href="<?= e(url('/vote')) ?>#poll-<?= (int) $p['id'] ?>"><?= e($p['question']) ?></a>
                        <span class="pill <?= (int) $p['voted'] ? 'pill-fulfilled' : 'pill-open' ?>">
                            <?= (int) $p['voted'] ? 'voted' : (int) $p['total'] . ' vote' . ((int) $p['total'] === 1 ? '' : 's') ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
