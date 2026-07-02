<?php /** @var array $listings */ ?>
<?php $me = (int) current_user()['id']; ?>
<h1 class="page-title">Marketplace</h1>

<section class="card">
    <h2>Offer a service</h2>
    <form method="post" action="<?= e(url('/marketplace')) ?>" class="stack">
        <?= csrf_field() ?>
        <label>What can you do?
            <input type="text" name="title" required maxlength="140"
                   placeholder="e.g. Logo &amp; brand design">
        </label>
        <label>Describe it / your portfolio
            <textarea name="description" rows="3" required
                      placeholder="What you offer, experience, past work…"></textarea>
        </label>
        <label>Portfolio link <span class="muted">(optional)</span>
            <input type="url" name="portfolio_url" maxlength="300"
                   placeholder="https://…">
        </label>
        <div class="price-fields">
            <label>Price from <span class="muted">(optional)</span>
                <input type="number" name="price_min" min="0" step="1" placeholder="0">
            </label>
            <label>Price to <span class="muted">(optional)</span>
                <input type="number" name="price_max" min="0" step="1" placeholder="0">
            </label>
        </div>
        <button class="btn btn-primary">Post listing</button>
    </form>
</section>

<section class="listing-grid">
    <?php if (!$listings): ?>
        <p class="muted">No listings yet. Be the first to offer something.</p>
    <?php endif; ?>

    <?php foreach ($listings as $l): ?>
        <?php $canDelete = (int) $l['user_id'] === $me || is_admin(); ?>
        <article class="card listing" id="listing-<?= (int) $l['id'] ?>">
            <div class="card-head">
                <h3><?= e($l['title']) ?></h3>
                <span class="listing-price"><?= e(price_range_label($l['price_min'], $l['price_max'])) ?></span>
            </div>
            <p><?= nl2br(e($l['description'])) ?></p>
            <?php if ($l['portfolio_url'] !== ''): ?>
                <p><a href="<?= e($l['portfolio_url']) ?>" target="_blank" rel="noopener noreferrer">View portfolio ↗</a></p>
            <?php endif; ?>

            <div class="listing-foot">
                <span class="meta">by <?= e($l['author']) ?> · <?= e($l['created_at']) ?></span>

                <div class="react-bar" data-type="listing" data-id="<?= (int) $l['id'] ?>">
                    <form method="post" action="<?= e(url('/react')) ?>" class="inline react-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="target_type" value="listing">
                        <input type="hidden" name="target_id" value="<?= (int) $l['id'] ?>">
                        <input type="hidden" name="value" value="1">
                        <input type="hidden" name="return" value="/marketplace">
                        <button class="react-btn like<?= (int) $l['mine'] === 1 ? ' active' : '' ?>"
                                data-value="1" aria-label="Like this listing">
                            ▲ <span class="react-count" data-kind="likes"><?= (int) $l['likes'] ?></span>
                        </button>
                    </form>
                    <form method="post" action="<?= e(url('/react')) ?>" class="inline react-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="target_type" value="listing">
                        <input type="hidden" name="target_id" value="<?= (int) $l['id'] ?>">
                        <input type="hidden" name="value" value="-1">
                        <input type="hidden" name="return" value="/marketplace">
                        <button class="react-btn dislike<?= (int) $l['mine'] === -1 ? ' active' : '' ?>"
                                data-value="-1" aria-label="Dislike this listing">
                            ▼ <span class="react-count" data-kind="dislikes"><?= (int) $l['dislikes'] ?></span>
                        </button>
                    </form>
                </div>

                <?php if ($canDelete): ?>
                    <form method="post" action="<?= e(url('/marketplace/delete')) ?>" class="inline"
                          onsubmit="return confirm('Delete this listing?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
                        <button class="btn btn-sm btn-ghost">Delete</button>
                    </form>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</section>
