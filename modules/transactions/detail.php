<?php
require_once '../../config/database.php';
require_once '../../config/session.php';
require_login();

$id = (int)$_GET['id'];
$transaksi = fetch_assoc(query("SELECT t.*, u.nama_lengkap, p.nama as pelanggan FROM transactions t JOIN users u ON t.user_id=u.user_id LEFT JOIN pelanggan p ON t.pelanggan_id=p.id_pelanggan WHERE t.id=$id"));
if (!$transaksi) { header('Location: history.php'); exit; }
$items = fetch_all(query("SELECT ti.*, p.kode, p.nama FROM transaction_items ti JOIN products p ON ti.produk_id=p.id_products WHERE ti.transaksi_id=$id"));
$msg = isset($_GET['msg'])?$_GET['msg']:'';
include '../../layouts/header.php'; include '../../layouts/sidebar.php';
?>

<?php if ($msg=='success'): ?><div class="alert alert-success text-center py-3 font-weight-bold"><i class="fas fa-check-circle mr-1"></i>Transaksi berhasil!</div><?php endif; ?>

<div class="d-sm-flex align-items-center justify-content-between mb-4 no-print">
    <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-receipt text-primary mr-2"></i>Detail Transaksi</h1>
    <a href="history.php" class="btn btn-secondary"><i class="fas fa-arrow-left mr-1"></i>Kembali</a>
</div>

<div class="d-none d-print-block" style="text-align:center; font-family:'Courier New',monospace; font-size:10px; margin-bottom:8px;">
    <h2 style="font-size:14px; margin:0; font-weight:bold;">Warung Bu Putri</h2>
    <p style="margin:2px 0;">Kp. Tegal Indah 03/03</p>
    <hr style="border-top:1px dashed #000; margin:6px 0;">
    <p style="text-align:left; margin:2px 0;">No: <?= $transaksi['no_transaksi'] ?></p>
    <p style="text-align:left; margin:2px 0;">Tgl: <?= date('d/m/Y H:i',strtotime($transaksi['created_at'])) ?></p>
    <p style="text-align:left; margin:2px 0;">Kasir: <?= $transaksi['nama_lengkap'] ?></p>
    <p style="text-align:left; margin:2px 0;">Pelanggan: <?= $transaksi['pelanggan'] ?? 'Pelanggan Umum' ?></p>
    <hr style="border-top:1px dashed #000; margin:6px 0;">
</div>

<div class="card shadow mb-4">
    <div class="card-body">
        <div class="row mb-4 no-print">
            <div class="col-md-4"><strong>No:</strong> <?= $transaksi['no_transaksi'] ?></div>
            <div class="col-md-4"><strong>Tanggal:</strong> <?= date('d/m/Y H:i',strtotime($transaksi['created_at'])) ?></div>
            <div class="col-md-4"><strong>Kasir:</strong> <?= $transaksi['nama_lengkap'] ?></div>
            <div class="col-md-4"><strong>Pelanggan:</strong> <?= $transaksi['pelanggan'] ?? 'Pelanggan Umum' ?></div>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead><tr><th>Kode</th><th>Produk</th><th>Qty</th><th>Harga</th><th>Subtotal</th></tr></thead>
                <tbody><?php foreach ($items as $item): ?>
                    <tr><td><?= $item['kode'] ?></td><td><?= $item['nama'] ?></td><td><?= $item['qty'] ?></td>
                    <td>Rp <?= number_format($item['harga'],0,',','.') ?></td><td>Rp <?= number_format($item['subtotal'],0,',','.') ?></td></tr>
                <?php endforeach; ?></tbody>
                <tfoot><tr><td colspan="4" class="text-right font-weight-bold">Total</td><td class="font-weight-bold">Rp <?= number_format($transaksi['total'],0,',','.') ?></td></tr>
                <tr><td colspan="4" class="text-right">Bayar</td><td>Rp <?= number_format($transaksi['bayar'],0,',','.') ?></td></tr>
                <tr><td colspan="4" class="text-right">Kembalian</td><td class="text-success font-weight-bold">Rp <?= number_format($transaksi['kembalian'],0,',','.') ?></td></tr></tfoot>
            </table>
        </div>
        <div class="text-center mt-3 no-print"><button class="btn btn-primary" onclick="window.print()"><i class="fas fa-print mr-1"></i>Cetak Struk</button></div>
    </div>
</div>

<?php include '../../layouts/footer.php'; ?>
