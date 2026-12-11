<?php
// ---- Database settings: edit these ----
const DB_HOST = 'localhost';
const DB_NAME = 'food_delivery';
const DB_USER = 'root';
const DB_PASS = '';
const CURRENCY = 'Rs.';

ini_set('session.cookie_httponly', 1);
session_start();

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die('Database connection failed. Check config.php.');
}

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n) { return CURRENCY . ' ' . number_format((float)$n, 2); }
function redirect($url) { header("Location: $url"); exit; }
function user() { return $_SESSION['user'] ?? null; }
function is_admin() { return (user()['role'] ?? '') === 'admin'; }

function require_login() {
    if (!user()) { $_SESSION['flash'] = 'Log in to continue.'; redirect(base_url() . 'login.php'); }
}
function require_admin() { require_login(); if (!is_admin()) { http_response_code(403); die('Admins only.'); } }

function base_url() { return str_contains($_SERVER['PHP_SELF'], '/admin/') ? '../' : ''; }

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function check_csrf() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) die('Invalid request. Reload the page and try again.');
}
function flash() { $m = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $m; }

// Cart: [restaurant_id => int, items => [menu_item_id => qty]]
function cart() { return $_SESSION['cart'] ?? ['restaurant_id' => null, 'items' => []]; }
function cart_count() { return array_sum(cart()['items']); }
