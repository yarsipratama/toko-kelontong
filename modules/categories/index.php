<?php
require_once '../../config/database.php';
require_once '../../config/session.php';
require_admin();

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create') {
    $nama = escape($_POST['nama']);
    query("INSERT INTO categories (nama) VALUES ('$nama')");
    header('Location: index.php?msg=created'); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit') {
    $id = (int)$_POST['id']; $nama = escape($_POST['nama']);
    query("UPDATE categories SET nama='$nama' WHERE id=$id");
    header('Location: index.php?msg=updated'); exit;
}
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $used = fetch_assoc(query("SELECT COUNT(*) as total FROM products WHERE kategori_id=$id"))['total'];
    if ($used > 0) { header('Location: index.php?msg=inuse'); exit; }
    query("DELETE FROM categories WHERE id=$id");
    header('Location: index.php?msg=deleted'); exit;
}

$categories = fetch_all(query("SELECT * FROM categories ORDER BY nama ASC"));
$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
include '../../layouts/header.php';
include '../../layouts/sidebar.php';
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-tags text-primary mr-2"></i>Kategori</h1>
    <button class="btn btn-primary" data-toggle="modal" data-target="#modalCreate"><i class="fas fa-plus mr-1"></i>Tambah</button>
</div>

<?php if ($msg == 'created'): ?><div class="alert alert-success alert-dismissible fade show">Kategori ditambahkan.<button type="button" class="close" data-dismiss="alert">&times;</button></div><?php endif; ?>
<?php if ($msg == 'updated'): ?><div class="alert alert-success alert-dismissible fade show">Kategori diupdate.<button type="button" class="close" data-dismiss="alert">&times;</button></div><?php endif; ?>
<?php if ($msg == 'deleted'): ?><div class="alert alert-success alert-dismissible fade show">Kategori dihapus.<button type="button" class="close" data-dismiss="alert">&times;</button></div><?php endif; ?>
<?php if ($msg == 'inuse'): ?><div class="alert alert-danger alert-dismissible fade show">Kategori masih digunakan produk!<button type="button" class="close" data-dismiss="alert">&times;</button></div><?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-body"><div class="table-responsive">
        <table class="table table-bordered table-datatable" width="100%">
            <thead><tr><th width="50">No</th><th>Nama Kategori</th><th>Dibuat</th><th width="130">Aksi</th></tr></thead>
            <tbody><?php $no=1; foreach ($categories as $c): ?>
                <tr><td><?= $no++ ?></td><td><?= $c['nama'] ?></td><td><?= date('d/m/Y',strtotime($c['created_at'])) ?></td>
                <td><button class="btn btn-warning btn-sm" onclick="editKategori(<?= $c['id'] ?>,'<?= addslashes($c['nama']) ?>')" data-toggle="modal" data-target="#modalEdit"><i class="fas fa-edit"></i></button>
                <a href="?delete=<?= $c['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin?')"><i class="fas fa-trash"></i></a></td></tr>
            <?php endforeach; ?></tbody>
        </table>
    </div></div>
</div>

<div class="modal fade" id="modalCreate"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Tambah Kategori</h5><button class="close" data-dismiss="modal">&times;</button></div>
    <form method="POST" action="?action=create"><div class="modal-body">
        <div class="form-group"><label>Nama Kategori</label><input type="text" name="nama" class="form-control" required></div>
    </div><div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div></form>
</div></div></div>

<div class="modal fade" id="modalEdit"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Edit Kategori</h5><button class="close" data-dismiss="modal">&times;</button></div>
    <form method="POST" action="?action=edit"><input type="hidden" name="id" id="edit_id"><div class="modal-body">
        <div class="form-group"><label>Nama Kategori</label><input type="text" name="nama" id="edit_nama" class="form-control" required></div>
    </div><div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div></form>
</div></div></div>

<script>function editKategori(id,nama){document.getElementById('edit_id').value=id;document.getElementById('edit_nama').value=nama;}</script>
<?php include '../../layouts/footer.php'; ?>
