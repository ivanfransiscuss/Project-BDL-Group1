<?php
// Mengambil nama file halaman yang sedang dibuka agar menu terlihat aktif
$halaman_aktif = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Logistik & Retur - DC Cakung</title>
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            <i class="bi bi-box-seam me-2"></i>DC Cakung
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?= ($halaman_aktif == 'index.php') ? 'active fw-bold' : ''; ?>" href="index.php">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($halaman_aktif == 'produk.php') ? 'active fw-bold' : ''; ?>" href="produk.php">Produk</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($halaman_aktif == 'transaksi.php') ? 'active fw-bold' : ''; ?>" href="transaksi.php">Transaksi</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($halaman_aktif == 'retur.php') ? 'active fw-bold' : ''; ?>" href="retur.php">Retur</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($halaman_aktif == 'refund.php') ? 'active fw-bold' : ''; ?>" href="refund.php">Refund</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($halaman_aktif == 'pelanggan.php') ? 'active fw-bold' : ''; ?>" href="pelanggan.php">Pelanggan</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($halaman_aktif == 'petugas.php') ? 'active fw-bold' : ''; ?>" href="petugas.php">Petugas</a>
                </li>
            </ul>

            <div class="d-flex align-items-center text-white">
                <span class="badge bg-light text-primary me-3">
                    <i class="bi bi-person-badge me-1"></i>Peran: <?= isset($role) ? htmlspecialchars($role) : 'User'; ?>
                </span>
                <a href="logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin keluar dari sistem?')">
                    <i class="bi bi-box-arrow-right me-1"></i>Logout
                </a>
            </div>
        </div>
    </div>
</nav>

<!-- Bootstrap 5 JS Bundle CDN -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>