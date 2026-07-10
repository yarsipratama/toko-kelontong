<?php
require_once '../../config/database.php';
require_once '../../config/session.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    if ($action === 'create') {
        $username = escape($_POST['username']); $password = md5($_POST['password']);
        $nama_lengkap = escape($_POST['nama_lengkap']); $role = escape($_POST['role']);
        $check = query("SELECT user_id FROM users WHERE username='$username'");
        if ($check && $check->num_rows > 0) { header('Location: index.php?msg=exist'); exit; }
        query("INSERT INTO users (username,password,nama_lengkap,role) VALUES ('$username','$password','$nama_lengkap','$role')");
        header('Location: index.php?msg=created'); exit;
    }
    if ($action === 'edit') {
        $id = (int)$_POST['id']; $nama_lengkap = escape($_POST['nama_lengkap']); $role = escape($_POST['role']);
        $sql = "UPDATE users SET nama_lengkap='$nama_lengkap', role='$role'";
        if (!empty($_POST['password'])) { $password = md5($_POST['password']); $sql .= ", password='$password'"; }
        $sql .= " WHERE user_id=$id"; query($sql);
        header('Location: index.php?msg=updated'); exit;
    }
}
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id == 1) { header('Location: index.php?msg=nodeladmin'); exit; }
    query("DELETE FROM users WHERE user_id=$id"); header('Location: index.php?msg=deleted'); exit;
}
$users = fetch_all(query("SELECT * FROM users ORDER BY user_id ASC"));
$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
include '../../layouts/header.php'; include '../../layouts/sidebar.php';
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-users text-primary mr-2"></i>Pengguna</h1>
    <button class="btn btn-primary" data-toggle="modal" data-target="#modalCreate"><i class="fas fa-plus mr-1"></i>Tambah</button>
</div>

<?php if ($msg == 'created'): ?><div class="alert alert-success alert-dismissible fade show">Pengguna ditambahkan.<button type="button" class="close" data-dismiss="alert">&times;</button></div><?php endif; ?>
<?php if ($msg == 'updated'): ?><div class="alert alert-success alert-dismissible fade show">Pengguna diupdate.<button type="button" class="close" data-dismiss="alert">&times;</button></div><?php endif; ?>
<?php if ($msg == 'deleted'): ?><div class="alert alert-success alert-dismissible fade show">Pengguna dihapus.<button type="button" class="close" data-dismiss="alert">&times;</button></div><?php endif; ?>
<?php if ($msg == 'exist'): ?><div class="alert alert-danger alert-dismissible fade show">Username sudah digunakan!<button type="button" class="close" data-dismiss="alert">&times;</button></div><?php endif; ?>
<?php if ($msg == 'nodeladmin'): ?><div class="alert alert-danger alert-dismissible fade show">Tidak bisa hapus admin utama!<button type="button" class="close" data-dismiss="alert">&times;</button></div><?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-body"><div class="table-responsive">
        <table class="table table-bordered table-datatable" width="100%">
            <thead><tr><th width="50">No</th><th>Username</th><th>Nama</th><th>Role</th><th>Dibuat</th><th width="120">Aksi</th></tr></thead>
            <tbody><?php $no=1; foreach ($users as $u): ?>
                <tr><td><?= $no++ ?></td><td><?= $u['username'] ?></td><td><?= $u['nama_lengkap'] ?></td>
                <td><span class="badge badge-<?= $u['role']=='admin'?'danger':'info' ?>"><?= ucfirst($u['role']) ?></span></td>
                <td><?= date('d/m/Y',strtotime($u['created_at'])) ?></td>
                <td><button class="btn btn-warning btn-sm" onclick="editUser(<?= $u['user_id'] ?>,'<?= addslashes($u['nama_lengkap']) ?>','<?= $u['role'] ?>')" data-toggle="modal" data-target="#modalEdit"><i class="fas fa-edit"></i></button>
                <?php if ($u['user_id']!=1): ?><a href="?delete=<?= $u['user_id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin?')"><i class="fas fa-trash"></i></a><?php endif; ?></td></tr>
            <?php endforeach; ?></tbody>
        </table>
    </div></div>
</div>

<div class="modal fade" id="modalCreate"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Tambah Pengguna</h5><button class="close" data-dismiss="modal">&times;</button></div>
    <form method="POST"><input type="hidden" name="action" value="create"><div class="modal-body">
        <div class="form-group"><label>Username</label><input type="text" name="username" class="form-control" required></div>
        <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" required></div>
        <div class="form-group"><label>Nama Lengkap</label><input type="text" name="nama_lengkap" class="form-control" required></div>
        <div class="form-group"><label>Role</label><select name="role" class="form-control" required><option value="kasir">Kasir</option><option value="admin">Admin</option></select></div>
    </div><div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div></form>
</div></div></div>

<div class="modal fade" id="modalEdit"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Edit Pengguna</h5><button class="close" data-dismiss="modal">&times;</button></div>
    <form method="POST"><input type="hidden" name="action" value="edit"><input type="hidden" name="id" id="edit_id"><div class="modal-body">
        <div class="form-group"><label>Nama Lengkap</label><input type="text" name="nama_lengkap" id="edit_nama" class="form-control" required></div>
        <div class="form-group"><label>Password <small class="text-muted">(kosongkan jika tidak diubah)</small></label><input type="password" name="password" class="form-control"></div>
        <div class="form-group"><label>Role</label><select name="role" id="edit_role" class="form-control" required><option value="kasir">Kasir</option><option value="admin">Admin</option></select></div>
    </div><div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div></form>
</div></div></div>

<script>function editUser(id,nama,role){document.getElementById('edit_id').value=id;document.getElementById('edit_nama').value=nama;document.getElementById('edit_role').value=role;}</script>
<?php include '../../layouts/footer.php'; ?>
