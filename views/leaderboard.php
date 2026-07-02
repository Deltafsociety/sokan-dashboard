<?php /** @var array $rows @var int $meId */ ?>
<h1 class="page-title">🏆 Leaderboard</h1>

<section class="card">
    <table class="board">
        <thead>
            <tr><th>#</th><th>Member</th><th>Level</th><th>Helps</th><th class="right">XP</th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $i => $r): ?>
                <?php $isMe = (int) $r['id'] === $meId; ?>
                <tr class="<?= $isMe ? 'me' : '' ?>">
                    <td class="rank">
                        <?php $pos = $i + 1; ?>
                        <?= $pos === 1 ? '🥇' : ($pos === 2 ? '🥈' : ($pos === 3 ? '🥉' : $pos)) ?>
                    </td>
                    <td>
                        <?= e($r['name']) ?>
                        <?php if ($r['role'] === 'admin'): ?><span class="badge-admin">admin</span><?php endif; ?>
                        <?php if ($isMe): ?><span class="muted">(you)</span><?php endif; ?>
                    </td>
                    <td><span class="level-badge">Lv <?= xp_level((int) $r['xp']) ?></span></td>
                    <td><?= (int) $r['helps'] ?></td>
                    <td class="right xp"><?= (int) $r['xp'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?php $t = xp_tiers(); ?>
<p class="muted">Earn XP by helping: Simple <?= (int) $t['simple']['xp'] ?> · Medium <?= (int) $t['medium']['xp'] ?> · Solved a problem <?= (int) $t['problem']['xp'] ?> · Teaching <?= (int) $t['teaching']['xp'] ?>/hr.</p>
