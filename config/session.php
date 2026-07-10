<?php
session_start();

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function is_kasir() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'kasir';
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: ' . base_url() . 'login.php');
        exit;
    }
}

function require_admin() {
    require_login();
    if (!is_admin()) {
        echo '<script>alert("Akses ditolak! Halaman ini hanya untuk Admin."); window.location.href="' . base_url() . 'index.php";</script>';
        exit;
    }
}

function base_url() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $doc_root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
    $file_path = str_replace('\\', '/', __FILE__);
    $relative = str_replace($doc_root, '', $file_path);
    $project = dirname(dirname($relative));
    return rtrim($protocol . '://' . $host . $project, '/') . '/';
}
