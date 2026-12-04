<?php
require_once 'koneksi.php';

// $conn dan $role disiapkan oleh koneksi.php
$roleNormalized = strtolower(trim((string)($role ?? '')));

$canCreateEdit = in_array($roleNormalized, ['admin', 'kasir', 'kasir / finance'], true);
$canDelete     = in_array($roleNormalized, ['admin'], true);

$successMsg = '';
$errorMsg   = '';

// Pertahankan parameter filter saat redirect setelah aksi CRUD
$redirectParams = [];
foreach (['q', 'kategori', 'stok'] as $filterKey) {
    if (isset($_GET[$filterKey]) && trim((string)$_GET[$filterKey]) !== '') {
        $redirectParams[$filterKey] = trim((string)$_GET[$filterKey]);
    }
}
$redirectUrl = 'produk.php' . (!empty($redirectParams) ? '?' . http_build_query($redirectParams) : '');

// --- PROSES CRUD (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim((string)($_POST['action'] ?? ''));

    if ($action === 'tambah') {
        if (!$canCreateEdit) {
            $errorMsg = 'Akses ditolak: hanya Admin dan Kasir yang dapat menambah produk.';
        } else {
            $idProduk   = strtoupper(trim((string)($_POST['id_produk'] ?? '')));
            $namaProduk = trim((string)($_POST['nama_produk'] ?? ''));
            $kategoriIn = trim((string)($_POST['kategori'] ?? ''));
            $stokIn     = filter_var($_POST['stok'] ?? null, FILTER_VALIDATE_INT);
            $hargaIn    = filter_var($_POST['harga'] ?? null, FILTER_VALIDATE_FLOAT);

            if ($idProduk === '' || $namaProduk === '' || $kategoriIn === '' || $stokIn === false || $stokIn < 0 || $hargaIn === false || $hargaIn < 0) {
                $errorMsg = 'Data tambah produk tidak valid. Pastikan ID, Nama, Kategori terisi, serta Stok dan Harga tidak bernilai negatif.';
            } else {
                $stmtInsert = mysqli_prepare(
                    $conn,
                    'INSERT INTO produk (id_produk, nama_produk, kategori, stok, harga) VALUES (?, ?, ?, ?, ?)'
                );
                if ($stmtInsert) {
                    $stokInt   = (int)$stokIn;
                    $hargaVal  = (float)$hargaIn;
                    mysqli_stmt_bind_param($stmtInsert, 'sssid', $idProduk, $namaProduk, $kategoriIn, $stokInt, $hargaVal);
                    if (mysqli_stmt_execute($stmtInsert)) {
                        mysqli_stmt_close($stmtInsert);
                        $sep = str_contains($redirectUrl, '?') ? '&' : '?';
                        header('Location: ' . $redirectUrl . $sep . 'msg=added');
                        exit;
                    } else {
                        $errorMsg = 'Gagal menambah produk: ' . mysqli_stmt_error($stmtInsert);
                    }
                    mysqli_stmt_close($stmtInsert);
                } else {
                    $errorMsg = 'Gagal menyiapkan statement tambah produk: ' . mysqli_error($conn);
                }
            }
        }
    } elseif ($action === 'edit') {
        if (!$canCreateEdit) {
            $errorMsg = 'Akses ditolak: hanya Admin dan Kasir yang dapat mengubah data produk.';
        } else {
            $idProduk   = strtoupper(trim((string)($_POST['id_produk'] ?? '')));
            $namaProduk = trim((string)($_POST['nama_produk'] ?? ''));
            $kategoriIn = trim((string)($_POST['kategori'] ?? ''));
            $stokIn     = filter_var($_POST['stok'] ?? null, FILTER_VALIDATE_INT);
            $hargaIn    = filter_var($_POST['harga'] ?? null, FILTER_VALIDATE_FLOAT);

            if ($idProduk === '' || $namaProduk === '' || $kategoriIn === '' || $stokIn === false || $stokIn < 0 || $hargaIn === false || $hargaIn < 0) {
                $errorMsg = 'Data edit produk tidak valid. Pastikan semua field terisi dengan benar.';
            } else {
                $stmtUpdate = mysqli_prepare(
                    $conn,
                    'UPDATE produk SET nama_produk = ?, kategori = ?, stok = ?, harga = ? WHERE id_produk = ?'
                );
                if ($stmtUpdate) {
                    $stokInt  = (int)$stokIn;
                    $hargaVal = (float)$hargaIn;
                    mysqli_stmt_bind_param($stmtUpdate, 'ssids', $namaProduk, $kategoriIn, $stokInt, $hargaVal, $idProduk);
                    if (mysqli_stmt_execute($stmtUpdate)) {
                        $affected = mysqli_stmt_affected_rows($stmtUpdate);
                        mysqli_stmt_close($stmtUpdate);
                        if ($affected === 0) {
                            $errorMsg = 'Produk tidak ditemukan atau tidak ada perubahan data.';
                        } else {
                            $sep = str_contains($redirectUrl, '?') ? '&' : '?';
                            header('Location: ' . $redirectUrl . $sep . 'msg=updated');
                            exit;
                        }
                    } else {
                        $errorMsg = 'Gagal memperbarui produk: ' . mysqli_stmt_error($stmtUpdate);
                        mysqli_stmt_close($stmtUpdate);
                    }
                } else {
                    $errorMsg = 'Gagal menyiapkan statement edit produk: ' . mysqli_error($conn);
                }
            }
        }
    } elseif ($action === 'hapus') {
        if (!$canDelete) {
            $errorMsg = 'Akses ditolak: hanya Admin yang memiliki izin menghapus produk.';
        } else {
            $idProduk = strtoupper(trim((string)($_POST['id_produk'] ?? '')));
            if ($idProduk === '') {
                $errorMsg = 'ID produk tidak valid untuk dihapus.';
            } else {
                $stmtDelete = mysqli_prepare($conn, 'DELETE FROM produk WHERE id_produk = ?');
                if ($stmtDelete) {
                    mysqli_stmt_bind_param($stmtDelete, 's', $idProduk);
                    if (mysqli_stmt_execute($stmtDelete)) {
                        $affected = mysqli_stmt_affected_rows($stmtDelete);
                        mysqli_stmt_close($stmtDelete);
                        if ($affected === 0) {
                            $errorMsg = 'Produk tidak ditemukan atau sudah dihapus.';
                        } else {
                            $sep = str_contains($redirectUrl, '?') ? '&' : '?';
                            header('Location: ' . $redirectUrl . $sep . 'msg=deleted');
                            exit;
                        }
                    } else {
                        $errno = mysqli_stmt_errno($stmtDelete);
                        if ($errno === 1451) {
                            $errorMsg = 'Produk tidak dapat dihapus karena sudah dipakai pada data transaksi atau retur.';
                        } else {
                            $errorMsg = 'Gagal menghapus produk: ' . mysqli_stmt_error($stmtDelete);
                        }
                        mysqli_stmt_close($stmtDelete);
                    }
                } else {
                    $errorMsg = 'Gagal menyiapkan statement hapus produk: ' . mysqli_error($conn);
                }
            }
        }
    }
}

