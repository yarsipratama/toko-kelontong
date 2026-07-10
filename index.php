<?php
require_once 'config/database.php';
require_once 'config/session.php';
require_login();

$total_produk = fetch_assoc(query("SELECT COUNT(*) as total FROM products"))['total'];
$total_kategori = fetch_assoc(query("SELECT COUNT(*) as total FROM categories"))['total'];
$total_transaksi = fetch_assoc(query("SELECT COUNT(*) as total FROM transactions"))['total'];
$total_pendapatan = fetch_assoc(query("SELECT SUM(total) as total FROM transactions"))['total'] ?? 0;
$total_modal = fetch_assoc(query("SELECT COALESCE(SUM(p.harga_beli * ti.qty),0) as total FROM transaction_items ti JOIN products p ON ti.produk_id = p.id_products"))['total'];
$total_laba = $total_pendapatan - $total_modal;
$stok_menipis = fetch_all(query("SELECT * FROM products WHERE stok <= stok_minimum ORDER BY stok ASC LIMIT 5"));
$transaksi_terbaru = fetch_all(query("SELECT t.*, u.nama_lengkap FROM transactions t JOIN users u ON t.user_id = u.user_id ORDER BY t.created_at DESC LIMIT 5"));

$filter_tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');
$filter_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : (int)date('m');
if ($filter_bulan === 'all') {
    $pendapatan_raw = fetch_all(query("SELECT MONTH(t.created_at) as period, SUM(t.total) as total FROM transactions t WHERE YEAR(t.created_at)=$filter_tahun GROUP BY MONTH(t.created_at) ORDER BY period"));
} else {
    $filter_bulan = (int)$filter_bulan;
    $pendapatan_raw = fetch_all(query("SELECT DAY(t.created_at) as period, SUM(t.total) as total FROM transactions t WHERE YEAR(t.created_at)=$filter_tahun AND MONTH(t.created_at)=$filter_bulan GROUP BY DAY(t.created_at) ORDER BY period"));
}

$chart7 = fetch_all(query("SELECT DATE(t.created_at) as tgl, SUM(t.total) as pendapatan, COALESCE(SUM(p.harga_beli * ti.qty),0) as modal FROM transactions t JOIN transaction_items ti ON ti.transaksi_id = t.id JOIN products p ON ti.produk_id = p.id_products WHERE t.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(t.created_at) ORDER BY tgl ASC"));

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
    <div class="d-flex align-items-center">
        <a href="modules/dashboard/export_excel.php" class="btn btn-success btn-sm mr-2"><i class="fas fa-file-excel mr-1"></i>Excel</a>
        <a href="modules/dashboard/export_pdf.php" class="btn btn-danger btn-sm mr-3"><i class="fas fa-file-pdf mr-1"></i>PDF</a>
        <span class="text-muted small"><?= $_SESSION['nama_lengkap'] ?> (<?= ucfirst($_SESSION['role']) ?>)</span>
    </div>
</div>

<div class="row">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2"><div class="card-body"><div class="row no-gutters align-items-center">
            <div class="col mr-2"><div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Produk</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_produk ?></div></div>
            <div class="col-auto"><i class="fas fa-box fa-2x text-gray-300"></i></div>
        </div></div></div>
    </div>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2"><div class="card-body"><div class="row no-gutters align-items-center">
            <div class="col mr-2"><div class="text-xs font-weight-bold text-success text-uppercase mb-1">Kategori</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_kategori ?></div></div>
            <div class="col-auto"><i class="fas fa-tags fa-2x text-gray-300"></i></div>
        </div></div></div>
    </div>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2"><div class="card-body"><div class="row no-gutters align-items-center">
            <div class="col mr-2"><div class="text-xs font-weight-bold text-info text-uppercase mb-1">Transaksi</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_transaksi ?></div></div>
            <div class="col-auto"><i class="fas fa-shopping-cart fa-2x text-gray-300"></i></div>
        </div></div></div>
    </div>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2"><div class="card-body"><div class="row no-gutters align-items-center">
            <div class="col mr-2"><div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Pendapatan</div><div class="h5 mb-0 font-weight-bold text-gray-800">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></div></div>
            <div class="col-auto"><i class="fas fa-money-bill-wave fa-2x text-gray-300"></i></div>
        </div></div></div>
    </div>
    <?php if (is_admin()): ?>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-danger shadow h-100 py-2"><div class="card-body"><div class="row no-gutters align-items-center">
            <div class="col mr-2"><div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Modal</div><div class="h5 mb-0 font-weight-bold text-gray-800">Rp <?= number_format($total_modal, 0, ',', '.') ?></div></div>
            <div class="col-auto"><i class="fas fa-coins fa-2x text-gray-300"></i></div>
        </div></div></div>
    </div>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-<?= $total_laba >= 0 ? 'success' : 'danger' ?> shadow h-100 py-2"><div class="card-body"><div class="row no-gutters align-items-center">
            <div class="col mr-2"><div class="text-xs font-weight-bold text-<?= $total_laba >= 0 ? 'success' : 'danger' ?> text-uppercase mb-1">Laba / Rugi</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_laba >= 0 ? '' : '- ' ?>Rp <?= number_format(abs($total_laba), 0, ',', '.') ?></div></div>
            <div class="col-auto"><i class="fas fa-chart-line fa-2x text-gray-300"></i></div>
        </div></div></div>
    </div>
    <?php endif; ?>
