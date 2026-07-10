<?php
require_once '../config/database.php';
require_once '../config/session.php';
require_login();

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action === 'store') {
    $items = json_decode($_POST['items'], true);
    $total = (float)$_POST['total'];
    $bayar = (float)$_POST['bayar'];
    $user_id = (int)$_POST['user_id'];
    $kembalian = $bayar - $total;
    $pelanggan_id = isset($_POST['pelanggan_id']) ? (int)$_POST['pelanggan_id'] : 1;

    if (empty($items) || $total <= 0) {
        header('Location: ../modules/transactions/index.php?msg=error');
        exit;
    }

    $no_transaksi = 'TRX-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));

    query("INSERT INTO transactions (no_transaksi, user_id, pelanggan_id, total, bayar, kembalian) VALUES ('$no_transaksi', $user_id, $pelanggan_id, $total, $bayar, $kembalian)");
    $transaksi_id = insert_id();

    foreach ($items as $item) {
        $produk_id = (int)$item['produk_id'];
        $qty = (int)$item['qty'];
        $harga = (float)$item['harga'];
        $subtotal = (float)$item['subtotal'];

        query("INSERT INTO transaction_items (transaksi_id, produk_id, qty, harga, subtotal) VALUES ($transaksi_id, $produk_id, $qty, $harga, $subtotal)");
        query("UPDATE products SET stok = stok - $qty WHERE id_products = $produk_id");
        query("INSERT INTO stock_mutations (produk_id, tipe, qty, keterangan, user_id) VALUES ($produk_id, 'keluar', $qty, 'Transaksi $no_transaksi', $user_id)");
    }

    header('Location: ../modules/transactions/detail.php?id=' . $transaksi_id . '&msg=success');
    exit;
}

if ($action === 'update') {
    $transaksi_id = (int)$_POST['transaksi_id'];
    $items = json_decode($_POST['items'], true);
    $total = (float)$_POST['total'];
    $bayar = (float)$_POST['bayar'];
    $user_id = (int)$_POST['user_id'];
    $kembalian = $bayar - $total;
    $pelanggan_id = isset($_POST['pelanggan_id']) ? (int)$_POST['pelanggan_id'] : 1;

    if (empty($items) || $total <= 0) {
        header("Location: ../modules/transactions/edit.php?id=$transaksi_id&msg=error");
        exit;
    }

    $old_items = fetch_all(query("SELECT * FROM transaction_items WHERE transaksi_id=$transaksi_id"));
    foreach ($old_items as $old) {
        query("UPDATE products SET stok = stok + {$old['qty']} WHERE id_products = {$old['produk_id']}");
    }

    $no_transaksi = fetch_assoc(query("SELECT no_transaksi FROM transactions WHERE id=$transaksi_id"))['no_transaksi'];

    query("DELETE FROM transaction_items WHERE transaksi_id=$transaksi_id");

    foreach ($items as $item) {
        $produk_id = (int)$item['produk_id'];
        $qty = (int)$item['qty'];
        $harga = (float)$item['harga'];
        $subtotal = (float)$item['subtotal'];

        query("INSERT INTO transaction_items (transaksi_id, produk_id, qty, harga, subtotal) VALUES ($transaksi_id, $produk_id, $qty, $harga, $subtotal)");
        query("UPDATE products SET stok = stok - $qty WHERE id_products = $produk_id");
        query("INSERT INTO stock_mutations (produk_id, tipe, qty, keterangan, user_id) VALUES ($produk_id, 'keluar', $qty, 'Edit transaksi $no_transaksi', $user_id)");
    }

    query("UPDATE transactions SET pelanggan_id=$pelanggan_id, total=$total, bayar=$bayar, kembalian=$kembalian WHERE id=$transaksi_id");

    header("Location: ../modules/transactions/detail.php?id=$transaksi_id&msg=updated");
    exit;
}

echo json_encode(['error' => 'Invalid action']);
