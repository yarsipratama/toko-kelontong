<?php
require_once '../../config/database.php';
require_once '../../config/session.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    if ($action === 'create') {
        $kode = escape($_POST['kode']); $nama = escape($_POST['nama']); $kategori_id = (int)$_POST['kategori_id'];
        $harga_beli = str_replace(',','',$_POST['harga_beli']); $harga_jual = str_replace(',','',$_POST['harga_jual']);
        $stok = (int)$_POST['stok']; $stok_minimum = (int)$_POST['stok_minimum'];
        $check = query("SELECT id_products FROM products WHERE kode='$kode'");
        if ($check && $check->num_rows > 0) { header('Location: index.php?msg=exist'); exit; }
        query("INSERT INTO products (kode,nama,kategori_id,harga_beli,harga_jual,stok,stok_minimum) VALUES ('$kode','$nama',$kategori_id,$harga_beli,$harga_jual,$stok,$stok_minimum)");
        header('Location: index.php?msg=created'); exit;
    }
    if ($action === 'edit') {
        $id = (int)$_POST['id']; $kode = escape($_POST['kode']); $nama = escape($_POST['nama']); $kategori_id = (int)$_POST['kategori_id'];
        $harga_beli = str_replace(',','',$_POST['harga_beli']); $harga_jual = str_replace(',','',$_POST['harga_jual']);
        $stok_minimum = (int)$_POST['stok_minimum'];
        query("UPDATE products SET kode='$kode', nama='$nama', kategori_id=$kategori_id, harga_beli=$harga_beli, harga_jual=$harga_jual, stok_minimum=$stok_minimum WHERE id_products=$id");
        header('Location: index.php?msg=updated'); exit;
    }
}
if (isset($_GET['delete'])) { $id = (int)$_GET['delete']; query("DELETE FROM products WHERE id_products=$id"); header('Location: index.php?msg=deleted'); exit; }

$products = fetch_all(query("SELECT p.id_products as id, p.kode, p.nama, p.kategori_id, p.harga_beli, p.harga_jual, p.stok, p.stok_minimum, p.created_at, p.updated_at, c.nama as kategori FROM products p JOIN categories c ON p.kategori_id=c.id ORDER BY p.nama ASC"));
$categories = fetch_all(query("SELECT * FROM categories ORDER BY nama ASC"));
$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
include '../../layouts/header.php'; include '../../layouts/sidebar.php';
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-box text-primary mr-2"></i>Produk</h1>
    <button class="btn btn-primary" data-toggle="modal" data-target="#modalCreate"><i class="fas fa-plus mr-1"></i>Tambah</button>
</div>

<?php if ($msg == 'created'): ?><div class="alert alert-success alert-dismissible fade show">Produk ditambahkan.<button type="button" class="close" data-dismiss="alert">&times;</button></div><?php endif; ?>
<?php if ($msg == 'updated'): ?><div class="alert alert-success alert-dismissible fade show">Produk diupdate.<button type="button" class="close" data-dismiss="alert">&times;</button></div><?php endif; ?>
<?php if ($msg == 'deleted'): ?><div class="alert alert-success alert-dismissible fade show">Produk dihapus.<button type="button" class="close" data-dismiss="alert">&times;</button></div><?php endif; ?>
<?php if ($msg == 'exist'): ?><div class="alert alert-danger alert-dismissible fade show">Kode sudah digunakan!<button type="button" class="close" data-dismiss="alert">&times;</button></div><?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-body"><div class="table-responsive">
        <table class="table table-bordered table-datatable" width="100%">
            <thead><tr><th>Kode</th><th>Nama</th><th>Kategori</th><th>Harga Beli</th><th>Harga Jual</th><th>Stok</th><th>Min</th><th width="100">Aksi</th></tr></thead>
            <tbody><?php foreach ($products as $p): ?>
                <tr><td><?= $p['kode'] ?></td><td><?= $p['nama'] ?></td><td><?= $p['kategori'] ?></td>
                <td>Rp <?= number_format($p['harga_beli'],0,',','.') ?></td><td>Rp <?= number_format($p['harga_jual'],0,',','.') ?></td>
                <td><span class="badge badge-<?= $p['stok']<=$p['stok_minimum']?'danger':'success' ?>"><?= $p['stok'] ?></span></td><td><?= $p['stok_minimum'] ?></td>
                <td><button class="btn btn-warning btn-sm" onclick="editProduk(<?= $p['id'] ?>,'<?= addslashes($p['kode']) ?>','<?= addslashes($p['nama']) ?>',<?= $p['kategori_id'] ?>,<?= $p['harga_beli'] ?>,<?= $p['harga_jual'] ?>,<?= $p['stok_minimum'] ?>)" data-toggle="modal" data-target="#modalEdit"><i class="fas fa-edit"></i></button>
                <a href="?delete=<?= $p['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin?')"><i class="fas fa-trash"></i></a></td></tr>
            <?php endforeach; ?></tbody>
        </table>
    </div></div>
