<?php
include 'koneksi.php';

//supaya kalau ada query error, halaman tidak langsung fatal error
mysqli_report(MYSQLI_REPORT_OFF);

function rupiah($angka)
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

//1 angka dari query (untuk ringkasan)
function ambil_angka($conn, $sql)
{
    $hasil = mysqli_query($conn, $sql);
    if (!$hasil) {
        return 0;
    }
    $baris = mysqli_fetch_row($hasil);
    return $baris ? $baris[0] : 0;
}

//ringkasan
$jml_transaksi = ambil_angka($conn, "SELECT COUNT(*) FROM transaksi WHERE status = 'Lunas'");
$jml_pending   = ambil_angka($conn, "SELECT COUNT(*) FROM pengajuan_retur WHERE status = 'Pending'");
$total_refund  = ambil_angka($conn, "SELECT COALESCE(SUM(nominal_refund), 0) FROM refund WHERE status_bayar = 'Lunas'");
$jml_kritis    = ambil_angka($conn, "SELECT COUNT(*) FROM view_stok_kritis");

//Data VIEW
$laporan_harian = mysqli_query($conn, "SELECT * FROM view_laporan_retur_harian ORDER BY tanggal_retur DESC");
$stok_kritis    = mysqli_query($conn, "SELECT * FROM view_stok_kritis ORDER BY stok ASC");

//CTE 1 (Milestone 2)
//peringkat kategori berdasarkan volume retur
$sql_cte1 = "
    WITH PerformaReturKategori AS (
        SELECT
            p.kategori,
            COUNT(DISTINCT pr.id_retur) AS total_kejadian_retur,
            SUM(dr.jumlah_retur) AS total_qty_diretur,
            COALESCE(SUM(r.nominal_refund), 0) AS total_nominal_refund
        FROM produk p
        JOIN detail_retur dr ON p.id_produk = dr.id_produk
        JOIN pengajuan_retur pr ON dr.id_retur = pr.id_retur
        LEFT JOIN refund r ON pr.id_retur = r.id_retur
        WHERE pr.status = 'Disetujui'
        GROUP BY p.kategori
    )
    SELECT
        kategori,
        total_kejadian_retur,
        total_qty_diretur,
        total_nominal_refund,
        DENSE_RANK() OVER (ORDER BY total_qty_diretur DESC) AS peringkat_retur_kategori
    FROM PerformaReturKategori
    ORDER BY peringkat_retur_kategori ASC";
$cte_kategori = mysqli_query($conn, $sql_cte1);

//CTE 2
//ringkasan retur dan dampak finansial per produk (multi-CTE)
$sql_cte2 = "
    WITH RingkasanReturProduk AS (
        SELECT
            p.id_produk,
            p.nama_produk,
            p.kategori,
            p.stok AS stok_saat_ini,
            SUM(dr.jumlah_retur) AS total_qty_retur
        FROM produk p
        JOIN detail_retur dr ON p.id_produk = dr.id_produk
        JOIN pengajuan_retur pr ON dr.id_retur = pr.id_retur
        WHERE pr.status = 'Disetujui'
        GROUP BY p.id_produk, p.nama_produk, p.kategori, p.stok
    ),
    FinansialRefund AS (
        SELECT
            dr.id_produk,
            SUM(rf.nominal_refund) AS total_refund_dicairkan
        FROM detail_retur dr
        JOIN refund rf ON dr.id_retur = rf.id_retur
        WHERE rf.status_bayar = 'Lunas'
        GROUP BY dr.id_produk
    )
    SELECT
        rp.id_produk,
        rp.nama_produk,
        rp.kategori,
        rp.stok_saat_ini,
        rp.total_qty_retur,
        COALESCE(fr.total_refund_dicairkan, 0) AS total_refund_lunas,
        DENSE_RANK() OVER (ORDER BY rp.total_qty_retur DESC) AS rank_frekuensi_retur
    FROM RingkasanReturProduk rp
    LEFT JOIN FinansialRefund fr ON rp.id_produk = fr.id_produk
    ORDER BY rank_frekuensi_retur ASC
    LIMIT 5";
