<?php
session_start();
if (isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
require_once 'config/database.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = escape($_POST['username']);
    $password = md5($_POST['password']);
    $result = query("SELECT * FROM users WHERE username='$username' AND password='$password'");
    if ($result && $result->num_rows > 0) {
        $user = fetch_assoc($result);
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['role'] = $user['role'];
        header('Location: index.php'); exit;
    } else { $error = 'Username atau password salah!'; }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Toko Kelontong</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/startbootstrap-sb-admin-2@4.1.4/css/sb-admin-2.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-gradient-primary">
    <div class="container">
        <div class="row justify-content-center" style="min-height:100vh;align-items:center;">
            <div class="col-xl-5 col-lg-6 col-md-8">
                <div class="card o-hidden border-0 shadow-lg">
                    <div class="card-body p-5">
                        <div class="text-center">
                            <h1 class="h4 text-gray-900 mb-1"><i class="fas fa-store text-primary"></i> Toko Kelontong</h1>
                            <p class="mb-4 text-muted small">Sistem Transaksi Penjualan</p>
                        </div>
                        <?php if ($error): ?><div class="alert alert-danger py-2 small"><?= $error ?></div><?php endif; ?>
                        <form method="POST" class="user">
                            <div class="form-group"><input type="text" name="username" class="form-control form-control-user" placeholder="Username" required autofocus></div>
                            <div class="form-group"><input type="password" name="password" class="form-control form-control-user" placeholder="Password" required></div>
                            <button type="submit" class="btn btn-primary btn-user btn-block"><i class="fas fa-sign-in-alt mr-1"></i> Login</button>
                        </form>
                        <hr>
                        <div class="text-center text-muted small">
                            Demo: <strong>admin</strong> / <strong>admin123</strong> atau <strong>kasir</strong> / <strong>kasir123</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
