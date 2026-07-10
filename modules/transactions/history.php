<?php
require_once '../../config/database.php';
require_once '../../config/session.php';
require_login();

if (isset($_GET['delete']) && is_admin()) {
    $id = (int)$_GET['delete'];
    $items = fetch_all(query("SELECT * FROM transaction_items WHERE transaksi_id=$id"));
    foreach ($items as $item) {
        query("UPDATE products SET stok = stok + {$item['qty']} WHERE id_products = {$item['produk_id']}");
        query("INSERT INTO stock_mutations (produk_id, tipe, qty, keterangan, user_id) VALUES ({$item['produk_id']}, 'masuk', {$item['qty']}, 'Void transaksi #$id', {$_SESSION['user_id']})");
    }
    query("DELETE FROM transactions WHERE id=$id");
    header('Location: history.php?msg=deleted'); exit;
}

$page = isset($_GET['page'])?(int)$_GET['page']:1; $limit=20; $offset=($page-1)*$limit;
$total_data = fetch_assoc(query("SELECT COUNT(*) as total FROM transactions"))['total'];
$total_page = ceil($total_data/$limit);
$transactions = fetch_all(query("SELECT t.*, u.nama_lengkap, p.nama as pelanggan FROM transactions t JOIN users u ON t.user_id=u.user_id LEFT JOIN pelanggan p ON t.pelanggan_id=p.id_pelanggan ORDER BY t.created_at DESC LIMIT $limit OFFSET $offset"));

$msg = isset($_GET['msg']) ? $_GET['msg'] : '';

include '../../layouts/header.php'; include '../../layouts/sidebar.php';
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-history text-primary mr-2"></i>Riwayat Transaksi</h1>
</div>

<?php if ($msg == 'deleted'): ?><div class="alert alert-success alert-dismissible fade show">Transaksi dihapus, stok dikembalikan.<button type="button" class="close" data-dismiss="alert">&times;</button></div><?php endif; ?>
<?php if ($msg == 'updated'): ?><div class="alert alert-success alert-dismissible fade show">Pembayaran berhasil diupdate.<button type="button" class="close" data-dismiss="alert">&times;</button></div><?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-body"><div class="table-responsive">
        <table class="table table-bordered" width="100%">
            <thead><tr><th>No. Transaksi</th><th>Tanggal</th><th>Kasir</th><th>Pelanggan</th><th>Total</th><th>Bayar</th><th>Kembalian</th><th>Aksi</th></tr></thead>
            <tbody><?php foreach ($transactions as $t): ?>
                <tr><td><?= $t['no_transaksi'] ?></td><td><?= date('d/m/Y H:i',strtotime($t['created_at'])) ?></td><td><?= $t['nama_lengkap'] ?></td>
                <td><?= $t['pelanggan'] ?? 'Pelanggan Umum' ?></td>
                <td>Rp <?= number_format($t['total'],0,',','.') ?></td><td>Rp <?= number_format($t['bayar'],0,',','.') ?></td><td>Rp <?= number_format($t['kembalian'],0,',','.') ?></td>
                <td>
                    <a href="detail.php?id=<?= $t['id'] ?>" class="btn btn-info btn-sm"><i class="fas fa-eye"></i></a>
                    <?php if (is_admin()): ?>
                    <a href="edit.php?id=<?= $t['id'] ?>" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i></a>
                    <a href="?delete=<?= $t['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin hapus transaksi ini? Stok akan dikembalikan.')"><i class="fas fa-trash"></i></a>
                    <?php endif; ?>
                </td></tr>
            <?php endforeach; if(!count($transactions)): ?><tr><td colspan="8" class="text-center text-muted py-3">Belum ada transaksi</td></tr><?php endif; ?></tbody>
        </table>
        <?php if ($total_page>1): ?>
        <nav><ul class="pagination justify-content-center mt-3"><?php for($i=1;$i<=$total_page;$i++): ?><li class="page-item <?= $i==$page?'active':'' ?>"><a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a></li><?php endfor; ?></ul></nav>
        <?php endif; ?>
    </div></div>
</div>

<?php include '../../layouts/footer.php'; ?>
