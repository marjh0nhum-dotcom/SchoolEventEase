<?php
// Application settings. Set APP_BASE_URL='' when hosted at the domain root,
// or '/folder-name' when hosted in a subdirectory.
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Manila');
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    if ($https) ini_set('session.cookie_secure', '1');
    session_start();
}
require_once __DIR__ . '/database.php';
if (!defined('APP_BASE_URL')) {
    $configuredBase = getenv('APP_BASE_URL');
    define('APP_BASE_URL', $configuredBase !== false ? rtrim($configuredBase, '/') : '/schooleventease');
}
function app_url($path = '') { return APP_BASE_URL . '/' . ltrim((string)$path, '/'); }
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function is_logged_in() { return isset($_SESSION['user']); }
function require_login() { if (!is_logged_in()) { header('Location: ' . app_url('login.php')); exit; } }
function require_admin() { require_login(); if (($_SESSION['user']['role'] ?? '') !== 'admin') { header('Location: ' . app_url('user/dashboard.php')); exit; } }
function csrf_token() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verify_csrf() { if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('Invalid request token. Please go back and try again.'); } }
function flash($message, $type='success') { $_SESSION['flash'] = ['message'=>$message, 'type'=>$type]; }
function show_flash() { if (!empty($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); echo '<div class="alert '.e($f['type']).'">'.e($f['message']).'</div>'; } }

// Mark registrations absent after the 20-minute time-in verification window closes.
function mark_expired_registrations_absent() {
    global $pdo;
    $sql = "UPDATE registrations r JOIN events e ON e.id = r.event_id
            SET r.status = 'absent'
            WHERE r.status = 'registered' AND r.time_in_at IS NULL
              AND TIMESTAMP(e.event_date, e.event_time) + INTERVAL 20 MINUTE <= ?";
    $statement = $pdo->prepare($sql);
    $statement->execute([date('Y-m-d H:i:s')]);
    return $statement->rowCount();
}
