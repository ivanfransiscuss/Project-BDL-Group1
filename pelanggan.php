<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
include 'koneksi.php';

// Proses Tambah Data (Admin & Kasir)
if (isset($_POST['tambah']) && ($role === 'Admin' || $role === 'Kasir')) {
    $id_pelanggan = trim($_POST['id_pelanggan']);
    $nama         = trim($_POST['nama']);
    $email        = trim($_POST['email']);
    $no_hp        = trim($_POST['no_hp']);

    try {
        $stmt = mysqli_prepare($conn, "INSERT INTO pelanggan (id_pelanggan, nama, email, no_hp) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssss", $id_pelanggan, $nama, $email, $no_hp);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $_SESSION['pesan'] = "<div class='alert alert-success alert-dismissible fade show'>Data pelanggan berhasil ditambahkan!<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } catch (mysqli_sql_exception $e) {
        $_SESSION['pesan'] = "<div class='alert alert-danger alert-dismissible fade show'>Gagal menambah data (ID atau Email mungkin sudah terdaftar): " . htmlspecialchars($e->getMessage()) . "<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
    header("Location: pelanggan.php");
    exit;
}

// Proses Edit Data (Admin & Kasir)
if (isset($_POST['edit']) && ($role === 'Admin' || $role === 'Kasir')) {
    $id_pelanggan = trim($_POST['id_pelanggan']);
    $nama         = trim($_POST['nama']);
    $email        = trim($_POST['email']);
    $no_hp        = trim($_POST['no_hp']);

    try {
        $stmt = mysqli_prepare($conn, "UPDATE pelanggan SET nama = ?, email = ?, no_hp = ? WHERE id_pelanggan = ?");
        mysqli_stmt_bind_param($stmt, "ssss", $nama, $email, $no_hp, $id_pelanggan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $_SESSION['pesan'] = "<div class='alert alert-success alert-dismissible fade show'>Data pelanggan berhasil diperbarui!<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } catch (mysqli_sql_exception $e) {
        $_SESSION['pesan'] = "<div class='alert alert-danger alert-dismissible fade show'>Gagal mengubah data (Email mungkin sudah digunakan): " . htmlspecialchars($e->getMessage()) . "<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
    header("Location: pelanggan.php");
    exit;
}

// Proses Hapus Data via POST (Khusus Admin)
if (isset($_POST['hapus']) && $role === 'Admin') {
    $id_hapus = trim($_POST['id_hapus']);

    try {
        $stmt = mysqli_prepare($conn, "DELETE FROM pelanggan WHERE id_pelanggan = ?");
        mysqli_stmt_bind_param($stmt, "s", $id_hapus);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $_SESSION['pesan'] = "<div class='alert alert-success alert-dismissible fade show'>Data pelanggan berhasil dihapus!<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } catch (mysqli_sql_exception $e) {
        $_SESSION['pesan'] = "<div class='alert alert-danger alert-dismissible fade show'>Gagal menghapus pelanggan karena masih memiliki riwayat transaksi.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
    header("Location: pelanggan.php");
    exit;
}

// Ambil notifikasi dari session (PRG)
$pesan = "";
if (isset($_SESSION['pesan'])) {
    $pesan = $_SESSION['pesan'];
    unset($_SESSION['pesan']);
}

// Ambil seluruh data pelanggan ke array agar bisa dipakai ulang untuk modal
$data_pelanggan = [];
$query_pelanggan = mysqli_query($conn, "SELECT * FROM pelanggan ORDER BY id_pelanggan ASC");
while ($row = mysqli_fetch_assoc($query_pelanggan)) {
    $data_pelanggan[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Data Pelanggan - DC Cakung</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">

<?php include 'navbar.php'; ?>

<div class="container pb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold"><i class="bi bi-people-fill text-primary me-2"></i>Master Data Pelanggan</h3>
        <?php if ($role === 'Admin' || $role === 'Kasir') : ?>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="bi bi-plus-circle me-1"></i>Tambah Pelanggan
            </button>
        <?php endif; ?>
    </div>

    <?= $pesan; ?>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-primary">
                        <tr>
                            <th>ID Pelanggan</th>
                            <th>Nama Lengkap</th>
                            <th>Email</th>
                            <th>No. HP</th>
                            <?php if ($role !== 'Viewer') : ?>
                                <th class="text-center" width="180">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data_pelanggan as $row) : ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($row['id_pelanggan']); ?></td>
                            <td><?= htmlspecialchars($row['nama']); ?></td>
                            <td><?= htmlspecialchars($row['email']); ?></td>
                            <td><?= htmlspecialchars($row['no_hp']); ?></td>
                            <?php if ($role !== 'Viewer') : ?>
                            <td class="text-center">
                                <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalEdit<?= htmlspecialchars($row['id_pelanggan']); ?>">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </button>
                                <?php if ($role === 'Admin') : ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus pelanggan ini?')">
                                        <input type="hidden" name="id_hapus" value="<?= htmlspecialchars($row['id_pelanggan']); ?>">
                                        <button type="submit" name="hapus" class="btn btn-danger btn-sm">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Pelanggan (Diletakkan di luar tabel agar HTML valid) -->
<?php if ($role !== 'Viewer') : ?>
    <?php foreach ($data_pelanggan as $row) : ?>
    <div class="modal fade" id="modalEdit<?= htmlspecialchars($row['id_pelanggan']); ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Data Pelanggan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">ID Pelanggan</label>
                            <input type="text" name="id_pelanggan" class="form-control bg-light" value="<?= htmlspecialchars($row['id_pelanggan']); ?>" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama Pelanggan</label>
                            <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($row['nama']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($row['email']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">No. HP</label>
                            <input type="text" name="no_hp" class="form-control" value="<?= htmlspecialchars($row['no_hp']); ?>" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="edit" class="btn btn-warning">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <!-- Modal Tambah Pelanggan -->
    <div class="modal fade" id="modalTambah" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Tambah Pelanggan Baru</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">ID Pelanggan (Contoh: PLG-016)</label>
                            <input type="text" name="id_pelanggan" class="form-control" placeholder="PLG-016" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">No. HP</label>
                            <input type="text" name="no_hp" class="form-control" placeholder="0812..." required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>