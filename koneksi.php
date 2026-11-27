<?php
// koneksi.php - file koneksi pusat (dipakai semua halaman lewat: include 'koneksi.php';)
// Variabel koneksi: $conn
// Variabel peran  : $role  (Admin / Kasir / Viewer)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Jika belum login, arahkan ke halaman login
if (empty($_SESSION['db_user'])) {
    header('Location: login.php');
    exit;
}

$host = 'localhost';
$db   = 'db_logistik_cakung';

// Koneksi memakai akun MySQL milik user yang sedang login,
// sehingga aturan GRANT/REVOKE benar-benar berlaku di aplikasi.
$conn = mysqli_connect($host, $_SESSION['db_user'], $_SESSION['db_pass'], $db);

if (!$conn) {
    session_destroy();
    die('Koneksi database gagal: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');

$role = $_SESSION['role'];

// Pembantu: batasi halaman/aksi berdasarkan peran
// Contoh: wajib_role(['Admin', 'Kasir']);
function wajib_role(array $diizinkan)
{
    global $role;
    if (!in_array($role, $diizinkan, true)) {
        http_response_code(403);
        die('<div style="font-family:sans-serif;padding:2rem">Akses ditolak untuk peran ' . htmlspecialchars($role) . '.</div>');
    }
}
