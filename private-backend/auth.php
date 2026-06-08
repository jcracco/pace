<?php
function start_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function is_logged_in(): bool {
    start_session();
    return isset($_SESSION['user_id']);
}

function is_member_logged_in(int $team_id): bool {
    start_session();
    return isset($_SESSION['member_team_id']) && (int)$_SESSION['member_team_id'] === $team_id;
}

function require_login(): void {
    if (is_demo()) {
        start_session();
        if (!isset($_SESSION['user_id'])) respond_error('Not authenticated', 401);
        return;
    }
    if (!is_logged_in()) respond_error('Not authenticated', 401);
}

function require_login_or_member(): void {
    start_session();
    if (is_logged_in()) return;
    if (isset($_SESSION['member_team_id'])) return;
    if (is_demo() && isset($_SESSION['user_id'])) return;
    respond_error('Not authenticated', 401);
}

function current_user_id(): int {
    start_session();
    return (int)($_SESSION['user_id'] ?? 0);
}

function login(string $username, string $password): bool {
    $db   = get_db();
    $stmt = $db->prepare('SELECT id, password_hash FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) return false;

    start_session();
    session_regenerate_id(true);
    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $username;
    return true;
}

function logout(): void {
    start_session();
    session_destroy();
}

function is_demo(): bool {
    return defined('IS_DEMO_DOMAIN') &&
           isset($_SERVER['HTTP_HOST']) &&
           strpos($_SERVER['HTTP_HOST'], IS_DEMO_DOMAIN) !== false;
}
