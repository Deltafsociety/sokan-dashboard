<?php
declare(strict_types=1);

function show_requests(): void
{
    require_login();
    $rows = db()->query(
        "SELECT hr.*, ru.name AS requester_name, hu.name AS helper_name
         FROM help_requests hr
         JOIN users ru ON ru.id = hr.requester_id
         LEFT JOIN users hu ON hu.id = hr.helper_id
         ORDER BY
            CASE hr.status WHEN 'open' THEN 0 WHEN 'claimed' THEN 1 ELSE 2 END,
            hr.created_at DESC"
    )->fetchAll();
    view('requests/index', ['requests' => $rows], 'Help requests');
}

function create_request(): void
{
    require_login();
    csrf_verify();

    $title = post('title');
    $description = post('description');
    if ($title === '' || $description === '') {
        flash('Title and description are required.', 'error');
        redirect(url('/requests'));
    }

    $stmt = db()->prepare(
        'INSERT INTO help_requests (requester_id, title, description) VALUES (?, ?, ?)'
    );
    $stmt->execute([(int) current_user()['id'], $title, $description]);

    flash('Your request is posted. Someone will jump in soon!');
    redirect(url('/requests'));
}

/** A member offers to help — claims an open request. */
function claim_request(): void
{
    require_login();
    csrf_verify();

    $id  = (int) ($_POST['id'] ?? 0);
    $uid = (int) current_user()['id'];
    $req = fetch_request($id);

    if (!$req) {
        flash('Request not found.', 'error');
        redirect(url('/requests'));
    }
    if ($req['status'] !== 'open') {
        flash('That request is no longer open.', 'error');
        redirect(url('/requests'));
    }
    if ((int) $req['requester_id'] === $uid) {
        flash("You can't claim your own request.", 'error');
        redirect(url('/requests'));
    }

    $stmt = db()->prepare(
        "UPDATE help_requests SET status = 'claimed', helper_id = ?
         WHERE id = ? AND status = 'open'"
    );
    $stmt->execute([$uid, $id]);

    flash("You're now helping with this request. Thanks!");
    redirect(url('/requests'));
}

/**
 * The requester confirms the help was given and awards XP.
 * They pick the difficulty tier (and hours for teaching). The helper defaults
 * to whoever claimed it, but the requester may also name a helper directly.
 */
function fulfill_request(): void
{
    require_login();
    csrf_verify();

    $id   = (int) ($_POST['id'] ?? 0);
    $uid  = (int) current_user()['id'];
    $tier = post('tier');
    $hours = (float) ($_POST['hours'] ?? 1);
    $helperId = (int) ($_POST['helper_id'] ?? 0);

    $req = fetch_request($id);
    if (!$req) {
        flash('Request not found.', 'error');
        redirect(url('/requests'));
    }
    // Guardrail: only the requester can fulfil their own request.
    if ((int) $req['requester_id'] !== $uid) {
        flash('Only the person who requested help can confirm it.', 'error');
        redirect(url('/requests'));
    }
    // Guardrail: can't fulfil twice.
    if (!in_array($req['status'], ['open', 'claimed'], true)) {
        flash('This request is already closed.', 'error');
        redirect(url('/requests'));
    }
    // Resolve the helper: named helper wins, else whoever claimed it.
    if ($helperId === 0) {
        $helperId = (int) ($req['helper_id'] ?? 0);
    }
    if ($helperId === 0) {
        flash('Pick who helped you before confirming.', 'error');
        redirect(url('/requests'));
    }
    // Guardrail: can't award XP to yourself.
    if ($helperId === $uid) {
        flash("You can't award XP to yourself.", 'error');
        redirect(url('/requests'));
    }
    if (!isset(xp_tiers()[$tier])) {
        flash('Choose a valid difficulty.', 'error');
        redirect(url('/requests'));
    }

    $amount = xp_amount_for($tier, $hours);
    $label  = xp_tiers()[$tier]['label'];

    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Close the request atomically; the WHERE guards against double-award.
        $upd = $pdo->prepare(
            "UPDATE help_requests
             SET status = 'fulfilled', helper_id = ?, fulfilled_at = datetime('now')
             WHERE id = ? AND status IN ('open','claimed')"
        );
        $upd->execute([$helperId, $id]);
        if ($upd->rowCount() === 0) {
            $pdo->rollBack();
            flash('This request was already closed.', 'error');
            redirect(url('/requests'));
        }

        award_xp($helperId, $amount, "Helped with: {$req['title']} ({$label})", $id);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }

    flash("Confirmed! Awarded {$amount} XP. 🎉");
    redirect(url('/requests'));
}

/** Requester cancels their own open/claimed request. */
function cancel_request(): void
{
    require_login();
    csrf_verify();

    $id  = (int) ($_POST['id'] ?? 0);
    $uid = (int) current_user()['id'];
    $req = fetch_request($id);

    if (!$req || (int) $req['requester_id'] !== $uid) {
        flash('Not allowed.', 'error');
        redirect(url('/requests'));
    }
    $stmt = db()->prepare(
        "UPDATE help_requests SET status = 'cancelled'
         WHERE id = ? AND status IN ('open','claimed')"
    );
    $stmt->execute([$id]);
    flash('Request cancelled.');
    redirect(url('/requests'));
}

function fetch_request(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM help_requests WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}
