<?php
// login.php - login memakai akun MySQL dari setup_user.sql
session_start();
mysqli_report(MYSQLI_REPORT_OFF);

$peran = [
    'admin_logistik' => 'Admin',
    'kasir_finance'  => 'Kasir',
    'viewer_gudang'  => 'Viewer',
];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';

    if (!isset($peran[$user])) {
        $error = 'Username tidak terdaftar.';
    } else {
        $tes = @mysqli_connect('localhost', $user, $pass, 'db_logistik_cakung');
        if ($tes) {
            mysqli_close($tes);
            session_regenerate_id(true);
            $_SESSION['db_user'] = $user;
            $_SESSION['db_pass'] = $pass;
            $_SESSION['role']    = $peran[$user];
            header('Location: index.php');
            exit;
        }
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Logistik DC Cakung</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container" style="max-width: 420px; margin-top: 12vh;">
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h4 class="mb-1">Sistem Logistik DC Cakung</h4>
            <p class="text-muted">Silakan login</p>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="post">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Masuk</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
