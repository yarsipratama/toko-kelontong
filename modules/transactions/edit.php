<?php
require_once '../../config/database.php';
require_once '../../config/session.php';
require_admin();

$id = (int)$_GET['id'];
$transaksi = fetch_assoc(query("SELECT t.*, u.nama_lengkap FROM transactions t JOIN users u ON t.user_id=u.user_id WHERE t.id=$id"));
if (!$transaksi) { header('Location: history.php'); exit; }

$items = fetch_all(query("SELECT ti.*, p.kode, p.nama FROM transaction_items ti JOIN products p ON ti.produk_id=p.id_products WHERE ti.transaksi_id=$id"));
$pelanggan_list = fetch_all(query("SELECT * FROM pelanggan ORDER BY nama ASC"));
$msg = isset($_GET['msg']) ? $_GET['msg'] : '';

include '../../layouts/header.php'; include '../../layouts/sidebar.php';
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-edit text-primary mr-2"></i>Edit Transaksi</h1>
    <a href="detail.php?id=<?= $id ?>" class="btn btn-secondary"><i class="fas fa-arrow-left mr-1"></i>Kembali</a>
</div>

<?php if ($msg == 'error'): ?><div class="alert alert-danger">Gagal menyimpan perubahan!</div><?php endif; ?>
<?php if ($msg == 'success'): ?><div class="alert alert-success">Transaksi berhasil diupdate!</div><?php endif; ?>

