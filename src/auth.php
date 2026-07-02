<?php
declare(strict_types=1);

/** The logged-in user row, or null. Cached per request. */
function current_user(): ?array
{
    static $cached = false;
    static $user = null;

    if ($cached) {
        return $user;
    }
    $cached = true;

    $id = $_SESSION['uid'] ?? null;
    if (!$id) {
        return $user = null;
    }
    $stmt = db()->prepare('SELECT id, name, email, role, created_at FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $user = $row ?: null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

/** Guard: redirect to login if not authenticated. */
function require_login(): void
{
    if (!is_logged_in()) {
        flash('Please log in to continue.', 'error');
        redirect(url('/login'));
    }
}

/** Guard: 403 if not an admin. */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Admins only.');
    }
}

/**
 * Register a new user. First-ever user becomes admin.
 * Returns [true, userId] or [false, errorMessage].
 */
function register_user(string $name, string $email, string $password): array
{
    $name  = trim($name);
    $email = strtolower(trim($email));

    if ($name === '' || $email === '' || $password === '') {
        return [false, 'All fields are required.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return [false, 'Please enter a valid email address.'];
    }
    if (strlen($password) < 8) {
        return [false, 'Password must be at least 8 characters.'];
    }

    $exists = db()->prepare('SELECT 1 FROM users WHERE email = ?');
    $exists->execute([$email]);
    if ($exists->fetchColumn()) {
        return [false, 'That email is already registered.'];
    }

    // First registered user is the admin.
    $count = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $role  = $count === 0 ? 'admin' : 'member';

    $stmt = db()->prepare(
        'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);

    return [true, (int) db()->lastInsertId()];
}

/** Verify credentials and start a session. Returns true on success. */
function login_user(string $email, string $password): bool
{
    $email = strtolower(trim($email));
    $stmt  = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($password, $row['password_hash'])) {
        return false;
    }

    // Prevent session fixation by regenerating on privilege change.
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $row['id'];
    return true;
}

function logout_user(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}