</div>

<div class="row">
    <div class="col-xl-8 col-lg-7 mb-4">
        <div class="card shadow mb-4"><div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap">
            <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-chart-area mr-1"></i> Grafik Pendapatan</h6>
            <form method="GET" class="form-inline">
                <select name="tahun" class="form-control form-control-sm mr-1" style="width:auto">
                    <?php for ($y = date('Y'); $y >= date('Y')-5; $y--): ?>
                    <option value="<?= $y ?>" <?= $filter_tahun == $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
                <select name="bulan" class="form-control form-control-sm mr-1" style="width:auto">
                    <option value="all" <?= $filter_bulan === 'all' ? 'selected' : '' ?>>Semua Bulan</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $filter_bulan === $m ? 'selected' : '' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
                    <?php endfor; ?>
                </select>
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter mr-1"></i></button>
            </form>
        </div>
            <div class="card-body"><canvas id="chartPendapatan" height="220"></canvas></div>
        </div>
    </div>
    <div class="col-xl-4 col-lg-5 mb-4">
        <div class="card shadow mb-4"><div class="card-header py-3"><h6 class="m-0 font-weight-bold text-danger"><i class="fas fa-exclamation-triangle mr-1"></i> Stok Menipis</h6></div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush small">
                    <?php if (count($stok_menipis) > 0): ?>
                        <?php foreach ($stok_menipis as $p): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center py-3">
                            <div><strong><?= $p['nama'] ?></strong><br><span class="text-muted"><?= $p['kode'] ?></span></div>
                            <span class="badge badge-pill badge-<?= $p['stok'] == 0 ? 'danger' : 'warning' ?>"><?= $p['stok'] ?> / <?= $p['stok_minimum'] ?></span>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                    <div class="text-center text-muted py-4">Semua stok aman <i class="fas fa-check-circle text-success"></i></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (is_admin()): ?>
<div class="row">
    <div class="col-xl-12 col-lg-12 mb-4">
        <div class="card shadow h-100"><div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-chart-line mr-1"></i> Grafik Keuangan (7 Hari)</h6></div>
            <div class="card-body"><canvas id="chartModalLaba" height="250"></canvas></div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-clock mr-1"></i> Transaksi Terbaru</h6></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light"><tr><th>No. Transaksi</th><th>Kasir</th><th>Total</th><th>Waktu</th></tr></thead>
                <tbody>
                    <?php foreach ($transaksi_terbaru as $t): ?>
                    <tr><td><?= $t['no_transaksi'] ?></td><td><?= $t['nama_lengkap'] ?></td><td>Rp <?= number_format($t['total'], 0, ',', '.') ?></td><td><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!count($transaksi_terbaru)): ?><tr><td colspan="4" class="text-center text-muted py-3">Belum ada transaksi</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
<?php
$pLabels = []; $pData = [];
foreach ($pendapatan_raw as $d) {
    if ($filter_bulan === 'all') {
        $pLabels[] = date('F', mktime(0,0,0,$d['period'],1));
    } else {
        $pLabels[] = (int)$d['period'];
    }
    $pData[] = (float)$d['total'];
}
$chart7Labels = []; $chart7Modal = []; $chart7Laba = [];
foreach ($chart7 as $d) {
    $chart7Labels[] = "'" . date('d/m', strtotime($d['tgl'])) . "'";
    $chart7Modal[] = (float)$d['modal'];
    $chart7Laba[] = (float)($d['pendapatan'] - $d['modal']);
}
?>
var pendapatanLabels=[<?= implode(',', array_map(function($l) { return "'$l'"; }, $pLabels)) ?>];
var pendapatanData=[<?= implode(',', $pData) ?>];
var chart7Labels=[<?= implode(',', $chart7Labels) ?>];
var chart7Modal=[<?= implode(',', $chart7Modal) ?>];
var chart7Laba=[<?= implode(',', $chart7Laba) ?>];
</script>

<?php include 'layouts/footer.php'; ?>
