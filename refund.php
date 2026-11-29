<?php
include 'koneksi.php';

// mengaktifkan laporan error MySQLi agar error constraint dan hak akses bisa ditangkap try-catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!function_exists('rupiah')) {
    function rupiah($angka)
    {
        return 'Rp ' . number_format((float)$angka, 0, ',', '.');
    }
}

$bisa_ubah = in_array($role, ['Admin', 'Kasir'], true);
$is_admin  = ($role === 'Admin');

// proses tambah draft refund, pencairan lunas, simulasi rollback, dan hapus data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_role(['Admin', 'Kasir']);

    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $id_refund       = trim($_POST['id_refund'] ?? '');
        $id_retur        = trim($_POST['id_retur'] ?? '');
        $id_petugas      = trim($_POST['id_petugas'] ?? '');
        $nominal_refund  = $_POST['nominal_refund'] ?? '';
        $metode_transfer = trim($_POST['metode_transfer'] ?? '');

        try {
            if ($id_refund === '' || $id_retur === '' || $id_petugas === '' || $metode_transfer === '') {
                throw new Exception('Semua kolom draft refund wajib diisi.');
            }
            if ($nominal_refund === '' || !is_numeric($nominal_refund) || (float)$nominal_refund < 0) {
                throw new Exception('Nominal refund harus berupa angka minimal 0.');
            }

            $nominal = (float)$nominal_refund;

            // memulai transaction untuk menyimpan draft refund baru
            mysqli_begin_transaction($conn);

            $stmt = mysqli_prepare($conn,
                "INSERT INTO refund (id_refund, id_retur, id_petugas, nominal_refund, metode_transfer, status_bayar)
                 VALUES (?, ?, ?, ?, ?, 'Draft')");
            mysqli_stmt_bind_param($stmt, 'sssds', $id_refund, $id_retur, $id_petugas, $nominal, $metode_transfer);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);
            $_SESSION['flash'] = ['success', "Draft refund $id_refund berhasil disimpan."];
        } catch (Throwable $e) {
            try {
                mysqli_rollback($conn);
            } catch (Throwable $ignore) {
            }
            $_SESSION['flash'] = ['danger', 'Gagal menyimpan draft refund (ROLLBACK): ' . $e->getMessage()];
        }

        header('Location: refund.php');
        exit;
    }

    if ($aksi === 'lunas') {
        $id_refund = trim($_POST['id_refund'] ?? '');

        try {
            if ($id_refund === '') {
                throw new Exception('ID refund tidak valid.');
            }

            // memulai transaction untuk mencairkan refund dari Draft menjadi Lunas
            mysqli_begin_transaction($conn);

            $stmt = mysqli_prepare($conn,
                "UPDATE refund SET status_bayar = 'Lunas' WHERE id_refund = ? AND status_bayar = 'Draft'");
            mysqli_stmt_bind_param($stmt, 's', $id_refund);
            mysqli_stmt_execute($stmt);
            $baris_diubah = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);

            if ($baris_diubah <= 0) {
                throw new Exception("Refund $id_refund tidak ditemukan atau sudah berstatus Lunas.");
            }

            mysqli_commit($conn);
            $_SESSION['flash'] = ['success', "Pencairan refund $id_refund berhasil ditandai Lunas (COMMIT)."];
        } catch (Throwable $e) {
            try {
                mysqli_rollback($conn);
            } catch (Throwable $ignore) {
            }
            $_SESSION['flash'] = ['danger', 'Gagal mencairkan refund (ROLLBACK): ' . $e->getMessage()];
        }

        header('Location: refund.php');
        exit;
    }

    if ($aksi === 'uji_rollback') {
        wajib_role(['Admin']);
        $id_refund = trim($_POST['id_refund'] ?? '');

        try {
            if ($id_refund === '') {
                throw new Exception('ID refund tidak valid.');
            }

            // simulasi transaction lalu dibatalkan dengan ROLLBACK untuk pembuktian Milestone 4
            mysqli_begin_transaction($conn);

            $stmt = mysqli_prepare($conn,
                "UPDATE refund SET status_bayar = 'Lunas' WHERE id_refund = ? AND status_bayar = 'Draft'");
            mysqli_stmt_bind_param($stmt, 's', $id_refund);
            mysqli_stmt_execute($stmt);
            $baris_diubah = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);

            if ($baris_diubah <= 0) {
                throw new Exception("Refund $id_refund harus berstatus Draft untuk simulasi rollback.");
            }

            $stmt = mysqli_prepare($conn, "SELECT status_bayar FROM refund WHERE id_refund = ?");
            mysqli_stmt_bind_param($stmt, 's', $id_refund);
            mysqli_stmt_execute($stmt);
            $status_sementara = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['status_bayar'] ?? '-';
            mysqli_stmt_close($stmt);

            // batalkan perubahan agar status kembali ke kondisi awal
            mysqli_rollback($conn);

            $stmt = mysqli_prepare($conn, "SELECT status_bayar FROM refund WHERE id_refund = ?");
            mysqli_stmt_bind_param($stmt, 's', $id_refund);
            mysqli_stmt_execute($stmt);
            $status_akhir = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['status_bayar'] ?? '-';
            mysqli_stmt_close($stmt);

            $_SESSION['flash'] = [
                'warning',
                "Simulasi ROLLBACK pada $id_refund berhasil: status sempat menjadi $status_sementara, lalu dibatalkan sehingga kembali ke $status_akhir."
            ];
        } catch (Throwable $e) {
            try {
                mysqli_rollback($conn);
            } catch (Throwable $ignore) {
            }
            $_SESSION['flash'] = ['danger', 'Simulasi rollback gagal: ' . $e->getMessage()];
        }

        header('Location: refund.php');
        exit;
    }

    if ($aksi === 'hapus') {
        wajib_role(['Admin']);
        $id_refund = trim($_POST['id_refund'] ?? '');

        try {
            if ($id_refund === '') {
                throw new Exception('ID refund tidak valid.');
            }

            // hapus data refund (hanya diizinkan untuk akun Admin)
            $stmt = mysqli_prepare($conn, "DELETE FROM refund WHERE id_refund = ?");
            mysqli_stmt_bind_param($stmt, 's', $id_refund);
            mysqli_stmt_execute($stmt);
            $baris_terhapus = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);

            if ($baris_terhapus <= 0) {
                throw new Exception("Data refund $id_refund tidak ditemukan.");
            }

            $_SESSION['flash'] = ['success', "Data refund $id_refund berhasil dihapus."];
        } catch (Throwable $e) {
            $_SESSION['flash'] = ['danger', 'Gagal menghapus data refund: ' . $e->getMessage()];
        }

        header('Location: refund.php');
        exit;
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$filter_status = $_GET['status'] ?? '';
if (!in_array($filter_status, ['', 'Draft', 'Lunas'], true)) {
    $filter_status = '';
}
$cek_petugas = trim($_GET['cek_petugas'] ?? '');

