<ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="<?= base_url() ?>index.php">
        <div class="sidebar-brand-icon rotate-n-15"><i class="fas fa-store"></i></div>
        <div class="sidebar-brand-text mx-3">Toko Kelontong</div>
    </a>
    <hr class="sidebar-divider my-0">
    <li class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
        <a class="nav-link" href="<?= base_url() ?>index.php"><i class="fas fa-fw fa-tachometer-alt"></i><span>Dashboard</span></a>
    </li>
    <hr class="sidebar-divider">
    <div class="sidebar-heading">Manajemen</div>
    <?php if (is_admin()): ?>
    <li class="nav-item <?= strpos($_SERVER['PHP_SELF'], '/categories/') !== false ? 'active' : '' ?>">
        <a class="nav-link" href="<?= base_url() ?>modules/categories/index.php"><i class="fas fa-fw fa-tags"></i><span>Kategori</span></a>
    </li>
    <li class="nav-item <?= strpos($_SERVER['PHP_SELF'], '/products/') !== false ? 'active' : '' ?>">
        <a class="nav-link" href="<?= base_url() ?>modules/products/index.php"><i class="fas fa-fw fa-box"></i><span>Produk</span></a>
    </li>
    <li class="nav-item <?= strpos($_SERVER['PHP_SELF'], '/stock/') !== false ? 'active' : '' ?>">
        <a class="nav-link" href="<?= base_url() ?>modules/stock/index.php"><i class="fas fa-fw fa-warehouse"></i><span>Stok</span></a>
    </li>
    <?php endif; ?>
    <hr class="sidebar-divider">
    <div class="sidebar-heading">Transaksi</div>
    <li class="nav-item <?= strpos($_SERVER['PHP_SELF'], '/transactions/index.php') !== false ? 'active' : '' ?>">
        <a class="nav-link" href="<?= base_url() ?>modules/transactions/index.php"><i class="fas fa-fw fa-shopping-cart"></i><span>Kasir</span></a>
    </li>
    <li class="nav-item <?= strpos($_SERVER['PHP_SELF'], 'history') !== false ? 'active' : '' ?>">
        <a class="nav-link" href="<?= base_url() ?>modules/transactions/history.php"><i class="fas fa-fw fa-history"></i><span>Riwayat</span></a>
    </li>
    <?php if (is_admin()): ?>
    <li class="nav-item <?= strpos($_SERVER['PHP_SELF'], '/reports/') !== false ? 'active' : '' ?>">
        <a class="nav-link" href="<?= base_url() ?>modules/reports/index.php"><i class="fas fa-fw fa-chart-bar"></i><span>Laporan</span></a>
    </li>
    <li class="nav-item <?= strpos($_SERVER['PHP_SELF'], '/users/') !== false ? 'active' : '' ?>">
        <a class="nav-link" href="<?= base_url() ?>modules/users/index.php"><i class="fas fa-fw fa-users"></i><span>Pengguna</span></a>
    </li>
    <?php endif; ?>
    <hr class="sidebar-divider d-none d-md-block">
    <div class="text-center d-none d-md-inline">
        <button class="rounded-circle border-0" id="sidebarToggle"></button>
    </div>
</ul>
<div id="content-wrapper" class="d-flex flex-column">
    <div id="content">
        <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
            <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3"><i class="fa fa-bars"></i></button>
            <ul class="navbar-nav ml-auto">
                <li class="nav-item dropdown no-arrow">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown">
                        <span class="mr-2 d-none d-lg-inline text-gray-600 small"><?= $_SESSION['nama_lengkap'] ?> (<?= ucfirst($_SESSION['role']) ?>)</span>
                        <i class="fas fa-user-circle fa-2x text-gray-400"></i>
                    </a>
                    <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in">
                        <a class="dropdown-item" href="<?= base_url() ?>logout.php"><i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>Logout</a>
                    </div>
                </li>
            </ul>
        </nav>
        <div class="container-fluid">