// Pesan notifikasi setelah redirect
if (isset($_GET['msg'])) {
    $msgCode = (string)$_GET['msg'];
    if ($msgCode === 'added') {
        $successMsg = 'Produk baru berhasil ditambahkan ke katalog.';
    } elseif ($msgCode === 'updated') {
        $successMsg = 'Data produk berhasil diperbarui.';
    } elseif ($msgCode === 'deleted') {
        $successMsg = 'Produk berhasil dihapus dari katalog.';
    }
}

// --- FILTER & KATALOG PRODUK ---
$keyword  = trim($_GET['q'] ?? '');
$kategori = trim($_GET['kategori'] ?? '');
$stokMode = trim($_GET['stok'] ?? '');

$where  = [];
$types  = '';
$params = [];

// Pencarian nama produk (memanfaatkan indeks idx_produk_nama dengan prefix LIKE)
if ($keyword !== '') {
    $where[]  = 'p.nama_produk LIKE ?';
    $types   .= 's';
    $params[] = $keyword . '%';
}

// Filter kategori & stok (sejalan dengan indeks idx_produk_kategori_stok)
if ($kategori !== '') {
    $where[]  = 'p.kategori = ?';
    $types   .= 's';
    $params[] = $kategori;
}

if ($stokMode === 'kritis') {
    $where[] = 'p.stok <= 10';
} elseif ($stokMode === 'tersedia') {
    $where[] = 'p.stok > 0';
}

$sql = "SELECT
            p.id_produk,
            p.nama_produk,
            p.kategori,
            p.stok,
            p.harga,
            total_stok_terjual(p.id_produk) AS stok_terjual,
            hitung_diskon_logistik(p.harga * 10) AS estimasi_diskon_10_unit
        FROM produk p";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY p.nama_produk ASC';

