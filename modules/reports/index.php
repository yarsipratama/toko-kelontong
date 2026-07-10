<?php
require_once '../../config/database.php';
require_once '../../config/session.php';
require_admin();

$filter = isset($_GET['filter'])?$_GET['filter']:'hari';
$start_date = isset($_GET['start_date'])?$_GET['start_date']:date('Y-m-d');
$end_date = isset($_GET['end_date'])?$_GET['end_date']:date('Y-m-d');

switch ($filter) {
    case 'hari': $where="DATE(t.created_at)=CURDATE()"; $label='Hari Ini ('.date('d/m/Y').')'; break;
    case 'minggu': $where="YEARWEEK(t.created_at,1)=YEARWEEK(CURDATE(),1)"; $label='Minggu Ini'; break;
    case 'bulan': $where="MONTH(t.created_at)=MONTH(CURDATE()) AND YEAR(t.created_at)=YEAR(CURDATE())"; $label='Bulan Ini ('.date('F Y').')'; break;
    case 'custom': $where="DATE(t.created_at)>='$start_date' AND DATE(t.created_at)<='$end_date'"; $label="$start_date s/d $end_date"; break;
    default: $where="DATE(t.created_at)=CURDATE()"; $label='Hari Ini';
}

$transactions = fetch_all(query("SELECT t.*, u.nama_lengkap FROM transactions t JOIN users u ON t.user_id=u.user_id WHERE $where ORDER BY t.created_at DESC"));
$total_penjualan = fetch_assoc(query("SELECT COUNT(*) as total_transaksi, COALESCE(SUM(total),0) as total_pendapatan FROM transactions t WHERE $where"));
$produk_terlaris = fetch_all(query("SELECT p.nama,p.kode,SUM(ti.qty) as total_qty,SUM(ti.subtotal) as total_sub FROM transaction_items ti JOIN products p ON ti.produk_id=p.id_products JOIN transactions t ON ti.transaksi_id=t.id WHERE $where GROUP BY ti.produk_id ORDER BY total_qty DESC LIMIT 10"));

include '../../layouts/header.php'; include '../../layouts/sidebar.php';
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-chart-bar text-primary mr-2"></i>Laporan</h1>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Filter</h6></div>
    <div class="card-body">
        <form method="GET" class="form-inline">
            <div class="form-group mr-3"><label class="mr-2 small font-weight-bold">Periode</label>
                <select name="filter" class="form-control" onchange="toggleCustom(this)">
                    <option value="hari" <?= $filter=='hari'?'selected':'' ?>>Hari Ini</option>
                    <option value="minggu" <?= $filter=='minggu'?'selected':'' ?>>Minggu Ini</option>
                    <option value="bulan" <?= $filter=='bulan'?'selected':'' ?>>Bulan Ini</option>
                    <option value="custom" <?= $filter=='custom'?'selected':'' ?>>Kustom</option>
                </select></div>
            <div class="form-group mr-3" id="custom-date" style="display:<?= $filter=='custom'?'inline-flex':'none' ?>"><label class="mr-2 small">Dari</label><input type="date" name="start_date" class="form-control" value="<?= $start_date ?>"></div>
            <div class="form-group mr-3" id="custom-date2" style="display:<?= $filter=='custom'?'inline-flex':'none' ?>"><label class="mr-2 small">Sampai</label><input type="date" name="end_date" class="form-control" value="<?= $end_date ?>"></div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-filter mr-1"></i>Tampilkan</button>
        </form>
    </div>
</div>

<div class="row">
    <div class="col-xl-3 col-md-6 mb-4"><div class="card border-left-primary shadow h-100 py-2"><div class="card-body"><div class="row no-gutters align-items-center">
        <div class="col mr-2"><div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Transaksi</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_penjualan['total_transaksi'] ?></div></div>
        <div class="col-auto"><i class="fas fa-shopping-cart fa-2x text-gray-300"></i></div></div></div></div></div>
    <div class="col-xl-3 col-md-6 mb-4"><div class="card border-left-success shadow h-100 py-2"><div class="card-body"><div class="row no-gutters align-items-center">
        <div class="col mr-2"><div class="text-xs font-weight-bold text-success text-uppercase mb-1">Pendapatan</div><div class="h5 mb-0 font-weight-bold text-gray-800">Rp <?= number_format($total_penjualan['total_pendapatan'],0,',','.') ?></div></div>
        <div class="col-auto"><i class="fas fa-money-bill-wave fa-2x text-gray-300"></i></div></div></div></div></div>
</div>

<div class="row">
    <div class="col-lg-6 mb-4"><div class="card shadow">
        <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Transaksi (<?= $label ?>)</h6></div>
        <div class="card-body p-0"><div class="table-responsive" style="max-height:400px;overflow-y:auto">
            <table class="table table-sm mb-0"><thead class="thead-light"><tr><th>No</th><th>Kasir</th><th>Total</th><th>Waktu</th></tr></thead>
            <tbody><?php foreach ($transactions as $t): ?><tr><td><?= $t['no_transaksi'] ?></td><td><?= $t['nama_lengkap'] ?></td><td>Rp <?= number_format($t['total'],0,',','.') ?></td><td><?= date('d/m/Y H:i',strtotime($t['created_at'])) ?></td></tr><?php endforeach; if(!count($transactions)): ?><tr><td colspan="4" class="text-center text-muted py-3">Tidak ada data</td></tr><?php endif; ?></tbody></table>
        </div></div>
    </div></div>
    <div class="col-lg-6 mb-4"><div class="card shadow">
        <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Produk Terlaris</h6></div>
        <div class="card-body p-0"><div class="table-responsive" style="max-height:400px;overflow-y:auto">
            <table class="table table-sm mb-0"><thead class="thead-light"><tr><th>Kode</th><th>Nama</th><th>Terjual</th><th>Total</th></tr></thead>
            <tbody><?php foreach ($produk_terlaris as $p): ?><tr><td><?= $p['kode'] ?></td><td><?= $p['nama'] ?></td><td><span class="badge badge-primary"><?= $p['total_qty'] ?></span></td><td>Rp <?= number_format($p['total_sub'],0,',','.') ?></td></tr><?php endforeach; if(!count($produk_terlaris)): ?><tr><td colspan="4" class="text-center text-muted py-3">Tidak ada data</td></tr><?php endif; ?></tbody></table>
        </div></div>
    </div></div>
</div>

<script>function toggleCustom(s){var v=s.value;document.getElementById('custom-date').style.display=v==='custom'?'inline-flex':'none';document.getElementById('custom-date2').style.display=v==='custom'?'inline-flex':'none';}</script>
<?php include '../../layouts/footer.php'; ?>
