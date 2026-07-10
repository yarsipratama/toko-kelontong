<?php
require_once '../../config/database.php';
require_once '../../config/session.php';
require_login();

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="laporan-lengkap-toko-kelontong-' . date('Y-m-d') . '.xls"');
header('Cache-Control: max-age=0');

$total_produk = fetch_assoc(query("SELECT COUNT(*) as total FROM products"))['total'];
$total_kategori = fetch_assoc(query("SELECT COUNT(*) as total FROM categories"))['total'];
$total_transaksi = fetch_assoc(query("SELECT COUNT(*) as total FROM transactions"))['total'];
$total_pendapatan = fetch_assoc(query("SELECT SUM(total) as total FROM transactions"))['total'] ?? 0;
$total_modal = fetch_assoc(query("SELECT COALESCE(SUM(p.harga_beli * ti.qty),0) as total FROM transaction_items ti JOIN products p ON ti.produk_id = p.id_products"))['total'];
$total_laba = $total_pendapatan - $total_modal;
$total_user = fetch_assoc(query("SELECT COUNT(*) as total FROM users"))['total'];

$chart_data = fetch_all(query("SELECT DATE(t.created_at) as tgl, SUM(t.total) as pendapatan, COALESCE(SUM(p.harga_beli * ti.qty),0) as modal FROM transactions t JOIN transaction_items ti ON ti.transaksi_id = t.id JOIN products p ON ti.produk_id = p.id_products WHERE t.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(t.created_at) ORDER BY tgl ASC"));
$stok_menipis = fetch_all(query("SELECT * FROM products WHERE stok <= stok_minimum ORDER BY stok ASC"));
$produk_all = fetch_all(query("SELECT p.*, c.nama as kategori FROM products p JOIN categories c ON p.kategori_id = c.id ORDER BY p.kode ASC"));
$kategori_all = fetch_all(query("SELECT * FROM categories ORDER BY nama ASC"));
$users_all = fetch_all(query("SELECT user_id, username, nama_lengkap, role, created_at FROM users ORDER BY nama_lengkap ASC"));
$transaksi_all = fetch_all(query("SELECT t.*, u.nama_lengkap FROM transactions t JOIN users u ON t.user_id = u.user_id ORDER BY t.created_at DESC LIMIT 50"));
$produk_terlaris = fetch_all(query("SELECT p.nama,p.kode,SUM(ti.qty) as total_qty,SUM(ti.subtotal) as total_sub FROM transaction_items ti JOIN products p ON ti.produk_id=p.id_products JOIN transactions t ON ti.transaksi_id=t.id GROUP BY ti.produk_id ORDER BY total_qty DESC LIMIT 10"));
?>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<style>
    table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11px; }
    th, td { border: 1px solid #999; padding: 4px 6px; text-align: left; }
    th { background: #4e73df; color: #fff; font-weight: bold; }
    .title { font-size: 18px; font-weight: bold; text-align: center; margin-bottom: 4px; }
    .subtitle { font-size: 12px; text-align: center; color: #666; margin-bottom: 16px; }
    .section-title { font-size: 14px; font-weight: bold; background: #e8e8e8; padding: 6px; margin-top: 16px; border: 1px solid #999; }
    .summary td { font-size: 12px; font-weight: bold; text-align: center; }
    .text-right { text-align: right; }
    .bg-warning { background: #fff3cd; }
</style>
</head>
<body>

<div class="title">LAPORAN LENGKAP TOKO KELONTONG</div>
<div class="subtitle">Dicetak: <?= date('d/m/Y H:i') ?></div>

<div class="section-title">A. RINGKASAN</div>
<table>
    <tr class="summary">
        <td style="background:#4e73df;color:#fff;width:11%">Produk<br><span style="font-size:18px"><?= $total_produk ?></span></td>
        <td style="background:#1cc88a;color:#fff;width:11%">Kategori<br><span style="font-size:18px"><?= $total_kategori ?></span></td>
        <td style="background:#36b9cc;color:#fff;width:11%">Transaksi<br><span style="font-size:18px"><?= $total_transaksi ?></span></td>
        <td style="background:#f6c23e;color:#fff;width:14%">Pendapatan<br><span style="font-size:16px">Rp <?= number_format($total_pendapatan,0,',','.') ?></span></td>
        <td style="background:#e74a3b;color:#fff;width:11%">Modal<br><span style="font-size:16px">Rp <?= number_format($total_modal,0,',','.') ?></span></td>
        <td style="background:#1cc88a;color:#fff;width:14%">Laba<br><span style="font-size:16px">Rp <?= number_format($total_laba,0,',','.') ?></span></td>
        <td style="background:#e74a3b;color:#fff;width:8%">User<br><span style="font-size:18px"><?= $total_user ?></span></td>
    </tr>
</table>

<div class="section-title">B. GRAFIK PENJUALAN (7 HARI TERAKHIR)</div>
<table>
    <tr><th>No</th><th>Tanggal</th><th>Pendapatan</th><th>Modal</th><th>Laba</th></tr>
    <?php if (count($chart_data) > 0): $no=1; foreach ($chart_data as $d): $laba = $d['pendapatan'] - $d['modal']; ?>
    <tr><td><?= $no++ ?></td><td><?= date('d/m/Y', strtotime($d['tgl'])) ?></td>
        <td class="text-right">Rp <?= number_format($d['pendapatan'],0,',','.') ?></td>
        <td class="text-right">Rp <?= number_format($d['modal'],0,',','.') ?></td>
        <td class="text-right">Rp <?= number_format($laba,0,',','.') ?></td></tr>
    <?php endforeach; else: ?>
    <tr><td colspan="5" style="text-align:center">Tidak ada data</td></tr>
    <?php endif; ?>
</table>

<div class="section-title">C. STOK MENIPIS</div>
<table>
    <tr><th>No</th><th>Kode</th><th>Nama Produk</th><th>Stok</th><th>Stok Minimum</th></tr>
    <?php if (count($stok_menipis) > 0): $no=1; foreach ($stok_menipis as $p): ?>
    <tr class="bg-warning"><td><?= $no++ ?></td><td><?= $p['kode'] ?></td><td><?= $p['nama'] ?></td><td class="text-right"><?= $p['stok'] ?></td><td class="text-right"><?= $p['stok_minimum'] ?></td></tr>
    <?php endforeach; else: ?>
    <tr><td colspan="5" style="text-align:center">Semua stok aman</td></tr>
    <?php endif; ?>
</table>

<div class="section-title">D. DAFTAR PRODUK</div>
<table>
    <tr><th>No</th><th>Kode</th><th>Nama</th><th>Kategori</th><th>Harga Beli</th><th>Harga Jual</th><th>Stok</th></tr>
    <?php $no=1; foreach ($produk_all as $p): ?>
    <tr><td><?= $no++ ?></td><td><?= $p['kode'] ?></td><td><?= $p['nama'] ?></td><td><?= $p['kategori'] ?></td>
        <td class="text-right">Rp <?= number_format($p['harga_beli'],0,',','.') ?></td>
        <td class="text-right">Rp <?= number_format($p['harga_jual'],0,',','.') ?></td>
        <td class="text-right"><?= $p['stok'] ?></td></tr>
    <?php endforeach; ?>
</table>

<div class="section-title">E. DAFTAR KATEGORI</div>
<table>
    <tr><th>No</th><th>Nama Kategori</th></tr>
    <?php $no=1; foreach ($kategori_all as $k): ?>
    <tr><td><?= $no++ ?></td><td><?= $k['nama'] ?></td></tr>
    <?php endforeach; ?>
</table>

<div class="section-title">F. DAFTAR PENGGUNA</div>
<table>
    <tr><th>No</th><th>Nama</th><th>Username</th><th>Role</th><th>Bergabung</th></tr>
    <?php $no=1; foreach ($users_all as $u): ?>
    <tr><td><?= $no++ ?></td><td><?= $u['nama_lengkap'] ?></td><td><?= $u['username'] ?></td>
        <td><?= ucfirst($u['role']) ?></td><td><?= date('d/m/Y', strtotime($u['created_at'])) ?></td></tr>
    <?php endforeach; ?>
</table>

<div class="section-title">G. TRANSAKSI (50 TERAKHIR)</div>
<table>
    <tr><th>No</th><th>No. Transaksi</th><th>Kasir</th><th>Total</th><th>Bayar</th><th>Kembalian</th><th>Waktu</th></tr>
    <?php $no=1; foreach ($transaksi_all as $t): ?>
    <tr><td><?= $no++ ?></td><td><?= $t['no_transaksi'] ?></td><td><?= $t['nama_lengkap'] ?></td>
        <td class="text-right">Rp <?= number_format($t['total'],0,',','.') ?></td>
        <td class="text-right">Rp <?= number_format($t['bayar'],0,',','.') ?></td>
        <td class="text-right">Rp <?= number_format($t['kembalian'],0,',','.') ?></td>
        <td><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></td></tr>
    <?php endforeach; ?>
</table>

<div class="section-title">H. PRODUK TERLARIS</div>
<table>
    <tr><th>No</th><th>Kode</th><th>Nama</th><th>Terjual</th><th>Total</th></tr>
    <?php if (count($produk_terlaris) > 0): $no=1; foreach ($produk_terlaris as $p): ?>
    <tr><td><?= $no++ ?></td><td><?= $p['kode'] ?></td><td><?= $p['nama'] ?></td>
        <td class="text-right"><?= $p['total_qty'] ?></td>
        <td class="text-right">Rp <?= number_format($p['total_sub'],0,',','.') ?></td></tr>
    <?php endforeach; else: ?>
    <tr><td colspan="5" style="text-align:center">Belum ada penjualan</td></tr>
    <?php endif; ?>
</table>

</body>
</html>
