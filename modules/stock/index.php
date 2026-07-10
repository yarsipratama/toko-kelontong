<?php
require_once '../../config/database.php';
require_once '../../config/session.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $produk_id = (int)$_POST['produk_id']; $tipe = escape($_POST['tipe']); $qty = (int)$_POST['qty'];
    $keterangan = escape($_POST['keterangan']); $user_id = $_SESSION['user_id'];
    if ($tipe === 'keluar') {
        $cek = fetch_assoc(query("SELECT stok FROM products WHERE id_products=$produk_id"));
        if ($cek['stok'] < $qty) { header('Location: index.php?msg=stokless'); exit; }
        query("UPDATE products SET stok = stok - $qty WHERE id_products=$produk_id");
    } else { query("UPDATE products SET stok = stok + $qty WHERE id_products=$produk_id"); }
    query("INSERT INTO stock_mutations (produk_id,tipe,qty,keterangan,user_id) VALUES ($produk_id,'$tipe',$qty,'$keterangan',$user_id)");
    header('Location: index.php?msg=success'); exit;
}
$mutations = fetch_all(query("SELECT sm.*, p.kode, p.nama as produk, u.nama_lengkap FROM stock_mutations sm JOIN products p ON sm.produk_id=p.id_products JOIN users u ON sm.user_id=u.user_id ORDER BY sm.created_at DESC LIMIT 50"));
$products = fetch_all(query("SELECT id_products as id,kode,nama,stok FROM products ORDER BY nama ASC"));
$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
include '../../layouts/header.php'; include '../../layouts/sidebar.php';
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-warehouse text-primary mr-2"></i>Stok</h1>
    <button class="btn btn-success" data-toggle="modal" data-target="#modalMutasi"><i class="fas fa-plus mr-1"></i>Mutasi Stok</button>
</div>

<?php if ($msg == 'success'): ?><div class="alert alert-success alert-dismissible fade show">Mutasi berhasil.<button type="button" class="close" data-dismiss="alert">&times;</button></div><?php endif; ?>
<?php if ($msg == 'stokless'): ?><div class="alert alert-danger alert-dismissible fade show">Stok tidak cukup!<button type="button" class="close" data-dismiss="alert">&times;</button></div><?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Riwayat Mutasi Stok</h6></div>
    <div class="card-body"><div class="table-responsive">
        <table class="table table-bordered table-datatable" width="100%">
            <thead><tr><th>Waktu</th><th>Produk</th><th>Tipe</th><th>Qty</th><th>Keterangan</th><th>User</th></tr></thead>
            <tbody><?php foreach ($mutations as $m): ?>
                <tr><td><?= date('d/m/Y H:i',strtotime($m['created_at'])) ?></td><td><?= $m['kode'] ?> - <?= $m['produk'] ?></td>
                <td><span class="badge badge-<?= $m['tipe']=='masuk'?'success':'danger' ?>"><?= ucfirst($m['tipe']) ?></span></td>
                <td><?= $m['qty'] ?></td><td><?= $m['keterangan']?:'-' ?></td><td><?= $m['nama_lengkap'] ?></td></tr>
            <?php endforeach; if(!count($mutations)): ?><tr><td colspan="6" class="text-center text-muted">Belum ada mutasi</td></tr><?php endif; ?></tbody>
        </table>
    </div></div>
</div>

<div class="modal fade" id="modalMutasi"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Mutasi Stok</h5><button class="close" data-dismiss="modal">&times;</button></div>
    <form method="POST"><div class="modal-body">
        <div class="form-group"><label>Produk</label><select name="produk_id" class="form-control" required><option value="">-- Pilih --</option>
            <?php foreach ($products as $p): ?><option value="<?= $p['id'] ?>"><?= $p['kode'] ?> - <?= $p['nama'] ?> (Stok: <?= $p['stok'] ?>)</option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Tipe</label><select name="tipe" class="form-control" required><option value="masuk">Masuk</option><option value="keluar">Keluar</option></select></div>
        <div class="row"><div class="col-md-6 form-group"><label>Jumlah</label><input type="number" name="qty" class="form-control" min="1" required></div>
        <div class="col-md-6 form-group"><label>Keterangan</label><input type="text" name="keterangan" class="form-control" placeholder="dari supplier"></div></div>
    </div><div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div></form>
</div></div></div>

<?php include '../../layouts/footer.php'; ?>