<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card shadow h-100">
            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-search mr-1"></i>Cari Produk</h6></div>
            <div class="card-body">
                <div class="form-group"><input type="text" id="cari_produk" class="form-control form-control-lg" placeholder="Ketik kode atau nama produk..."></div>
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
                        <tbody>
                            <?php foreach ($items as $item): ?>
                            <tr data-id="<?= $item['produk_id'] ?>">
                                <td><?= $item['kode'] ?></td>
                                <td><?= $item['nama'] ?></td>
                                <td><input type="number" class="form-control form-control-sm qty-input" value="<?= $item['qty'] ?>" min="1" style="width:70px"></td>
                                <td class="harga-satuan"><?= $item['harga'] ?></td>
                                <td class="font-weight-bold subtotal"><?= $item['subtotal'] ?></td>
                                <td><button class="btn btn-danger btn-sm hapus-keranjang"><i class="fas fa-times"></i></button></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!count($items)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-3">Tidak ada item</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-top bg-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="font-weight-bold">Total:</span>
                        <span id="total-belanja" class="keranjang-total">Rp <?= number_format($transaksi['total'], 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow mb-4 no-print">
    <div class="card-body">
        <form method="POST" action="../../api/transactions.php?action=update" id="form-transaksi">
            <input type="hidden" name="transaksi_id" value="<?= $id ?>">
            <input type="hidden" name="items" id="items-input">
            <input type="hidden" name="total" id="total-input">
            <input type="hidden" name="user_id" value="<?= $_SESSION['user_id'] ?>">
            <div class="form-group row">
                <label class="col-sm-2 col-form-label font-weight-bold small">Pelanggan</label>
                <div class="col-sm-10">
                    <select name="pelanggan_id" class="form-control">
                        <?php foreach ($pelanggan_list as $p): ?>
                        <option value="<?= $p['id_pelanggan'] ?>" <?= $transaksi['pelanggan_id'] == $p['id_pelanggan'] ? 'selected' : '' ?>><?= $p['nama'] ?> - <?= $p['no_telp'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="row align-items-end">
                <div class="col-md-4 mb-3">
                    <label class="font-weight-bold small">Total Belanja</label>
                    <input type="text" class="form-control form-control-lg" id="total-belanja-input" value="Rp <?= number_format($transaksi['total'], 0, ',', '.') ?>" readonly>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="font-weight-bold small">Jumlah Bayar</label>
                    <input type="number" name="bayar" id="bayar" class="form-control form-control-lg" value="<?= $transaksi['bayar'] ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="font-weight-bold small">Kembalian</label>
                    <input type="text" id="kembalian" class="form-control form-control-lg text-success font-weight-bold" value="Rp <?= number_format($transaksi['kembalian'], 0, ',', '.') ?>" readonly>
                </div>
            </div>
            <div class="d-flex justify-content-end">
                <button type="button" class="btn btn-danger mr-2" onclick="resetCart()"><i class="fas fa-trash mr-1"></i>Reset</button>
                <button type="submit" class="btn btn-success btn-lg" onclick="return simpan()"><i class="fas fa-save mr-1"></i>Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
(function() { function init() { if (typeof $ === 'undefined') { setTimeout(init, 100); return; }
    $(document).ready(function() {

    window.fmtRp = function(a) { return 'Rp ' + parseFloat(a).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 }); };
    window.toast = function(msg) {
        var t = '<div class="toast align-items-center text-white bg-danger border-0 show position-fixed" style="bottom:20px;right:20px;z-index:9999" role="alert"><div class="d-flex"><div class="toast-body">' + msg + '</div><button type="button" class="btn-close btn-close-white mr-2 m-auto" data-dismiss="toast"></button></div></div>';
        $('body').append(t); setTimeout(function() { $('.toast').remove(); }, 3000);
    };
    window.total = function() {
        var t = 0;
        $('#keranjang-table tbody tr').each(function() { t += parseFloat($(this).find('.subtotal').text()) || 0; });
        $('#total-belanja').text(fmtRp(t));
        $('#total-belanja-input').val(fmtRp(t));
        $('#total-input').val(t.toFixed(2));
        kembalian();
    };
    window.kembalian = function() {
        var total = parseFloat($('#total-input').val()) || 0, bayar = parseFloat($('#bayar').val()) || 0, kembali = bayar - total;
        if (kembali >= 0) { $('#kembalian').val(fmtRp(kembali)).removeClass('text-danger').addClass('text-success'); }
        else { $('#kembalian').val('Kurang Rp ' + Math.abs(kembali).toLocaleString('id-ID')).removeClass('text-success').addClass('text-danger'); }
    };
    window.resetCart = function() {
        if (confirm('Reset keranjang?')) {
            $('#keranjang-table tbody').html('<tr><td colspan="6" class="text-center text-muted py-3">Belum ada item</td></tr>');
            total(); $('#bayar').val(''); $('#cari_produk').val('').focus();
        }
    };
    window.simpan = function() {
        var items = [];
        $('#keranjang-table tbody tr').each(function() {
            var id = $(this).data('id');
            if (id) items.push({ produk_id: id, qty: parseInt($(this).find('.qty-input').val()), harga: parseFloat($(this).find('.harga-satuan').text()), subtotal: parseFloat($(this).find('.subtotal').text()) });
        });
        if (!items.length) { toast('Keranjang kosong!'); return false; }
        var bayar = parseFloat($('#bayar').val()), total = parseFloat($('#total-input').val());
        if (!bayar || bayar < total) { toast('Bayar kurang!'); return false; }
        $('#items-input').val(JSON.stringify(items));
        return true;
    };

    $('#cari_produk').on('keyup', function() {
        var kw = $(this).val();
        if (kw.length >= 2) {
            $.getJSON(base_url + 'api/products.php?action=search', { keyword: kw }, function(data) {
                var h = '';
                $.each(data, function(i, v) {
                    h += '<tr class="pilih-produk" data-id="' + v.id + '" data-kode="' + v.kode + '" data-nama="' + v.nama + '" data-harga="' + v.harga_jual + '" data-stok="' + v.stok + '">';
                    h += '<td>' + v.kode + '</td><td>' + v.nama + '</td><td>' + v.kategori + '</td>';
                    h += '<td>' + fmtRp(v.harga_jual) + '</td>';
                    h += '<td><span class="badge badge-' + (v.stok > v.stok_minimum ? 'success' : 'danger') + '">' + v.stok + '</span></td>';
                    h += '<td><button class="btn btn-success btn-sm pilih-btn"><i class="fas fa-plus"></i></button></td></tr>';
                });
                if (!data.length) h = '<tr><td colspan="6" class="text-center text-muted">Tidak ditemukan</td></tr>';
                $('#daftar-produk tbody').html(h);
            });
        } else {
            $('#daftar-produk tbody').html('<tr><td colspan="6" class="text-center text-muted">Ketik 2 karakter</td></tr>');
        }
    });

    $(document).on('click', '.pilih-produk', function() { tambah($(this)); });
    $(document).on('click', '.pilih-btn', function(e) { e.stopPropagation(); tambah($(this).closest('tr')); });

    function tambah(row) {
        var id = row.data('id'), nama = row.data('nama'), harga = row.data('harga'), stok = row.data('stok');
        var exist = $('#keranjang-table tbody tr[data-id="' + id + '"]');
        if (exist.length) {
            var inp = exist.find('.qty-input'), cur = parseInt(inp.val());
            if (cur < stok) { inp.val(cur + 1); hitungSub(exist); } else { toast('Stok tidak cukup!'); }
        } else {
            if (stok <= 0) { toast('Stok habis!'); return; }
            var h = '<tr data-id="' + id + '"><td>' + row.data('kode') + '</td><td>' + nama + '</td>';
            h += '<td><input type="number" class="form-control form-control-sm qty-input" value="1" min="1" style="width:70px"></td>';
            h += '<td class="harga-satuan">' + harga + '</td><td class="font-weight-bold subtotal">' + harga + '</td>';
            h += '<td><button class="btn btn-danger btn-sm hapus-keranjang"><i class="fas fa-times"></i></button></td></tr>';
            $('#keranjang-table tbody').append(h);
        }
        total();
    }

    $(document).on('change', '.qty-input', function() {
        var row = $(this).closest('tr'), qty = parseInt($(this).val());
        if (qty < 1) $(this).val(1);
        hitungSub(row); total();
    });

    $(document).on('click', '.hapus-keranjang', function() { $(this).closest('tr').remove(); total(); });

    function hitungSub(row) {
        var qty = parseInt(row.find('.qty-input').val()), harga = parseFloat(row.find('.harga-satuan').text());
        row.find('.subtotal').text((qty * harga).toFixed(2));
    }

    $('#bayar').on('keyup change', function() { kembalian(); });
});

    } init(); })();
</script>

<?php include '../../layouts/footer.php'; ?>
