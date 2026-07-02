<?php
/** @var array $users @var array $announcements @var array $requests
 *  @var array $tiers @var int $adminCount */
$meId = (int) current_user()['id'];
?>
<h1 class="page-title">🛠️ Admin panel</h1>

<!-- ============ XP reward rules ============ -->
<section class="card">
    <h2>XP reward amounts</h2>
    <p class="muted">Applies to future awards. Past awards keep their original value.</p>
    <form method="post" action="<?= e(url('/admin/xp-rules')) ?>" class="rules-grid">
        <?= csrf_field() ?>
        <label>Simple
            <input type="number" name="simple" min="0" value="<?= (int) $tiers['simple']['xp'] ?>">
        </label>
        <label>Medium
            <input type="number" name="medium" min="0" value="<?= (int) $tiers['medium']['xp'] ?>">
        </label>
        <label>Solved a problem
            <input type="number" name="problem" min="0" value="<?= (int) $tiers['problem']['xp'] ?>">
        </label>
        <label>Teaching (per hour)
            <input type="number" name="teaching" min="0" value="<?= (int) $tiers['teaching']['xp'] ?>">
        </label>
        <button class="btn btn-primary">Save amounts</button>
    </form>
</section>

<!-- ============ Members ============ -->
<section class="card">
    <h2>Members</h2>
    <table class="board">
        <thead>
            <tr><th>Name</th><th>Email</th><th>Role</th><th class="right">XP</th><th>Manage</th></tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <?php $isMe = (int) $u['id'] === $meId; ?>
            <tr class="<?= $isMe ? 'me' : '' ?>">
                <td><?= e($u['name']) ?><?= $isMe ? ' <span class="muted">(you)</span>' : '' ?></td>
                <td class="muted"><?= e($u['email']) ?></td>
                <td>
                    <?php if ($u['role'] === 'admin'): ?><span class="badge-admin">admin</span><?php else: ?>member<?php endif; ?>
                </td>
                <td class="right xp"><?= (int) $u['xp'] ?></td>
                <td>
                    <details>
                        <summary class="btn btn-sm btn-ghost">Manage</summary>
                        <div class="manage">
                            <!-- Adjust XP -->
                            <form method="post" action="<?= e(url('/admin/users/xp')) ?>" class="row-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                <input type="number" name="amount" placeholder="+/- XP" required style="max-width:110px">
                                <input type="text" name="reason" placeholder="reason (optional)">
                                <button class="btn btn-sm btn-success">Apply XP</button>
                            </form>

                            <!-- Role -->
                            <form method="post" action="<?= e(url('/admin/users/role')) ?>" class="row-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                <input type="hidden" name="role" value="<?= $u['role'] === 'admin' ? 'member' : 'admin' ?>">
                                <button class="btn btn-sm btn-ghost">
                                    <?= $u['role'] === 'admin' ? 'Demote to member' : 'Promote to admin' ?>
                                </button>
                            </form>

                            <!-- Reset password -->
                            <form method="post" action="<?= e(url('/admin/users/password')) ?>" class="row-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                <input type="password" name="password" placeholder="new password (min 8)" minlength="8" required>
                                <button class="btn btn-sm btn-ghost">Reset password</button>
                            </form>

                            <!-- Delete -->
                            <?php if (!$isMe): ?>
                                <form method="post" action="<?= e(url('/admin/users/delete')) ?>" class="row-form"
                                      onsubmit="return confirm('Delete <?= e($u['name']) ?> and all their data? This cannot be undone.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                    <button class="btn btn-sm btn-danger">Delete member</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </details>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<!-- ============ Soot (announcements) ============ -->
<section class="card">
    <h2>Soot</h2>
    <?php if (!$announcements): ?>
        <p class="muted">None.</p>
    <?php endif; ?>
    <?php foreach ($announcements as $a): ?>
        <div class="admin-row">
            <div class="admin-row-head">
                <strong><?= e($a['title']) ?></strong>
                <span class="meta"><?= e($a['author']) ?> · <?= e($a['created_at']) ?></span>
            </div>
            <details>
                <summary class="btn btn-sm btn-ghost">Edit / delete</summary>
                <form method="post" action="<?= e(url('/admin/announcements/update')) ?>" class="stack edit-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                    <input type="text" name="title" value="<?= e($a['title']) ?>" required>
                    <textarea name="body" rows="3" required><?= e($a['body']) ?></textarea>
                    <div class="row-form">
                        <button class="btn btn-sm btn-primary">Save</button>
                    </div>
                </form>
                <form method="post" action="<?= e(url('/admin/announcements/delete')) ?>"
                      onsubmit="return confirm('Delete this post?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                    <button class="btn btn-sm btn-danger">Delete</button>
                </form>
            </details>
        </div>
    <?php endforeach; ?>
</section>

<!-- ============ Requests ============ -->
<section class="card">
    <h2>Help requests</h2>
    <?php if (!$requests): ?>
        <p class="muted">None.</p>
    <?php endif; ?>
    <?php foreach ($requests as $r): ?>
        <div class="admin-row">
            <div class="admin-row-head">
                <strong><?= e($r['title']) ?></strong>
                <span class="pill pill-<?= e($r['status']) ?>"><?= e($r['status']) ?></span>
                <span class="meta">by <?= e($r['requester_name']) ?><?= $r['helper_name'] ? ' · helper: ' . e($r['helper_name']) : '' ?></span>
            </div>
            <details>
                <summary class="btn btn-sm btn-ghost">Edit / delete</summary>
                <form method="post" action="<?= e(url('/admin/requests/update')) ?>" class="stack edit-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <input type="text" name="title" value="<?= e($r['title']) ?>" required>
                    <textarea name="description" rows="3" required><?= e($r['description']) ?></textarea>
                    <label>Status
                        <select name="status">
                            <?php foreach (['open', 'claimed', 'fulfilled', 'cancelled'] as $s): ?>
                                <option value="<?= $s ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <div class="row-form">
                        <button class="btn btn-sm btn-primary">Save</button>
                    </div>
                </form>
                <form method="post" action="<?= e(url('/admin/requests/delete')) ?>"
                      onsubmit="return confirm('Delete this request? XP already awarded for it is kept.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <button class="btn btn-sm btn-danger">Delete</button>
                </form>
            </details>
        </div>
    <?php endforeach; ?>
</section>

<!-- ============ Chat moderation ============ -->
<section class="card">
    <h2>Chat moderation</h2>
    <p class="muted">Latest messages. Deleting one removes it for everyone.</p>
    <?php if (!$chatMessages): ?>
        <p class="muted">No messages.</p>
    <?php endif; ?>
    <?php foreach ($chatMessages as $m): ?>
        <div class="admin-row">
            <div class="admin-row-head">
                <strong><?= e($m['author']) ?></strong>
                <span class="meta"><?= e($m['created_at']) ?></span>
                <form method="post" action="<?= e(url('/admin/chat/delete')) ?>" class="inline"
                      onsubmit="return confirm('Delete this message?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                    <button class="btn btn-sm btn-danger">Delete</button>
                </form>
            </div>
            <p class="muted"><?= nl2br(e($m['body'])) ?></p>
        </div>
    <?php endforeach; ?>
</section>
