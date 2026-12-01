<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/db.php';

if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_start();
}

function url(string $path = ''): string
{
    return APP_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function is_admin(): bool
{
    return ($_SESSION['role'] ?? '') === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect('auth/login.php');
    }
}

function require_guest(): void
{
    if (is_logged_in()) {
        redirect(is_admin() ? 'admin/index.php' : 'customer/dashboard.php');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Access denied.');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $sent = $_POST['csrf_token'] ?? '';
        if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
            http_response_code(419);
            exit('Invalid form token. Refresh and try again.');
        }
    }
}

/**
 * Normalizes a customer-submitted box code (strips hyphens/spaces, uppercases).
 */
function normalize_box_code(string $rawCode): string
{
    return strtoupper((string)preg_replace('/[\s-]+/', '', trim($rawCode)));
}

/**
 * Validates that a normalized box code is exactly 12 uppercase hexadecimal characters.
 */
function is_valid_box_code_format(string $normalizedCode): bool
{
    return preg_match('/^[A-F0-9]{12}$/', $normalizedCode) === 1;
}

/**
 * Formats a 12-character code into readable 4-character groups for display/CSV.
 */
function format_box_code(string $rawCode): string
{
    $clean = normalize_box_code($rawCode);
    if (strlen($clean) !== 12) {
        return $clean;
    }
    return substr($clean, 0, 4) . '-' . substr($clean, 4, 4) . '-' . substr($clean, 8, 4);
}

/**
 * Returns the current points balance for a user from the append-only ledger.
 */
function points_balance(int $uid, ?PDO $pdo = null): int
{
    $conn = $pdo ?? db();
    $s = $conn->prepare('SELECT COALESCE(SUM(points_change), 0) FROM points_ledger WHERE user_id = ?');
    $s->execute([$uid]);
    return (int)$s->fetchColumn();
}

function flash(string $key, ?string $value = null): ?string
{
    if ($value !== null) {
        $_SESSION['flash'][$key] = $value;
        return null;
    }
    $val = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $val;
}

function rate_limit(string $action, int $userId = 0, int $max = 10, int $minutes = 10): bool
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $pdo = db();
    $s = $pdo->prepare('SELECT attempts, window_started FROM rate_limits WHERE action_name = ? AND ip_address = ? AND user_id = ?');
    $s->execute([$action, $ip, $userId]);
    $row = $s->fetch();

    if (!$row || strtotime($row['window_started']) < time() - ($minutes * 60)) {
        $upsert = $pdo->prepare(
            'INSERT INTO rate_limits (action_name, ip_address, user_id, attempts, window_started)
             VALUES (?, ?, ?, 1, NOW())
             ON DUPLICATE KEY UPDATE attempts = 1, window_started = NOW()'
        );
        $upsert->execute([$action, $ip, $userId]);
        return true;
    }

    if ((int)$row['attempts'] >= $max) {
        return false;
    }

    $update = $pdo->prepare('UPDATE rate_limits SET attempts = attempts + 1 WHERE action_name = ? AND ip_address = ? AND user_id = ?');
    $update->execute([$action, $ip, $userId]);
    return true;
}
