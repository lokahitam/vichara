<?php
// functions.php
require_once __DIR__ . '/config.php';

/**
 * Create HMAC for email + survey_id (deterministic, not reversible)
 * Lowercase and trim email before hashing for normalized behavior.
 */
function hmac_email(string $email, int $survey_id): string {
    $data = strtolower(trim($email)) . '|' . $survey_id;
    return hash_hmac('sha256', $data, APP_SECRET);
}

/** CSRF helpers */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}
function check_csrf(?string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
}

/** Auth helpers */
function is_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}
function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}
function current_user_id(): int {
    return (int)($_SESSION['user_id'] ?? 0);
}

/** Quick escaping for HTML output */
function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Generate a URL-safe slug */
function make_slug(string $title): string {
    $slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower(trim($title)));
    $slug = trim($slug, '-');
    if ($slug === '') $slug = 's';
    // add random suffix to avoid collisions
    return $slug . '-' . bin2hex(random_bytes(3));
}
