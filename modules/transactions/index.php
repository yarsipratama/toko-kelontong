<?php
require_once '../../config/database.php';
require_once '../../config/session.php';
require_login();

$pelanggan_list = fetch_all(query("SELECT * FROM pelanggan ORDER BY nama ASC"));

include '../../layouts/header.php';
include '../../layouts/sidebar.php';
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-shopping-cart text-primary mr-2"></i>Transaksi Penjualan</h1>
</div>

<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card shadow h-100">
            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-search mr-1"></i>Cari Produk</h6></div>
            <div class="card-body">
                <div class="form-group"><input type="text" id="cari_produk" class="form-control form-control-lg" placeholder="Ketik kode atau nama produk..." autofocus></div>
                <div style="max-height:380px;overflow-y:auto">
                    <table class="table table-sm table-hover" id="daftar-produk">
                        <thead class="thead-light"><tr><th>Kode</th><th>Nama</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr></thead>
                        <tbody><tr><td colspan="6" class="text-center text-muted">Ketik 2 karakter untuk mencari</td></tr></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6 mb-4">
        <div class="card shadow h-100">
            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-success"><i class="fas fa-shopping-basket mr-1"></i>Keranjang</h6></div>
            <div class="card-body p-0">
                <div style="max-height:300px;overflow-y:auto">
                    <table class="table table-sm mb-0" id="keranjang-table">
                        <thead class="thead-light"><tr><th>Kode</th><th>Nama</th><th>Qty</th><th>Harga</th><th>Subtotal</th><th>Aksi</th></tr></thead>
                        <tbody><tr><td colspan="6" class="text-center text-muted py-3">Belum ada item</td></tr></tbody>
                    </table>
                </div>
                <div class="p-3 border-top bg-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="font-weight-bold">Total:</span>
                        <span id="total-belanja" class="keranjang-total">Rp 0</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow mb-4 no-print">
    <div class="card-body">
        <form method="POST" action="../../api/transactions.php?action=store" id="form-transaksi">
            <input type="hidden" name="items" id="items-input">
            <input type="hidden" name="total" id="total-input">
            <input type="hidden" name="user_id" value="<?= $_SESSION['user_id'] ?>">
            <div class="form-group row">
                <label class="col-sm-2 col-form-label font-weight-bold small">Pelanggan</label>
                <div class="col-sm-10">
                    <select name="pelanggan_id" class="form-control">
                        <?php foreach ($pelanggan_list as $p): ?>
                        <option value="<?= $p['id_pelanggan'] ?>"><?= $p['nama'] ?> - <?= $p['no_telp'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="row align-items-end">
                <div class="col-md-4 mb-3">
                    <label class="font-weight-bold small">Total Belanja</label>
                    <input type="text" class="form-control form-control-lg" id="total-belanja-input" value="Rp 0" readonly>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="font-weight-bold small">Jumlah Bayar</label>
                    <input type="number" name="bayar" id="bayar" class="form-control form-control-lg" placeholder="0" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="font-weight-bold small">Kembalian</label>
                    <input type="text" id="kembalian" class="form-control form-control-lg text-success font-weight-bold" value="Rp 0" readonly>
                </div>
            </div>
            <div class="d-flex justify-content-end">
                <button type="button" class="btn btn-danger mr-2" onclick="resetKeranjang()"><i class="fas fa-trash mr-1"></i>Reset</button>
                <button type="submit" class="btn btn-success btn-lg" onclick="return prosesBayar()"><i class="fas fa-check mr-1"></i>Bayar</button>
            </div>
        </form>
    </div>
</div>

<?php include '../../layouts/footer.php'; ?>