</div>

<div class="modal fade" id="modalCreate"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Tambah Produk</h5><button class="close" data-dismiss="modal">&times;</button></div>
    <form method="POST"><input type="hidden" name="action" value="create"><div class="modal-body">
        <div class="row"><div class="col-md-6 form-group"><label>Kode</label><input type="text" name="kode" class="form-control" required></div>
        <div class="col-md-6 form-group"><label>Nama</label><input type="text" name="nama" class="form-control" required></div></div>
        <div class="form-group"><label>Kategori</label><select name="kategori_id" class="form-control" required><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= $c['nama'] ?></option><?php endforeach; ?></select></div>
        <div class="row"><div class="col-md-4 form-group"><label>Harga Beli</label><input type="number" name="harga_beli" class="form-control" required></div>
        <div class="col-md-4 form-group"><label>Harga Jual</label><input type="number" name="harga_jual" class="form-control" required></div>
        <div class="col-md-2 form-group"><label>Stok</label><input type="number" name="stok" class="form-control" value="0" required></div>
        <div class="col-md-2 form-group"><label>Min</label><input type="number" name="stok_minimum" class="form-control" value="5" required></div></div>
    </div><div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div></form>
</div></div></div>

<div class="modal fade" id="modalEdit"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Edit Produk</h5><button class="close" data-dismiss="modal">&times;</button></div>
    <form method="POST"><input type="hidden" name="action" value="edit"><input type="hidden" name="id" id="edit_id"><div class="modal-body">
        <div class="row"><div class="col-md-6 form-group"><label>Kode</label><input type="text" name="kode" id="edit_kode" class="form-control" required></div>
        <div class="col-md-6 form-group"><label>Nama</label><input type="text" name="nama" id="edit_nama" class="form-control" required></div></div>
        <div class="form-group"><label>Kategori</label><select name="kategori_id" id="edit_kategori" class="form-control" required><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= $c['nama'] ?></option><?php endforeach; ?></select></div>
        <div class="row"><div class="col-md-4 form-group"><label>Harga Beli</label><input type="number" name="harga_beli" id="edit_harga_beli" class="form-control" required></div>
        <div class="col-md-4 form-group"><label>Harga Jual</label><input type="number" name="harga_jual" id="edit_harga_jual" class="form-control" required></div>
        <div class="col-md-4 form-group"><label>Stok Minimum</label><input type="number" name="stok_minimum" id="edit_stok_minimum" class="form-control" required></div></div>
    </div><div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div></form>
</div></div></div>

<script>function editProduk(id,kode,nama,kategori,hb,hj,min){document.getElementById('edit_id').value=id;document.getElementById('edit_kode').value=kode;document.getElementById('edit_nama').value=nama;document.getElementById('edit_kategori').value=kategori;document.getElementById('edit_harga_beli').value=hb;document.getElementById('edit_harga_jual').value=hj;document.getElementById('edit_stok_minimum').value=min;}</script>
<?php include '../../layouts/footer.php'; ?>