$ringkasan = [
    'total_lunas' => 0,
    'jml_lunas'   => 0,
    'total_draft' => 0,
    'jml_draft'   => 0,
];
$daftar_refund     = [];
$semua_petugas     = [];
$petugas_finance   = [];
$opsi_retur        = [];
$saran_id_refund   = 'RFD-016';
$hasil_cek_refund  = null;
$nama_cek_petugas  = '';
$error_muat_data   = '';

try {
    // ambil ringkasan total nominal dan jumlah data untuk status Lunas dan Draft
    $res_ringkas = mysqli_query($conn,
        "SELECT
            COALESCE(SUM(CASE WHEN status_bayar = 'Lunas' THEN nominal_refund ELSE 0 END), 0) AS total_lunas,
            COALESCE(SUM(CASE WHEN status_bayar = 'Lunas' THEN 1 ELSE 0 END), 0) AS jml_lunas,
            COALESCE(SUM(CASE WHEN status_bayar = 'Draft' THEN nominal_refund ELSE 0 END), 0) AS total_draft,
            COALESCE(SUM(CASE WHEN status_bayar = 'Draft' THEN 1 ELSE 0 END), 0) AS jml_draft
         FROM refund");
    $row_ringkas = mysqli_fetch_assoc($res_ringkas);
    if ($row_ringkas) {
        $ringkasan = $row_ringkas;
    }

    // ambil daftar petugas untuk fitur cek total refund dan form draft
    $res_ptg = mysqli_query($conn,
        "SELECT id_petugas, nama, peran
         FROM petugas
         ORDER BY (peran = 'Finance') DESC, nama ASC");
    while ($row = mysqli_fetch_assoc($res_ptg)) {
        $semua_petugas[] = $row;
        if ($row['peran'] === 'Finance') {
            $petugas_finance[] = $row;
        }
        if ($cek_petugas !== '' && $row['id_petugas'] === $cek_petugas) {
            $nama_cek_petugas = $row['nama'] . ' (' . $row['peran'] . ')';
        }
    }

    // panggil Stored Procedure parameter IN dan OUT untuk menghitung total refund Lunas per petugas
    if ($cek_petugas !== '') {
        $stmt = mysqli_prepare($conn, "CALL TotalRefundPetugas(?, @hasil_refund)");
        mysqli_stmt_bind_param($stmt, 's', $cek_petugas);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // bersihkan sisa result set agar tidak muncul error Commands out of sync
        while (mysqli_more_results($conn) && mysqli_next_result($conn)) {
        }

        $res_hasil = mysqli_query($conn, "SELECT @hasil_refund AS total_nominal");
        $row_hasil = mysqli_fetch_assoc($res_hasil);
        $hasil_cek_refund = (float)($row_hasil['total_nominal'] ?? 0);
    }

    // ambil daftar refund dengan JOIN multi-tabel
    $sql_refund = "
        SELECT
            rf.id_refund,
            rf.id_retur,
            rf.id_petugas,
            rf.nominal_refund,
            rf.metode_transfer,
            rf.status_bayar,
            pr.id_transaksi,
            pl.nama AS nama_pelanggan,
            pt.nama AS nama_petugas,
            pt.peran AS peran_petugas
        FROM refund rf
        JOIN pengajuan_retur pr ON rf.id_retur = pr.id_retur
        JOIN transaksi t ON pr.id_transaksi = t.id_transaksi
        JOIN pelanggan pl ON t.id_pelanggan = pl.id_pelanggan
        JOIN petugas pt ON rf.id_petugas = pt.id_petugas
    ";

    if ($filter_status !== '') {
        $sql_refund .= " WHERE rf.status_bayar = ? ";
    }

    $sql_refund .= " ORDER BY CAST(SUBSTRING(rf.id_refund, 5) AS UNSIGNED) DESC, rf.id_refund DESC";

    $stmt = mysqli_prepare($conn, $sql_refund);
    if ($filter_status !== '') {
        mysqli_stmt_bind_param($stmt, 's', $filter_status);
    }
    mysqli_stmt_execute($stmt);
    $res_refund = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res_refund)) {
        $daftar_refund[] = $row;
    }
    mysqli_stmt_close($stmt);

    // ambil saran ID refund dan daftar retur Disetujui yang belum memiliki data refund
    if ($bisa_ubah) {
        $res_last = mysqli_query($conn,
            "SELECT MAX(CAST(SUBSTRING(id_refund, 5) AS UNSIGNED)) AS no_akhir
             FROM refund
             WHERE id_refund REGEXP '^RFD-[0-9]+$'");
        $row_last = mysqli_fetch_assoc($res_last);
        $next_no  = ((int)($row_last['no_akhir'] ?? 0)) + 1;
        $saran_id_refund = 'RFD-' . str_pad((string)$next_no, 3, '0', STR_PAD_LEFT);

        $res_opsi_retur = mysqli_query($conn,
            "SELECT
                pr.id_retur,
                pr.id_transaksi,
                pl.nama AS nama_pelanggan,
                COALESCE(SUM(dr.jumlah_retur * prd.harga), 0) AS estimasi_nominal
             FROM pengajuan_retur pr
             JOIN transaksi t ON pr.id_transaksi = t.id_transaksi
             JOIN pelanggan pl ON t.id_pelanggan = pl.id_pelanggan
             LEFT JOIN refund rf ON pr.id_retur = rf.id_retur
             LEFT JOIN detail_retur dr ON pr.id_retur = dr.id_retur
             LEFT JOIN produk prd ON dr.id_produk = prd.id_produk
             WHERE pr.status = 'Disetujui'
               AND rf.id_refund IS NULL
             GROUP BY pr.id_retur, pr.id_transaksi, pl.nama
             ORDER BY pr.tanggal_pengajuan DESC");
        while ($row = mysqli_fetch_assoc($res_opsi_retur)) {
            $opsi_retur[] = $row;
        }
    }
} catch (mysqli_sql_exception $e) {
    $error_muat_data = $e->getMessage();
}

$daftar_metode = [
    'BCA Transfer',
    'BCA Virtual Account',
    'Mandiri Transfer',
    'BNI Virtual Account',
    'BRI Transfer',
    'GoPay Corporate',
    'OVO Bisnis',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manajemen Refund - Logistik DC Cakung</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<?php if (file_exists(__DIR__ . '/navbar.php')): ?>
    <?php include 'navbar.php'; ?>
<?php else: ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="index.php">Logistik DC Cakung</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navUtama">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navUtama">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="index.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="produk.php">Produk</a></li>
                <li class="nav-item"><a class="nav-link" href="pelanggan.php">Pelanggan</a></li>
                <li class="nav-item"><a class="nav-link" href="petugas.php">Petugas</a></li>
                <li class="nav-item"><a class="nav-link" href="transaksi.php">Transaksi</a></li>
                <li class="nav-item"><a class="nav-link" href="retur.php">Retur</a></li>
                <li class="nav-item"><a class="nav-link active" href="refund.php">Refund</a></li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <span class="badge text-bg-secondary"><?= htmlspecialchars($role) ?></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </div>
</nav>
<?php endif; ?>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Manajemen Pencairan Refund</h3>
        <span class="badge text-bg-secondary">
            <?= htmlspecialchars($_SESSION['db_user']) ?> (<?= htmlspecialchars($role) ?>)
        </span>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash[0]) ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($flash[1]) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error_muat_data !== ''): ?>
        <div class="alert alert-danger">Gagal memuat data refund: <?= htmlspecialchars($error_muat_data) ?></div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card text-bg-success shadow-sm h-100">
                <div class="card-body">
                    <div class="small">Total Refund Lunas</div>
                    <div class="fs-4 fw-bold"><?= rupiah($ringkasan['total_lunas']) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-primary shadow-sm h-100">
                <div class="card-body">
                    <div class="small">Jumlah Refund Lunas</div>
                    <div class="fs-2 fw-bold"><?= (int)$ringkasan['jml_lunas'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-warning shadow-sm h-100">
                <div class="card-body">
                    <div class="small">Total Refund Draft</div>
                    <div class="fs-4 fw-bold"><?= rupiah($ringkasan['total_draft']) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-secondary shadow-sm h-100">
                <div class="card-body">
                    <div class="small">Jumlah Refund Draft</div>
                    <div class="fs-2 fw-bold"><?= (int)$ringkasan['jml_draft'] ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header fw-semibold">
            Cek Rekap Nominal Refund Lunas per Petugas <small class="text-muted">(Stored Procedure TotalRefundPetugas IN &amp; OUT)</small>
        </div>
        <div class="card-body">
            <form method="get" class="row g-2 align-items-end">
                <?php if ($filter_status !== ''): ?>
                    <input type="hidden" name="status" value="<?= htmlspecialchars($filter_status) ?>">
                <?php endif; ?>
                <div class="col-md-6">
                    <label class="form-label small mb-1">Pilih Petugas</label>
                    <select name="cek_petugas" class="form-select" required>
                        <option value="">-- pilih petugas --</option>
                        <?php foreach ($semua_petugas as $ptg): ?>
                            <option value="<?= htmlspecialchars($ptg['id_petugas']) ?>" <?= $cek_petugas === $ptg['id_petugas'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ptg['id_petugas'] . ' - ' . $ptg['nama'] . ' [' . $ptg['peran'] . ']') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Cek Total</button>
                    <?php if ($cek_petugas !== ''): ?>
                        <a href="refund.php<?= $filter_status !== '' ? '?status=' . urlencode($filter_status) : '' ?>" class="btn btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
                <?php if ($hasil_cek_refund !== null): ?>
                    <div class="col-md-3">
                        <div class="border rounded bg-light px-3 py-2">
                            <div class="small text-muted"><?= htmlspecialchars($nama_cek_petugas ?: $cek_petugas) ?></div>
                            <div class="fw-bold text-success fs-5"><?= rupiah($hasil_cek_refund) ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <?php if ($bisa_ubah): ?>
    <div class="card shadow-sm mb-4">
        <div class="card-header fw-semibold">Buat Draft Refund Baru</div>
        <div class="card-body">
            <?php if ($opsi_retur): ?>
            <form method="post">
                <input type="hidden" name="aksi" value="tambah">
                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label">ID Refund</label>
                        <input type="text" name="id_refund" class="form-control" value="<?= htmlspecialchars($saran_id_refund) ?>" maxlength="15" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Retur Disetujui (Belum Refund)</label>
                        <select name="id_retur" id="pilih_retur" class="form-select" required>
                            <option value="" data-estimasi="">-- pilih retur --</option>
                            <?php foreach ($opsi_retur as $or): ?>
                                <option value="<?= htmlspecialchars($or['id_retur']) ?>" data-estimasi="<?= (float)$or['estimasi_nominal'] ?>">
                                    <?= htmlspecialchars($or['id_retur'] . ' - ' . $or['id_transaksi'] . ' (' . $or['nama_pelanggan'] . ')') ?>
                                    [Est. <?= rupiah($or['estimasi_nominal']) ?>]
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Petugas Finance</label>
                        <select name="id_petugas" class="form-select" required>
                            <option value="">-- pilih --</option>
                            <?php foreach ($petugas_finance as $pf): ?>
                                <option value="<?= htmlspecialchars($pf['id_petugas']) ?>">
                                    <?= htmlspecialchars($pf['id_petugas'] . ' - ' . $pf['nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Nominal Refund</label>
                        <input type="number" name="nominal_refund" id="nominal_refund" class="form-control" min="0" step="0.01" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Metode Transfer</label>
                        <select name="metode_transfer" class="form-select" required>
                            <?php foreach ($daftar_metode as $mtd): ?>
                                <option value="<?= htmlspecialchars($mtd) ?>"><?= htmlspecialchars($mtd) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mt-3 d-flex align-items-center gap-3">
                    <button type="submit" class="btn btn-primary">Simpan Draft Refund</button>
                    <small class="text-muted">Status awal otomatis tersimpan sebagai <strong>Draft</strong>.</small>
                </div>
            </form>
            <?php else: ?>
                <div class="text-muted">Semua pengajuan retur berstatus Disetujui sudah memiliki data refund.</div>
            <?php endif; ?>
        </div>
    </div>
    <?php else: ?>
        <div class="alert alert-info py-2 mb-4">
            Mode lihat saja: peran <strong><?= htmlspecialchars($role) ?></strong> dapat melihat daftar refund dan mengecek rekap petugas lewat Stored Procedure.
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-header fw-semibold d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>Daftar Pencairan Refund <small class="text-muted">(JOIN 5 Tabel)</small></span>
            <form method="get" class="d-flex align-items-center gap-2">
                <?php if ($cek_petugas !== ''): ?>
                    <input type="hidden" name="cek_petugas" value="<?= htmlspecialchars($cek_petugas) ?>">
                <?php endif; ?>
                <select name="status" class="form-select form-select-sm" style="width: auto;">
                    <option value="" <?= $filter_status === '' ? 'selected' : '' ?>>Semua Status</option>
                    <option value="Draft" <?= $filter_status === 'Draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="Lunas" <?= $filter_status === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
                </select>
                <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                <?php if ($filter_status !== ''): ?>
                    <a href="refund.php<?= $cek_petugas !== '' ? '?cek_petugas=' . urlencode($cek_petugas) : '' ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover table-sm bg-white align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID Refund</th>
                        <th>Retur / Transaksi</th>
                        <th>Pelanggan</th>
                        <th>Petugas</th>
                        <th class="text-end">Nominal</th>
                        <th>Metode Transfer</th>
                        <th>Status Bayar</th>
                        <?php if ($bisa_ubah): ?>
                            <th class="text-center">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php if ($daftar_refund): ?>
                    <?php foreach ($daftar_refund as $rf): ?>
                        <?php $badge_bayar = $rf['status_bayar'] === 'Lunas' ? 'text-bg-success' : 'text-bg-warning'; ?>
                        <tr>
                            <td class="fw-semibold"><?= htmlspecialchars($rf['id_refund']) ?></td>
                            <td>
                                <div><?= htmlspecialchars($rf['id_retur']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($rf['id_transaksi']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($rf['nama_pelanggan']) ?></td>
                            <td>
                                <div><?= htmlspecialchars($rf['nama_petugas']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($rf['id_petugas']) ?> (<?= htmlspecialchars($rf['peran_petugas']) ?>)</small>
                            </td>
                            <td class="text-end fw-semibold"><?= rupiah($rf['nominal_refund']) ?></td>
                            <td><?= htmlspecialchars($rf['metode_transfer']) ?></td>
                            <td><span class="badge <?= $badge_bayar ?>"><?= htmlspecialchars($rf['status_bayar']) ?></span></td>
                            <?php if ($bisa_ubah): ?>
                                <td class="text-center">
                                    <div class="d-inline-flex gap-1 flex-wrap justify-content-center">
                                        <?php if ($rf['status_bayar'] === 'Draft'): ?>
                                            <form method="post" class="d-inline">
                                                <input type="hidden" name="aksi" value="lunas">
                                                <input type="hidden" name="id_refund" value="<?= htmlspecialchars($rf['id_refund']) ?>">
                                                <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Cairkan dan tandai Lunas refund <?= htmlspecialchars($rf['id_refund']) ?>?')">Tandai Lunas</button>
                                            </form>
                                            <?php if ($is_admin): ?>
                                                <form method="post" class="d-inline">
                                                    <input type="hidden" name="aksi" value="uji_rollback">
                                                    <input type="hidden" name="id_refund" value="<?= htmlspecialchars($rf['id_refund']) ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-warning" title="Simulasi UAS: ubah ke Lunas lalu ROLLBACK ke Draft">Uji Rollback</button>
                                                </form>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <small class="text-muted align-self-center">Selesai</small>
                                        <?php endif; ?>

                                        <?php if ($is_admin): ?>
                                            <form method="post" class="d-inline">
                                                <input type="hidden" name="aksi" value="hapus">
                                                <input type="hidden" name="id_refund" value="<?= htmlspecialchars($rf['id_refund']) ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus data refund <?= htmlspecialchars($rf['id_refund']) ?>?')">Hapus</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="<?= $bisa_ubah ? 8 : 7 ?>" class="text-center text-muted py-3">Belum ada data pencairan refund.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($bisa_ubah && $opsi_retur): ?>
<script>
    const pilihRetur = document.getElementById('pilih_retur');
    const inputNominal = document.getElementById('nominal_refund');
    pilihRetur.addEventListener('change', () => {
        const estimasi = pilihRetur.options[pilihRetur.selectedIndex].dataset.estimasi;
        if (estimasi !== '') {
            inputNominal.value = estimasi;
        }
    });
</script>
<?php endif; ?>
</body>
</html>
