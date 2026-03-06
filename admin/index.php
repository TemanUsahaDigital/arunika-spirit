<?php
require_once __DIR__ . '/config.php';

$page = $_GET['page'] ?? (is_logged_in() ? 'dashboard' : 'login');
$allowed = ['login', 'logout', 'dashboard', 'produk', 'testimoni', 'kontak', 'change-password'];

if (!in_array($page, $allowed)) {
    $page = 'dashboard';
}

if ($page === 'logout') {
    session_destroy();
    header('Location: index.php?page=login');
    exit;
}

if ($page !== 'login') {
    require_login();
}

$page_file = str_replace('-', '_', $page);
include __DIR__ . '/' . $page_file . '.php';
