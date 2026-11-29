<?php
// File koneksi ke database, dipanggil di semua halaman dengan include 'koneksi.php';
// $conn = koneksi database, $role = peran user (Admin / Kasir / Viewer)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// kalau belum login, pindah ke halaman login
if (empty($_SESSION['db_user'])) {
    header('Location: login.php');
    exit;
}

$host = 'localhost';
$db   = 'db_logistik_cakung';

// konek pakai akun MySQL user yang login, jadi hak akses GRANT/REVOKE ikut berlaku
$conn = mysqli_connect($host, $_SESSION['db_user'], $_SESSION['db_pass'], $db);

if (!$conn) {
    session_destroy();
    die('Koneksi database gagal: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');

$role = $_SESSION['role'];

// batasi halaman berdasarkan peran, contoh: wajib_role(['Admin', 'Kasir']);
function wajib_role(array $diizinkan)
{
    global $role;
    if (!in_array($role, $diizinkan, true)) {
        http_response_code(403);
        die('<div style="font-family:sans-serif;padding:2rem">Akses ditolak untuk peran ' . htmlspecialchars($role) . '.</div>');
    }
}
