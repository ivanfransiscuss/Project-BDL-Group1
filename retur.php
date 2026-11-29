<?php
include 'koneksi.php';

// Mengaktifkan ;aporan error MySQLi agar error Trigger dan hak akses bisa ditangkap
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!function_exists('rupiah')) {
    function rupiah($angka)
    {
        return 'Rp ' . number_format((float)$angka, 0, ',', '.');
    }
}

$bisa_ubah = in_array($role, ['Admin', 'Kasir'], true);

//pengajuan retur baru dan verifikasi status retur
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_role(['Admin', 'Kasir']);

    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $id_retur       = trim($_POST['id_retur'] ?? '');
        $id_transaksi   = trim($_POST['id_transaksi'] ?? '');
        $id_produk      = trim($_POST['id_produk'] ?? '');
        $jumlah_retur   = (int)($_POST['jumlah_retur'] ?? 0);
        $kondisi_barang = trim($_POST['kondisi_barang'] ?? '');
        $alasan_retur   = trim($_POST['alasan_retur'] ?? '');
        $foto_bukti     = trim($_POST['foto_bukti'] ?? '');

        if ($foto_bukti === '') {
            $foto_bukti = '/uploads/bukti_retur.jpg';
        }

        $daftar_kondisi = ['Rusak', 'Cacat', 'Salah Kirim', 'Bocor'];

        try {
            if ($id_retur === '' || $id_transaksi === '' || $id_produk === '' || $alasan_retur === '') {
                throw new Exception('Semua kolom pengajuan retur wajib diisi.');
            }
            if ($jumlah_retur <= 0) {
                throw new Exception('Jumlah retur harus lebih dari 0.');
            }
            if (!in_array($kondisi_barang, $daftar_kondisi, true)) {
                throw new Exception('Kondisi barang tidak valid.');
            }

            // memulai transaction agar insert header dan detail retur bersifat atomik
            mysqli_begin_transaction($conn);

            $stmt = mysqli_prepare($conn,
                "INSERT INTO pengajuan_retur (id_retur, id_transaksi, tanggal_pengajuan, alasan_retur, foto_bukti, status)
                 VALUES (?, ?, NOW(), ?, ?, 'Pending')");
            mysqli_stmt_bind_param($stmt, 'ssss', $id_retur, $id_transaksi, $alasan_retur, $foto_bukti);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            // melakukan insert detail retur akan memicu trigger trg_before_insert_detail_retur untuk validasi barang dan jumlah
            $stmt = mysqli_prepare($conn,
                "INSERT INTO detail_retur (id_retur, id_produk, jumlah_retur, kondisi_barang)
                 VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'ssis', $id_retur, $id_produk, $jumlah_retur, $kondisi_barang);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);
            $_SESSION['flash'] = ['success', "Pengajuan retur $id_retur berhasil disimpan dengan status Pending."];
        } catch (Throwable $e) {
            try {
                mysqli_rollback($conn);
            } catch (Throwable $ignore) {
            }
            $_SESSION['flash'] = ['danger', 'Pengajuan retur dibatalkan (ROLLBACK): ' . $e->getMessage()];
        }

        header('Location: retur.php');
        exit;
    }

    if ($aksi === 'verifikasi') {
        $id_retur    = trim($_POST['id_retur'] ?? '');
        $status_baru = trim($_POST['status_baru'] ?? '');

        try {
            if ($id_retur === '' || !in_array($status_baru, ['Disetujui', 'Ditolak'], true)) {
                throw new Exception('Permintaan verifikasi retur tidak valid.');
            }

            // mengecek apakah retur memiliki barang berkondisi Salah Kirim untuk informasi notifikasi Trigger
            $stmt = mysqli_prepare($conn,
                "SELECT COUNT(*) AS jml FROM detail_retur WHERE id_retur = ? AND kondisi_barang = 'Salah Kirim'");
            mysqli_stmt_bind_param($stmt, 's', $id_retur);
            mysqli_stmt_execute($stmt);
            $cek = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            $ada_salah_kirim = ((int)($cek['jml'] ?? 0)) > 0;
            mysqli_stmt_close($stmt);

            // memanggil Stored Procedure untuk update status retur dan memicu Trigger restock bila Disetujui
            $stmt = mysqli_prepare($conn, "CALL UpdateStatusRetur(?, ?)");
            mysqli_stmt_bind_param($stmt, 'ss', $id_retur, $status_baru);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ($status_baru === 'Disetujui' && $ada_salah_kirim) {
                $_SESSION['flash'] = ['success', "Retur $id_retur disetujui. Stok produk berkondisi Salah Kirim otomatis bertambah oleh Trigger."];
            } else {
                $_SESSION['flash'] = ['success', "Status retur $id_retur berhasil diperbarui menjadi $status_baru."];
            }
        } catch (Throwable $e) {
            $_SESSION['flash'] = ['danger', 'Gagal memperbarui status retur: ' . $e->getMessage()];
        }

        header('Location: retur.php');
        exit;
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// mengambil parameter filter untuk memanfaatkan composite index idx_retur_status_tanggal
$filter_status = $_GET['status'] ?? '';
$tgl_dari      = trim($_GET['tgl_dari'] ?? '');
$tgl_sampai    = trim($_GET['tgl_sampai'] ?? '');
$urutan        = ($_GET['urutan'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

if (!in_array($filter_status, ['', 'Pending', 'Disetujui', 'Ditolak'], true)) {
    $filter_status = '';
}

$daftar_retur     = [];
$opsi_transaksi   = [];
$opsi_produk      = [];
$rekap_harian     = [];
$arsip_retur      = [];
$saran_id_retur   = 'RTR-016';
$error_muat_data  = '';

try {
    //menyusun kondisi WHERE dengan prepared statement
    $where  = [];
    $types  = '';
    $params = [];

    if ($filter_status !== '') {
        $where[]  = 'pr.status = ?';
        $types   .= 's';
        $params[] = $filter_status;
    }
    if ($tgl_dari !== '') {
        $where[]  = 'pr.tanggal_pengajuan >= ?';
        $types   .= 's';
        $params[] = $tgl_dari . ' 00:00:00';
    }
    if ($tgl_sampai !== '') {
        $where[]  = 'pr.tanggal_pengajuan <= ?';
        $types   .= 's';
        $params[] = $tgl_sampai . ' 23:59:59';
    }

    $sql_retur = "
        SELECT
            pr.id_retur,
            pr.id_transaksi,
            pr.tanggal_pengajuan,
            pr.alasan_retur,
            pr.foto_bukti,
            pr.status,
            pl.nama AS nama_pelanggan,
            GROUP_CONCAT(
                CONCAT(p.nama_produk, ' (', dr.jumlah_retur, ' unit - ', dr.kondisi_barang, ')')
                ORDER BY dr.id_detail_retur ASC
                SEPARATOR '||'
            ) AS rincian_barang
        FROM pengajuan_retur pr
        JOIN transaksi t ON pr.id_transaksi = t.id_transaksi
        JOIN pelanggan pl ON t.id_pelanggan = pl.id_pelanggan
        LEFT JOIN detail_retur dr ON pr.id_retur = dr.id_retur
        LEFT JOIN produk p ON dr.id_produk = p.id_produk
    ";

    if ($where) {
        $sql_retur .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql_retur .= "
        GROUP BY pr.id_retur, pr.id_transaksi, pr.tanggal_pengajuan, pr.alasan_retur, pr.foto_bukti, pr.status, pl.nama
        ORDER BY pr.tanggal_pengajuan $urutan
    ";

    $stmt = mysqli_prepare($conn, $sql_retur);
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res_retur = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res_retur)) {
        $daftar_retur[] = $row;
    }
    mysqli_stmt_close($stmt);

    // mengambil data transaksi Lunas dan produk untuk form pengajuan retur
    if ($bisa_ubah) {
        $res_last = mysqli_query($conn,
            "SELECT MAX(CAST(SUBSTRING(id_retur, 5) AS UNSIGNED)) AS no_akhir
             FROM pengajuan_retur
             WHERE id_retur REGEXP '^RTR-[0-9]+$'");
        $row_last = mysqli_fetch_assoc($res_last);
        $next_no  = ((int)($row_last['no_akhir'] ?? 0)) + 1;
        $saran_id_retur = 'RTR-' . str_pad((string)$next_no, 3, '0', STR_PAD_LEFT);

        $res_trx = mysqli_query($conn,
            "SELECT t.id_transaksi, pl.nama, t.total_bayar
             FROM transaksi t
             JOIN pelanggan pl ON t.id_pelanggan = pl.id_pelanggan
             WHERE t.status = 'Lunas'
             ORDER BY t.tanggal_transaksi DESC");
        while ($row = mysqli_fetch_assoc($res_trx)) {
            $opsi_transaksi[] = $row;
        }

        $res_prd = mysqli_query($conn, "SELECT id_produk, nama_produk, stok FROM produk ORDER BY nama_produk ASC");
        while ($row = mysqli_fetch_assoc($res_prd)) {
            $opsi_produk[] = $row;
        }
    }

    // mengambil hasil Event Scheduler Milestone 4
    $res_rekap = mysqli_query($conn, "SELECT * FROM rekap_retur_harian ORDER BY tanggal_rekap DESC");
    while ($row = mysqli_fetch_assoc($res_rekap)) {
        $rekap_harian[] = $row;
    }

    $res_arsip = mysqli_query($conn, "SELECT * FROM arsip_pengajuan_retur ORDER BY tanggal_diarsipkan DESC");
    while ($row = mysqli_fetch_assoc($res_arsip)) {
        $arsip_retur[] = $row;
    }
} catch (mysqli_sql_exception $e) {
    $error_muat_data = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manajemen Retur - Logistik DC Cakung</title>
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
                <li class="nav-item"><a class="nav-link active" href="retur.php">Retur</a></li>
                <li class="nav-item"><a class="nav-link" href="refund.php">Refund</a></li>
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
        <h3 class="mb-0">Manajemen Pengajuan Retur</h3>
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
        <div class="alert alert-danger">Gagal memuat data retur: <?= htmlspecialchars($error_muat_data) ?></div>
    <?php endif; ?>

    <?php if ($bisa_ubah): ?>
    <div class="card shadow-sm mb-4">
        <div class="card-header fw-semibold">Ajukan Retur Barang Baru</div>
        <div class="card-body">
            <form method="post">
                <input type="hidden" name="aksi" value="tambah">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">ID Retur</label>
                        <input type="text" name="id_retur" class="form-control" value="<?= htmlspecialchars($saran_id_retur) ?>" maxlength="15" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Transaksi Lunas</label>
                        <select name="id_transaksi" class="form-select" required>
                            <option value="">-- pilih transaksi --</option>
                            <?php foreach ($opsi_transaksi as $trx): ?>
                                <option value="<?= htmlspecialchars($trx['id_transaksi']) ?>">
                                    <?= htmlspecialchars($trx['id_transaksi'] . ' - ' . $trx['nama']) ?>
                                    (<?= rupiah($trx['total_bayar']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Produk Diretur</label>
                        <select name="id_produk" class="form-select" required>
                            <option value="">-- pilih produk --</option>
                            <?php foreach ($opsi_produk as $prd): ?>
                                <option value="<?= htmlspecialchars($prd['id_produk']) ?>">
                                    <?= htmlspecialchars($prd['id_produk'] . ' - ' . $prd['nama_produk']) ?>
                                    (stok <?= (int)$prd['stok'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Jumlah Retur</label>
                        <input type="number" name="jumlah_retur" class="form-control" min="1" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Kondisi Barang</label>
                        <select name="kondisi_barang" class="form-select" required>
                            <option value="Rusak">Rusak</option>
                            <option value="Cacat">Cacat</option>
                            <option value="Salah Kirim">Salah Kirim</option>
                            <option value="Bocor">Bocor</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Path Foto Bukti</label>
                        <input type="text" name="foto_bukti" class="form-control" value="/uploads/bukti_retur.jpg" maxlength="255" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Alasan Retur</label>
                        <textarea name="alasan_retur" class="form-control" rows="2" placeholder="Jelaskan kendala barang yang diterima..." required></textarea>
                    </div>
                </div>
                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">Simpan Pengajuan Retur</button>
                </div>
            </form>
        </div>
    </div>
    <?php else: ?>
        <div class="alert alert-info py-2 mb-4">
            Mode lihat saja: peran <strong><?= htmlspecialchars($role) ?></strong> hanya dapat melihat daftar retur dan monitoring Event Scheduler.
        </div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-header fw-semibold">
            Daftar Pengajuan Retur <small class="text-muted">(JOIN & Index idx_retur_status_tanggal)</small>
        </div>
        <div class="card-body border-bottom">
            <form method="get" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="" <?= $filter_status === '' ? 'selected' : '' ?>>Semua Status</option>
                        <option value="Pending" <?= $filter_status === 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="Disetujui" <?= $filter_status === 'Disetujui' ? 'selected' : '' ?>>Disetujui</option>
                        <option value="Ditolak" <?= $filter_status === 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Tanggal Dari</label>
                    <input type="date" name="tgl_dari" class="form-control form-control-sm" value="<?= htmlspecialchars($tgl_dari) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Tanggal Sampai</label>
                    <input type="date" name="tgl_sampai" class="form-control form-control-sm" value="<?= htmlspecialchars($tgl_sampai) ?>">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <select name="urutan" class="form-select form-select-sm">
                        <option value="desc" <?= $urutan === 'DESC' ? 'selected' : '' ?>>Terbaru</option>
                        <option value="asc" <?= $urutan === 'ASC' ? 'selected' : '' ?>>Terlama</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                    <a href="retur.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover table-sm bg-white align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID Retur</th>
                        <th>Tanggal</th>
                        <th>Transaksi / Pelanggan</th>
                        <th>Rincian Barang</th>
                        <th>Alasan & Bukti</th>
                        <th>Status</th>
                        <?php if ($bisa_ubah): ?>
                            <th class="text-center">Verifikasi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php if ($daftar_retur): ?>
                    <?php foreach ($daftar_retur as $r): ?>
                        <?php
                        $badge_status = 'text-bg-warning';
                        if ($r['status'] === 'Disetujui') {
                            $badge_status = 'text-bg-success';
                        } elseif ($r['status'] === 'Ditolak') {
                            $badge_status = 'text-bg-danger';
                        }
                        ?>
                        <tr>
                            <td class="fw-semibold"><?= htmlspecialchars($r['id_retur']) ?></td>
                            <td><?= htmlspecialchars($r['tanggal_pengajuan']) ?></td>
                            <td>
                                <div><?= htmlspecialchars($r['id_transaksi']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($r['nama_pelanggan']) ?></small>
                            </td>
                            <td>
                                <?php if (!empty($r['rincian_barang'])): ?>
                                    <?php foreach (explode('||', $r['rincian_barang']) as $item_brg): ?>
                                        <div><?= htmlspecialchars($item_brg) ?></div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div><?= htmlspecialchars($r['alasan_retur']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($r['foto_bukti']) ?></small>
                            </td>
                            <td>
                                <span class="badge <?= $badge_status ?>"><?= htmlspecialchars($r['status']) ?></span>
                            </td>
                            <?php if ($bisa_ubah): ?>
                                <td class="text-center">
                                    <?php if ($r['status'] === 'Pending'): ?>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="aksi" value="verifikasi">
                                            <input type="hidden" name="id_retur" value="<?= htmlspecialchars($r['id_retur']) ?>">
                                            <button type="submit" name="status_baru" value="Disetujui" class="btn btn-sm btn-success" onclick="return confirm('Setujui pengajuan retur <?= htmlspecialchars($r['id_retur']) ?>?')">Setujui</button>
                                            <button type="submit" name="status_baru" value="Ditolak" class="btn btn-sm btn-danger" onclick="return confirm('Tolak pengajuan retur <?= htmlspecialchars($r['id_retur']) ?>?')">Tolak</button>
                                        </form>
                                    <?php else: ?>
                                        <small class="text-muted">Selesai</small>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="<?= $bisa_ubah ? 7 : 6 ?>" class="text-center text-muted py-3">Belum ada data pengajuan retur.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-rekap" type="button" role="tab">
                        Rekap Retur Harian <small class="text-muted">(Event Scheduler)</small>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-arsip" type="button" role="tab">
                        Arsip Retur &gt; 30 Hari <small class="text-muted">(Event Scheduler)</small>
                    </button>
                </li>
            </ul>
        </div>
        <div class="tab-content">
            <div class="tab-pane fade show active" id="tab-rekap" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-striped table-sm mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal Rekap</th>
                                <th class="text-end">Total Pengajuan</th>
                                <th class="text-end">Total Disetujui</th>
                                <th class="text-end">Total Refund</th>
                                <th>Waktu Eksekusi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($rekap_harian): ?>
                            <?php foreach ($rekap_harian as $rk): ?>
                                <tr>
                                    <td><?= htmlspecialchars($rk['tanggal_rekap']) ?></td>
                                    <td class="text-end"><?= (int)$rk['total_pengajuan'] ?></td>
                                    <td class="text-end"><?= (int)$rk['total_disetujui'] ?></td>
                                    <td class="text-end"><?= rupiah($rk['total_refund']) ?></td>
                                    <td><?= htmlspecialchars($rk['waktu_eksekusi']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada data rekap harian.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="tab-pane fade" id="tab-arsip" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-striped table-sm mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID Retur</th>
                                <th>ID Transaksi</th>
                                <th>Tanggal Pengajuan</th>
                                <th>Alasan</th>
                                <th>Status</th>
                                <th>Tanggal Diarsipkan</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($arsip_retur): ?>
                            <?php foreach ($arsip_retur as $ar): ?>
                                <tr>
                                    <td><?= htmlspecialchars($ar['id_retur']) ?></td>
                                    <td><?= htmlspecialchars($ar['id_transaksi']) ?></td>
                                    <td><?= htmlspecialchars($ar['tanggal_pengajuan']) ?></td>
                                    <td><?= htmlspecialchars($ar['alasan_retur']) ?></td>
                                    <td><span class="badge text-bg-secondary"><?= htmlspecialchars($ar['status']) ?></span></td>
                                    <td><?= htmlspecialchars($ar['tanggal_diarsipkan']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center text-muted py-3">Belum ada data retur yang diarsipkan.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
