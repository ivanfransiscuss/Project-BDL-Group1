<?php
include 'koneksi.php';

$pesan = "";

// Proses Tambah Data (Admin & Kasir)
if (isset($_POST['tambah']) && ($role === 'Admin' || $role === 'Kasir')) {
    $id_petugas = mysqli_real_escape_string($conn, $_POST['id_petugas']);
    $nama       = mysqli_real_escape_string($conn, $_POST['nama']);
    $peran      = mysqli_real_escape_string($conn, $_POST['peran']);

    $sql = "INSERT INTO petugas (id_petugas, nama, peran) VALUES ('$id_petugas', '$nama', '$peran')";
    if (mysqli_query($conn, $sql)) {
        $pesan = "<div class='alert alert-success'>Data petugas berhasil ditambahkan!</div>";
    } else {
        $pesan = "<div class='alert alert-danger'>Gagal menambah data: " . mysqli_error($conn) . "</div>";
    }
}

// Proses Edit Data (Admin & Kasir)
if (isset($_POST['edit']) && ($role === 'Admin' || $role === 'Kasir')) {
    $id_petugas = mysqli_real_escape_string($conn, $_POST['id_petugas']);
    $nama       = mysqli_real_escape_string($conn, $_POST['nama']);
    $peran      = mysqli_real_escape_string($conn, $_POST['peran']);

    $sql = "UPDATE petugas SET nama='$nama', peran='$peran' WHERE id_petugas='$id_petugas'";
    if (mysqli_query($conn, $sql)) {
        $pesan = "<div class='alert alert-success'>Data petugas berhasil diperbarui!</div>";
    } else {
        $pesan = "<div class='alert alert-danger'>Gagal mengubah data: " . mysqli_error($conn) . "</div>";
    }
}

// Proses Hapus Data (Khusus Admin)
if (isset($_GET['hapus']) && $role === 'Admin') {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    $sql = "DELETE FROM petugas WHERE id_petugas='$id_hapus'";
    if (mysqli_query($conn, $sql)) {
        $pesan = "<div class='alert alert-success'>Data petugas berhasil dihapus!</div>";
    } else {
        $pesan = "<div class='alert alert-danger'>Gagal menghapus (petugas terikat data refund): " . mysqli_error($conn) . "</div>";
    }
}

// Ambil seluruh data petugas
$query_petugas = mysqli_query($conn, "SELECT * FROM petugas ORDER BY id_petugas ASC");

include 'navbar.php';
?>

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
                <table class="table table-hover table-bordered align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th>ID Petugas</th>
                            <th>Nama Petugas</th>
                            <th>Peran / Divisi</th>
                            <?php if ($role !== 'Viewer') : ?>
                                <th class="text-center" width="160">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($query_petugas)) : ?>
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
                                <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $row['id_petugas']; ?>">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </button>
                                <?php if ($role === 'Admin') : ?>
                                    <a href="petugas.php?hapus=<?= $row['id_petugas']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus petugas ini?')">
                                        <i class="bi bi-trash"></i> Hapus
                                    </a>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                        </tr>

                        <!-- Modal Edit Petugas -->
                        <div class="modal fade" id="modalEdit<?= $row['id_petugas']; ?>" tabindex="-1">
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
                                                <input type="text" name="id_petugas" class="form-control" value="<?= htmlspecialchars($row['id_petugas']); ?>" readonly>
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
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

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

</body>
</html>