$cte_produk = mysqli_query($conn, $sql_cte2);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - Logistik DC Cakung</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<?php
//navbar
if (file_exists('navbar.php')) {
    include 'navbar.php';
}
?>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Dashboard Operasional</h3>
        <span class="badge text-bg-secondary">
            <?= htmlspecialchars($_SESSION['db_user']) ?> (<?= htmlspecialchars($role) ?>)
        </span>
    </div>

    <!-- Kartu ringkasan -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card text-bg-primary shadow-sm h-100">
                <div class="card-body">
                    <div class="small">Transaksi Lunas</div>
                    <div class="fs-2 fw-bold"><?= (int)$jml_transaksi ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-warning shadow-sm h-100">
                <div class="card-body">
                    <div class="small">Retur Pending</div>
                    <div class="fs-2 fw-bold"><?= (int)$jml_pending ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-success shadow-sm h-100">
                <div class="card-body">
                    <div class="small">Total Refund Lunas</div>
                    <div class="fs-4 fw-bold"><?= rupiah($total_refund) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-danger shadow-sm h-100">
                <div class="card-body">
                    <div class="small">Produk Stok Kritis</div>
                    <div class="fs-2 fw-bold"><?= (int)$jml_kritis ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">

        <!-- Tabel VIEW: laporan retur harian -->
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header fw-semibold">
                    Laporan Retur Harian <small class="text-muted">(view_laporan_retur_harian)</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th class="text-end">Jumlah Retur</th>
                                <th class="text-end">Total Pencairan Dana</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($laporan_harian && mysqli_num_rows($laporan_harian) > 0): ?>
                            <?php while ($r = mysqli_fetch_assoc($laporan_harian)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['tanggal_retur']) ?></td>
                                    <td class="text-end"><?= (int)$r['jumlah_retur'] ?></td>
                                    <td class="text-end"><?= rupiah($r['total_pencairan_dana']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="3" class="text-center text-muted">Belum ada data.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tabel VIEW: stok kritis -->
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header fw-semibold">
                    Stok Kritis <small class="text-muted">(view_stok_kritis)</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Produk</th>
                                <th>Kategori</th>
                                <th class="text-end">Stok</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($stok_kritis && mysqli_num_rows($stok_kritis) > 0): ?>
                            <?php while ($s = mysqli_fetch_assoc($stok_kritis)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($s['nama_produk']) ?></td>
                                    <td><?= htmlspecialchars($s['kategori']) ?></td>
                                    <td class="text-end"><span class="badge text-bg-danger"><?= (int)$s['stok'] ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="3" class="text-center text-muted">Semua stok aman.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- CTE 1: peringkat kategori -->
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header fw-semibold">
                    Peringkat Kategori Berdasarkan Volume Retur <small class="text-muted">(CTE)</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Rank</th>
                                <th>Kategori</th>
                                <th class="text-end">Kejadian</th>
                                <th class="text-end">Total Unit</th>
                                <th class="text-end">Nilai Refund</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($cte_kategori && mysqli_num_rows($cte_kategori) > 0): ?>
                            <?php while ($k = mysqli_fetch_assoc($cte_kategori)): ?>
                                <tr>
                                    <td><span class="badge text-bg-dark"><?= (int)$k['peringkat_retur_kategori'] ?></span></td>
                                    <td><?= htmlspecialchars($k['kategori']) ?></td>
                                    <td class="text-end"><?= (int)$k['total_kejadian_retur'] ?></td>
                                    <td class="text-end"><?= (int)$k['total_qty_diretur'] ?></td>
                                    <td class="text-end"><?= rupiah($k['total_nominal_refund']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center text-muted">Belum ada data retur disetujui.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- CTE 2: retur dan dampak finansial per produk -->
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header fw-semibold">
                    Top 5 Produk: Retur dan Dampak Finansial <small class="text-muted">(Multi-CTE)</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Rank</th>
                                <th>Produk</th>
                                <th>Kategori</th>
                                <th class="text-end">Stok</th>
                                <th class="text-end">Qty Retur</th>
                                <th class="text-end">Refund Lunas</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($cte_produk && mysqli_num_rows($cte_produk) > 0): ?>
                            <?php while ($t = mysqli_fetch_assoc($cte_produk)): ?>
                                <tr>
                                    <td><span class="badge text-bg-dark"><?= (int)$t['rank_frekuensi_retur'] ?></span></td>
                                    <td><?= htmlspecialchars($t['nama_produk']) ?></td>
                                    <td><?= htmlspecialchars($t['kategori']) ?></td>
                                    <td class="text-end"><?= (int)$t['stok_saat_ini'] ?></td>
                                    <td class="text-end"><?= (int)$t['total_qty_retur'] ?></td>
                                    <td class="text-end"><?= rupiah($t['total_refund_lunas']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center text-muted">Belum ada data retur disetujui.</td></tr>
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