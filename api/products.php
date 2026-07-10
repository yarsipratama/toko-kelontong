<?php
require_once '../config/database.php';
require_once '../config/session.php';
require_login();

header('Content-Type: application/json');

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action === 'search') {
    $keyword = isset($_GET['keyword']) ? escape($_GET['keyword']) : '';
    if (strlen($keyword) < 2) {
        echo json_encode([]);
        exit;
    }
    $sql = "SELECT p.id_products as id, p.kode, p.nama, p.kategori_id, p.harga_beli, p.harga_jual, p.stok, p.stok_minimum, p.created_at, p.updated_at, c.nama as kategori FROM products p JOIN categories c ON p.kategori_id = c.id WHERE p.kode LIKE '%$keyword%' OR p.nama LIKE '%$keyword%' ORDER BY p.nama ASC LIMIT 20";
    $result = query($sql);
    $products = fetch_all($result);
    echo json_encode($products);
    exit;
}

if ($action === 'get') {
    $id = (int)$_GET['id'];
    $result = query("SELECT p.id_products as id, p.kode, p.nama, p.kategori_id, p.harga_beli, p.harga_jual, p.stok, p.stok_minimum, p.created_at, p.updated_at, c.nama as kategori FROM products p JOIN categories c ON p.kategori_id = c.id WHERE p.id_products = $id");
    $product = fetch_assoc($result);
    echo json_encode($product ?: []);
    exit;
}

echo json_encode(['error' => 'Invalid action']);
