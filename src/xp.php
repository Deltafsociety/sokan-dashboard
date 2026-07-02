<?php
declare(strict_types=1);

/**
 * XP rules for the co-working space.
 *
 * Difficulty tiers map to fixed awards, except teaching which is per hour.
 */
const XP_SIMPLE   = 10;   // simple stuff
const XP_MEDIUM   = 20;   // medium stuff
const XP_PROBLEM  = 50;   // solved a problem
const XP_TEACHING = 100;  // per hour of teaching

/** The effective XP amount for a tier — an admin override, else the default. */
function xp_rule(string $tier, int $default): int
{
    $v = setting_get('xp_' . $tier);
    return ($v === null || $v === '') ? $default : max(0, (int) $v);
}

/** Human labels for the difficulty picker (amounts are admin-configurable). */
function xp_tiers(): array
{
    return [
        'simple'   => ['label' => 'Simple help',         'xp' => xp_rule('simple', XP_SIMPLE),     'per_hour' => false],
        'medium'   => ['label' => 'Medium help',         'xp' => xp_rule('medium', XP_MEDIUM),     'per_hour' => false],
        'problem'  => ['label' => 'Solved a problem',    'xp' => xp_rule('problem', XP_PROBLEM),    'per_hour' => false],
        'teaching' => ['label' => 'Teaching (per hour)', 'xp' => xp_rule('teaching', XP_TEACHING), 'per_hour' => true],
    ];
}

/** Compute the XP amount for a tier, given hours (only used for teaching). */
function xp_amount_for(string $tier, float $hours = 1.0): int
{
    $tiers = xp_tiers();
    if (!isset($tiers[$tier])) {
        return 0;
    }
    if ($tiers[$tier]['per_hour']) {
        $hours = max(0.5, min(24.0, $hours)); // clamp to a sane range
        return (int) round($tiers[$tier]['xp'] * $hours);
    }
    return $tiers[$tier]['xp'];
}

/** Append an XP award to the ledger. */
function award_xp(int $userId, int $amount, string $reason, ?int $requestId = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO xp_events (user_id, request_id, amount, reason) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $requestId, $amount, $reason]);
}

/** A user's total XP (sum of ledger). */
function user_total_xp(int $userId): int
{
    $stmt = db()->prepare('SELECT COALESCE(SUM(amount), 0) FROM xp_events WHERE user_id = ?');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Level from total XP. Simple escalating thresholds — level N needs
 * 100 * N * (N-1) / 2 ... but we keep it readable with a flat 100/level curve
 * that still feels rewarding for a co-working space.
 */
function xp_level(int $totalXp): int
{
    return 1 + intdiv(max(0, $totalXp), 100);
}

/** XP still needed to reach the next level (for a little progress hint). */
function xp_to_next_level(int $totalXp): int
{
    $level = xp_level($totalXp);
    $nextThreshold = $level * 100;
    return max(0, $nextThreshold - $totalXp);
}
