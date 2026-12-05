<?php
// Shared setup: database connection, session and a few helpers used by every page.
session_start();

const DB_HOST = 'localhost';
const DB_NAME = 'maoa_airways';
const DB_USER = 'root';
const DB_PASS = '';          // Common Laragon default
const BUSINESS_ROWS = 3;     // rows 1-3 are business class
const BUSINESS_FACTOR = 1.8; // business costs 80% more
const SEAT_LETTERS = ['A', 'B', 'C', 'D', 'E', 'F'];

try {
    $db = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    if (basename($_SERVER['SCRIPT_NAME']) !== 'install.php') {
        die('Database not found. Start MySQL in Laragon, then open <a href="install.php">install.php</a> once.');
    }
}

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function user() { return $_SESSION['user'] ?? null; }

function require_login() {
    if (!user()) { header('Location: login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }
}

function require_admin() {
    require_login();
    if (user()['role'] !== 'admin') { header('Location: dashboard.php'); exit; }
}

function flash($msg = null, $type = 'ok') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function csrf_field() {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function check_csrf() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(400); die('Form expired, go back and try again.'); }
}

function seat_price($flight, $seat) {
    return (int)$seat <= BUSINESS_ROWS ? round($flight['price'] * BUSINESS_FACTOR) : (float)$flight['price'];
}

function money($n) { return number_format($n) . ' EGP'; }

function fdate($dt, $fmt = 'D j M, H:i') { return date($fmt, strtotime($dt)); }

function duration($from, $to) {
    $m = (strtotime($to) - strtotime($from)) / 60;
    return intdiv($m, 60) . 'h ' . str_pad($m % 60, 2, '0', STR_PAD_LEFT) . 'm';
}
