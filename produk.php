<?php
require_once 'koneksi.php';

// $conn dan $role sudah disiapkan oleh koneksi.php
// Nilai $role dari login.php umumnya 'Admin', 'Kasir', atau 'Viewer'.
// Akses baca katalog dibiarkan terbuka untuk semua peran yang login.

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

// Sesuaikan nama kolom dan parameter Stored Function dengan db_logistik_cakung.sql
$sql = "SELECT
            p.id_produk,
            p.nama_produk,
            p.kategori,
            p.stok,
            p.harga,
            total_stok_terjual(p.id_produk) AS stok_terjual,
            hitung_diskon_logistik(p.id_produk) AS diskon_persen
        FROM produk p";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY p.nama_produk ASC';

$rows     = [];
$errorMsg = '';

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
} else {
    $errorMsg = 'Gagal menyiapkan statement kueri: ' . mysqli_error($conn);
}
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
      <a href="index.php" class="btn btn-outline-secondary btn-sm">Kembali ke Dashboard</a>
    </div>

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

    <?php if ($errorMsg !== ''): ?>
      <div class="alert alert-danger" role="alert">
        <?= htmlspecialchars($errorMsg) ?>
      </div>
    <?php endif; ?>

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
              <th class="text-end">Diskon</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($rows)): ?>
              <tr>
                <td colspan="7" class="text-center py-4 text-muted">Tidak ada data produk yang cocok.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($rows as $row): ?>
                <?php
                  $terjual = $row['stok_terjual'] ?? 0;
                  $diskon  = $row['diskon_persen'] ?? 0;
                ?>
                <tr>
                  <td><?= htmlspecialchars((string)($row['id_produk'] ?? '')) ?></td>
                  <td><?= htmlspecialchars((string)($row['nama_produk'] ?? '')) ?></td>
                  <td><?= htmlspecialchars((string)($row['kategori'] ?? '')) ?></td>
                  <td class="text-end"><?= (int)($row['stok'] ?? 0) ?></td>
                  <td class="text-end">Rp <?= number_format((float)($row['harga'] ?? 0), 0, ',', '.') ?></td>
                  <td class="text-end"><?= htmlspecialchars((string)$terjual) ?></td>
                  <td class="text-end"><?= htmlspecialchars((string)$diskon) ?>%</td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>