$rows = [];
$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $rows[] = $row;
            }
            mysqli_free_result($result);
        }
    } else {
        $errorMsg = 'Gagal menjalankan kueri katalog: ' . mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
} elseif ($errorMsg === '') {
    $errorMsg = 'Gagal menyiapkan statement kueri: ' . mysqli_error($conn);
}

$showActionCol = $canCreateEdit || $canDelete;
$colspanCount  = $showActionCol ? 8 : 7;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Katalog Produk - DC Cakung</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <?php if (file_exists('navbar.php')) { require_once 'navbar.php'; } ?>

  <div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h1 class="h3 mb-1">Katalog Produk</h1>
        <small class="text-muted">Peran aktif: <?= htmlspecialchars((string)($role ?? '-')) ?></small>
      </div>
      <div class="d-flex gap-2">
        <?php if ($canCreateEdit): ?>
          <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahProduk">
            + Tambah Produk
          </button>
        <?php endif; ?>
        <a href="index.php" class="btn btn-outline-secondary btn-sm">Kembali ke Dashboard</a>
      </div>
    </div>

    <?php if ($successMsg !== ''): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($successMsg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    <?php endif; ?>

    <?php if ($errorMsg !== ''): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($errorMsg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    <?php endif; ?>

    <form method="GET" class="card card-body mb-4 shadow-sm">
      <div class="row g-2">
        <div class="col-md-5">
          <label for="q" class="form-label visually-hidden">Nama Produk</label>
          <input id="q" type="text" name="q" class="form-control"
                 placeholder="Cari nama produk..."
                 value="<?= htmlspecialchars($keyword) ?>">
        </div>
        <div class="col-md-4">
          <label for="kategori" class="form-label visually-hidden">Kategori</label>
          <input id="kategori" type="text" name="kategori" class="form-control"
                 placeholder="Filter kategori..."
                 value="<?= htmlspecialchars($kategori) ?>">
        </div>
        <div class="col-md-3 d-flex gap-2">
          <label for="stok" class="form-label visually-hidden">Status Stok</label>
          <select id="stok" name="stok" class="form-select">
            <option value="">Semua Stok</option>
            <option value="tersedia" <?= $stokMode === 'tersedia' ? 'selected' : '' ?>>Stok Tersedia (&gt; 0)</option>
            <option value="kritis" <?= $stokMode === 'kritis' ? 'selected' : '' ?>>Stok Kritis (&le; 10)</option>
          </select>
          <button type="submit" class="btn btn-primary">Filter</button>
          <a href="produk.php" class="btn btn-outline-secondary">Reset</a>
        </div>
      </div>
    </form>

    <div class="card shadow-sm">
      <div class="table-responsive">
        <table class="table table-striped table-hover align-middle mb-0">
          <thead class="table-dark">
            <tr>
              <th>ID</th>
              <th>Nama Produk</th>
              <th>Kategori</th>
              <th class="text-end">Stok</th>
              <th class="text-end">Harga</th>
              <th class="text-end">Stok Terjual</th>
              <th class="text-end">Estimasi Diskon (10 Unit)</th>
              <?php if ($showActionCol): ?>
                <th class="text-center">Aksi</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($rows)): ?>
              <tr>
                <td colspan="<?= $colspanCount ?>" class="text-center py-4 text-muted">Tidak ada data produk yang cocok.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($rows as $row): ?>
                <?php
                  $idRow     = (string)($row['id_produk'] ?? '');
                  $namaRow   = (string)($row['nama_produk'] ?? '');
                  $katRow    = (string)($row['kategori'] ?? '');
                  $stokRow   = (int)($row['stok'] ?? 0);
                  $hargaRow  = (float)($row['harga'] ?? 0);
                  $terjual   = $row['stok_terjual'] ?? 0;
                  $diskonRp  = (float)($row['estimasi_diskon_10_unit'] ?? 0);
                ?>
                <tr>
                  <td><?= htmlspecialchars($idRow) ?></td>
                  <td><?= htmlspecialchars($namaRow) ?></td>
                  <td><?= htmlspecialchars($katRow) ?></td>
                  <td class="text-end"><?= $stokRow ?></td>
                  <td class="text-end">Rp <?= number_format($hargaRow, 0, ',', '.') ?></td>
                  <td class="text-end"><?= htmlspecialchars((string)$terjual) ?></td>
                  <td class="text-end">Rp <?= number_format($diskonRp, 0, ',', '.') ?></td>
                  <?php if ($showActionCol): ?>
                    <td class="text-center text-nowrap">
                      <?php if ($canCreateEdit): ?>
                        <button type="button"
                                class="btn btn-warning btn-sm btn-edit-produk"
                                data-bs-toggle="modal"
                                data-bs-target="#modalEditProduk"
                                data-id="<?= htmlspecialchars($idRow, ENT_QUOTES) ?>"
                                data-nama="<?= htmlspecialchars($namaRow, ENT_QUOTES) ?>"
                                data-kategori="<?= htmlspecialchars($katRow, ENT_QUOTES) ?>"
                                data-stok="<?= $stokRow ?>"
                                data-harga="<?= htmlspecialchars((string)$hargaRow, ENT_QUOTES) ?>">
                          Edit
                        </button>
                      <?php endif; ?>

                      <?php if ($canDelete): ?>
                        <form method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus produk <?= htmlspecialchars($idRow, ENT_QUOTES) ?>?');">
                          <input type="hidden" name="action" value="hapus">
                          <input type="hidden" name="id_produk" value="<?= htmlspecialchars($idRow, ENT_QUOTES) ?>">
                          <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                      <?php endif; ?>
                    </td>
                  <?php endif; ?>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <?php if ($canCreateEdit): ?>
    <!-- Modal Tambah Produk -->
    <div class="modal fade" id="modalTambahProduk" tabindex="-1" aria-labelledby="modalTambahProdukLabel" aria-hidden="true">
      <div class="modal-dialog">
        <form method="POST" class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="modalTambahProdukLabel">Tambah Produk Baru</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="action" value="tambah">
            <div class="mb-3">
              <label for="tambah_id_produk" class="form-label">ID Produk</label>
              <input type="text" id="tambah_id_produk" name="id_produk" class="form-control" placeholder="Contoh: PRD-010" required>
            </div>
            <div class="mb-3">
              <label for="tambah_nama_produk" class="form-label">Nama Produk</label>
              <input type="text" id="tambah_nama_produk" name="nama_produk" class="form-control" required>
            </div>
            <div class="mb-3">
              <label for="tambah_kategori" class="form-label">Kategori</label>
              <input type="text" id="tambah_kategori" name="kategori" class="form-control" required>
            </div>
            <div class="row g-2">
              <div class="col-md-6">
                <label for="tambah_stok" class="form-label">Stok</label>
                <input type="number" id="tambah_stok" name="stok" class="form-control" min="0" step="1" required>
              </div>
              <div class="col-md-6">
                <label for="tambah_harga" class="form-label">Harga Satuan (Rp)</label>
                <input type="number" id="tambah_harga" name="harga" class="form-control" min="0" step="0.01" required>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-success">Simpan Produk</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal Edit Produk -->
    <div class="modal fade" id="modalEditProduk" tabindex="-1" aria-labelledby="modalEditProdukLabel" aria-hidden="true">
      <div class="modal-dialog">
        <form method="POST" class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="modalEditProdukLabel">Edit Produk</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" id="edit_id_produk_hidden" name="id_produk">
            <div class="mb-3">
              <label for="edit_id_produk_display" class="form-label">ID Produk</label>
              <input type="text" id="edit_id_produk_display" class="form-control" disabled>
            </div>
            <div class="mb-3">
              <label for="edit_nama_produk" class="form-label">Nama Produk</label>
              <input type="text" id="edit_nama_produk" name="nama_produk" class="form-control" required>
            </div>
            <div class="mb-3">
              <label for="edit_kategori" class="form-label">Kategori</label>
              <input type="text" id="edit_kategori" name="kategori" class="form-control" required>
            </div>
            <div class="row g-2">
              <div class="col-md-6">
                <label for="edit_stok" class="form-label">Stok</label>
                <input type="number" id="edit_stok" name="stok" class="form-control" min="0" step="1" required>
              </div>
              <div class="col-md-6">
                <label for="edit_harga" class="form-label">Harga Satuan (Rp)</label>
                <input type="number" id="edit_harga" name="harga" class="form-control" min="0" step="0.01" required>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-warning">Simpan Perubahan</button>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <?php if ($canCreateEdit): ?>
  <script>
    document.querySelectorAll('.btn-edit-produk').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const id = this.getAttribute('data-id') || '';
        document.getElementById('edit_id_produk_hidden').value = id;
        document.getElementById('edit_id_produk_display').value = id;
        document.getElementById('edit_nama_produk').value = this.getAttribute('data-nama') || '';
        document.getElementById('edit_kategori').value = this.getAttribute('data-kategori') || '';
        document.getElementById('edit_stok').value = this.getAttribute('data-stok') || '0';
        document.getElementById('edit_harga').value = this.getAttribute('data-harga') || '0';
      });
    });
  </script>
  <?php endif; ?>
</body>
</html>