<?php
declare(strict_types=1);

/**
 * Marketplace: members advertise a skill/service with an optional price range.
 * Listings carry like/dislike reactions (see reactions_controller.php) and are
 * ranked by net score. Posting a listing awards a small amount of XP.
 */

const XP_LISTING_POST = 10;

function show_marketplace(): void
{
    require_login();
    $uid = (int) current_user()['id'];

    $listings = db()->query(
        'SELECT l.*, u.name AS author
         FROM marketplace_listings l
         JOIN users u ON u.id = l.user_id'
    )->fetchAll();

    // Attach like/dislike counts + this user\'s own reaction, then rank by score.
    $ids  = array_column($listings, 'id');
    $rmap = reaction_map('listing', array_map('intval', $ids), $uid);
    foreach ($listings as &$l) {
        $r = $rmap[(int) $l['id']] ?? ['likes' => 0, 'dislikes' => 0, 'mine' => 0];
        $l['likes']    = $r['likes'];
        $l['dislikes'] = $r['dislikes'];
        $l['mine']     = $r['mine'];
        $l['score']    = $r['likes'] - $r['dislikes'];
    }
    unset($l);

    usort($listings, static function (array $a, array $b): int {
        return $b['score'] <=> $a['score'] ?: $b['id'] <=> $a['id'];
    });

    view('marketplace/index', compact('listings'), 'Marketplace');
}

function create_listing(): void
{
    require_login();
    csrf_verify();

    $title = post('title');
    $desc  = post('description');
    $urlIn = post('portfolio_url');

    if ($title === '' || $desc === '') {
        flash('Title and description are required.', 'error');
        redirect(url('/marketplace'));
    }

    // Optional portfolio URL — accept only http(s), otherwise drop it.
    if ($urlIn !== '' && !filter_var($urlIn, FILTER_VALIDATE_URL)) {
        flash('Portfolio link must be a valid URL.', 'error');
        redirect(url('/marketplace'));
    }

    [$min, $max] = normalize_price_range($_POST['price_min'] ?? '', $_POST['price_max'] ?? '');

    $stmt = db()->prepare(
        'INSERT INTO marketplace_listings
            (user_id, title, description, portfolio_url, price_min, price_max)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([(int) current_user()['id'], $title, $desc, $urlIn, $min, $max]);

    award_xp((int) current_user()['id'], XP_LISTING_POST, 'Posted a marketplace listing');

    flash('Listing posted. (+' . XP_LISTING_POST . ' XP)');
    redirect(url('/marketplace'));
}

function delete_listing(): void
{
    require_login();
    csrf_verify();

    $id  = (int) ($_POST['id'] ?? 0);
    $uid = (int) current_user()['id'];

    $stmt = db()->prepare('SELECT user_id FROM marketplace_listings WHERE id = ?');
    $stmt->execute([$id]);
    $owner = $stmt->fetchColumn();

    if ($owner === false || ((int) $owner !== $uid && !is_admin())) {
        flash('Not allowed.', 'error');
        redirect(url('/marketplace'));
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare("DELETE FROM reactions WHERE target_type = 'listing' AND target_id = ?")
            ->execute([$id]);
        $pdo->prepare('DELETE FROM marketplace_listings WHERE id = ?')->execute([$id]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }

    flash('Listing removed.');
    redirect(url('/marketplace'));
}

/**
 * Coerce two raw price inputs into a sane [min, max] pair of non-negative ints
 * (or nulls). Blank stays null; a reversed range is swapped.
 */
function normalize_price_range($minRaw, $maxRaw): array
{
    $min = (is_string($minRaw) && trim($minRaw) !== '') ? max(0, (int) $minRaw) : null;
    $max = (is_string($maxRaw) && trim($maxRaw) !== '') ? max(0, (int) $maxRaw) : null;

    if ($min !== null && $max !== null && $min > $max) {
        [$min, $max] = [$max, $min];
    }
    return [$min, $max];
}
