<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
include 'koneksi.php';

// Proses Tambah Data (Admin & Kasir)
if (isset($_POST['tambah']) && ($role === 'Admin' || $role === 'Kasir')) {
    $id_petugas = trim($_POST['id_petugas']);
    $nama       = trim($_POST['nama']);
    $peran      = trim($_POST['peran']);

    try {
        $stmt = mysqli_prepare($conn, "INSERT INTO petugas (id_petugas, nama, peran) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sss", $id_petugas, $nama, $peran);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $_SESSION['pesan'] = "<div class='alert alert-success alert-dismissible fade show'>Data petugas berhasil ditambahkan!<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } catch (mysqli_sql_exception $e) {
        $_SESSION['pesan'] = "<div class='alert alert-danger alert-dismissible fade show'>Gagal menambah data (ID Petugas mungkin sudah terdaftar): " . htmlspecialchars($e->getMessage()) . "<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
    header("Location: petugas.php");
    exit;
}

// Proses Edit Data (Admin & Kasir)
if (isset($_POST['edit']) && ($role === 'Admin' || $role === 'Kasir')) {
    $id_petugas = trim($_POST['id_petugas']);
    $nama       = trim($_POST['nama']);
    $peran      = trim($_POST['peran']);

    try {
        $stmt = mysqli_prepare($conn, "UPDATE petugas SET nama = ?, peran = ? WHERE id_petugas = ?");
        mysqli_stmt_bind_param($stmt, "sss", $nama, $peran, $id_petugas);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $_SESSION['pesan'] = "<div class='alert alert-success alert-dismissible fade show'>Data petugas berhasil diperbarui!<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } catch (mysqli_sql_exception $e) {
        $_SESSION['pesan'] = "<div class='alert alert-danger alert-dismissible fade show'>Gagal mengubah data: " . htmlspecialchars($e->getMessage()) . "<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
    header("Location: petugas.php");
    exit;
}

// Proses Hapus Data via POST (Khusus Admin)
if (isset($_POST['hapus']) && $role === 'Admin') {
    $id_hapus = trim($_POST['id_hapus']);

    try {
        $stmt = mysqli_prepare($conn, "DELETE FROM petugas WHERE id_petugas = ?");
        mysqli_stmt_bind_param($stmt, "s", $id_hapus);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $_SESSION['pesan'] = "<div class='alert alert-success alert-dismissible fade show'>Data petugas berhasil dihapus!<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } catch (mysqli_sql_exception $e) {
        $_SESSION['pesan'] = "<div class='alert alert-danger alert-dismissible fade show'>Gagal menghapus petugas karena masih terikat dengan data pencairan refund.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
    header("Location: petugas.php");
    exit;
}

// Ambil notifikasi dari session (PRG)
$pesan = "";
if (isset($_SESSION['pesan'])) {
    $pesan = $_SESSION['pesan'];
    unset($_SESSION['pesan']);
}

// Ambil seluruh data petugas ke array
$data_petugas = [];
$query_petugas = mysqli_query($conn, "SELECT * FROM petugas ORDER BY id_petugas ASC");
while ($row = mysqli_fetch_assoc($query_petugas)) {
    $data_petugas[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Data Petugas - DC Cakung</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">

<?php include 'navbar.php'; ?>

<div class="container pb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold"><i class="bi bi-person-vcard-fill text-primary me-2"></i>Master Data Petugas</h3>
        <?php if ($role === 'Admin' || $role === 'Kasir') : ?>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="bi bi-plus-circle me-1"></i>Tambah Petugas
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
                            <th>ID Petugas</th>
                            <th>Nama Petugas</th>
                            <th>Peran / Divisi</th>
                            <?php if ($role !== 'Viewer') : ?>
                                <th class="text-center" width="180">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data_petugas as $row) : ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($row['id_petugas']); ?></td>
                            <td><?= htmlspecialchars($row['nama']); ?></td>
                            <td>
                                <span class="badge <?= ($row['peran'] == 'Finance') ? 'bg-success' : 'bg-info text-dark'; ?>">
                                    <?= htmlspecialchars($row['peran']); ?>
                                </span>
                            </td>
                            <?php if ($role !== 'Viewer') : ?>
                            <td class="text-center">
                                <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalEdit<?= htmlspecialchars($row['id_petugas']); ?>">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </button>
                                <?php if ($role === 'Admin') : ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus petugas ini?')">
                                        <input type="hidden" name="id_hapus" value="<?= htmlspecialchars($row['id_petugas']); ?>">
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

<!-- Modal Edit Petugas (Diletakkan di luar tabel agar HTML valid) -->
<?php if ($role !== 'Viewer') : ?>
    <?php foreach ($data_petugas as $row) : ?>
    <div class="modal fade" id="modalEdit<?= htmlspecialchars($row['id_petugas']); ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Data Petugas</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">ID Petugas</label>
                            <input type="text" name="id_petugas" class="form-control bg-light" value="<?= htmlspecialchars($row['id_petugas']); ?>" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama Petugas</label>
                            <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($row['nama']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Peran</label>
                            <select name="peran" class="form-select" required>
                                <option value="Finance" <?= ($row['peran'] == 'Finance') ? 'selected' : ''; ?>>Finance</option>
                                <option value="Verifikator" <?= ($row['peran'] == 'Verifikator') ? 'selected' : ''; ?>>Verifikator</option>
                            </select>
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

    <!-- Modal Tambah Petugas -->
    <div class="modal fade" id="modalTambah" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Tambah Petugas Baru</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">ID Petugas (Contoh: PTG-016)</label>
                            <input type="text" name="id_petugas" class="form-control" placeholder="PTG-016" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama Petugas</label>
                            <input type="text" name="nama" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Peran</label>
                            <select name="peran" class="form-select" required>
                                <option value="Finance">Finance</option>
                                <option value="Verifikator">Verifikator</option>
                            </select>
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