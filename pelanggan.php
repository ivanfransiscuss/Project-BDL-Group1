<?php
include 'koneksi.php';

$pesan = "";

// Proses Tambah Data (Admin & Kasir)
if (isset($_POST['tambah']) && ($role === 'Admin' || $role === 'Kasir')) {
    $id_pelanggan = mysqli_real_escape_string($conn, $_POST['id_pelanggan']);
    $nama         = mysqli_real_escape_string($conn, $_POST['nama']);
    $email        = mysqli_real_escape_string($conn, $_POST['email']);
    $no_hp        = mysqli_real_escape_string($conn, $_POST['no_hp']);

    $sql = "INSERT INTO pelanggan (id_pelanggan, nama, email, no_hp) VALUES ('$id_pelanggan', '$nama', '$email', '$no_hp')";
    if (mysqli_query($conn, $sql)) {
        $pesan = "<div class='alert alert-success'>Data pelanggan berhasil ditambahkan!</div>";
    } else {
        $pesan = "<div class='alert alert-danger'>Gagal menambah data: " . mysqli_error($conn) . "</div>";
    }
}

// Proses Edit Data (Admin & Kasir)
if (isset($_POST['edit']) && ($role === 'Admin' || $role === 'Kasir')) {
    $id_pelanggan = mysqli_real_escape_string($conn, $_POST['id_pelanggan']);
    $nama         = mysqli_real_escape_string($conn, $_POST['nama']);
    $email        = mysqli_real_escape_string($conn, $_POST['email']);
    $no_hp        = mysqli_real_escape_string($conn, $_POST['no_hp']);

    $sql = "UPDATE pelanggan SET nama='$nama', email='$email', no_hp='$no_hp' WHERE id_pelanggan='$id_pelanggan'";
    if (mysqli_query($conn, $sql)) {
        $pesan = "<div class='alert alert-success'>Data pelanggan berhasil diperbarui!</div>";
    } else {
        $pesan = "<div class='alert alert-danger'>Gagal mengubah data: " . mysqli_error($conn) . "</div>";
    }
}

// Proses Hapus Data (Khusus Admin karena hanya Admin yang punya hak DELETE di GRANT)
if (isset($_GET['hapus']) && $role === 'Admin') {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    $sql = "DELETE FROM pelanggan WHERE id_pelanggan='$id_hapus'";
    if (mysqli_query($conn, $sql)) {
        $pesan = "<div class='alert alert-success'>Data pelanggan berhasil dihapus!</div>";
    } else {
        $pesan = "<div class='alert alert-danger'>Gagal menghapus (data terikat transaksi): " . mysqli_error($conn) . "</div>";
    }
}

// Ambil seluruh data pelanggan
$query_pelanggan = mysqli_query($conn, "SELECT * FROM pelanggan ORDER BY id_pelanggan ASC");

include 'navbar.php';
?>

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
                <table class="table table-hover table-bordered align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th>ID Pelanggan</th>
                            <th>Nama Lengkap</th>
                            <th>Email</th>
                            <th>No. HP</th>
                            <?php if ($role !== 'Viewer') : ?>
                                <th class="text-center" width="160">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($query_pelanggan)) : ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($row['id_pelanggan']); ?></td>
                            <td><?= htmlspecialchars($row['nama']); ?></td>
                            <td><?= htmlspecialchars($row['email']); ?></td>
                            <td><?= htmlspecialchars($row['no_hp']); ?></td>
                            <?php if ($role !== 'Viewer') : ?>
                            <td class="text-center">
                                <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $row['id_pelanggan']; ?>">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </button>
                                <?php if ($role === 'Admin') : ?>
                                    <a href="pelanggan.php?hapus=<?= $row['id_pelanggan']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus pelanggan ini?')">
                                        <i class="bi bi-trash"></i> Hapus
                                    </a>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                        </tr>

                        <!-- Modal Edit Pelanggan -->
                        <div class="modal fade" id="modalEdit<?= $row['id_pelanggan']; ?>" tabindex="-1">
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
                                                <input type="text" name="id_pelanggan" class="form-control" value="<?= htmlspecialchars($row['id_pelanggan']); ?>" readonly>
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
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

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

</body>
</html>