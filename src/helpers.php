<?php
declare(strict_types=1);

/** HTML-escape for safe output. Use on EVERYTHING that came from a user. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Send a redirect and stop. */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/** Base path the app is mounted under (handles deployment in a subfolder). */
function base_path(): string
{
    // SCRIPT_NAME is like "/sub/public/index.php"; strip the trailing file.
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    return $dir === '' ? '' : $dir;
}

/** Build an absolute app URL from a route path. */
function url(string $path = '/'): string
{
    return base_path() . $path;
}

/* ------------------------------------------------------------------ */
/* Flash messages (one-shot notices surviving a single redirect)       */
/* ------------------------------------------------------------------ */

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $flashes;
}

/* ------------------------------------------------------------------ */
/* CSRF protection                                                      */
/* ------------------------------------------------------------------ */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Verify the token on any state-changing (POST) request; abort on mismatch. */
function csrf_verify(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Session expired or invalid request token. Please go back and retry.');
    }
}

/* ------------------------------------------------------------------ */
/* View rendering + JSON responses                                      */
/* ------------------------------------------------------------------ */

/** Render a view inside the shared layout. $title/$content available to layout. */
function view(string $template, array $data = [], ?string $title = null): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require dirname(__DIR__) . '/views/' . $template . '.php';
    $content = ob_get_clean();
    require dirname(__DIR__) . '/views/layout.php';
}

function json_out(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

/** Read a trimmed POST field. */
function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

/* ------------------------------------------------------------------ */
/* Settings (key/value store)                                           */
/* ------------------------------------------------------------------ */

function setting_get(string $key, ?string $default = null): ?string
{
    $stmt = db()->prepare('SELECT value FROM settings WHERE key = ?');
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    return $val === false ? $default : (string) $val;
}

function setting_set(string $key, string $value): void
{
    // Update-or-insert without relying on UPSERT (works on any SQLite version).
    $upd = db()->prepare('UPDATE settings SET value = ? WHERE key = ?');
    $upd->execute([$value, $key]);
    if ($upd->rowCount() === 0) {
        $ins = db()->prepare('INSERT INTO settings (key, value) VALUES (?, ?)');
        $ins->execute([$key, $value]);
    }
}

/* ------------------------------------------------------------------ */
/* Formatting helpers                                                   */
/* ------------------------------------------------------------------ */

/** Human label for a nullable marketplace price range. Shared by views. */
function price_range_label($min, $max): string
{
    $min = ($min === null || $min === '') ? null : (int) $min;
    $max = ($max === null || $max === '') ? null : (int) $max;

    if ($min === null && $max === null) {
        return 'Ask';
    }
    if ($min !== null && $max !== null) {
        return $min === $max ? '$' . $min : '$' . $min . '–$' . $max;
    }
    return $min !== null ? 'From $' . $min : 'Up to $' . $max;
}
