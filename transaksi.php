<?php
include 'koneksi.php';
wajib_role(['Admin', 'Kasir']); // Viewer ditolak

// supaya error query bisa ditangkap oleh catch lalu di-ROLLBACK
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!function_exists('rupiah')) {
    function rupiah($angka)
    {
        return 'Rp ' . number_format((float)$angka, 0, ',', '.');
    }
}

// proses simpan transaksi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_pelanggan = $_POST['id_pelanggan'] ?? '';
    $produk_in    = $_POST['id_produk'] ?? [];
    $jumlah_in    = $_POST['jumlah'] ?? [];
    $simulasi_err = isset($_POST['simulasi_error']);

    // gabungkan produk yang sama dan buang baris kosong
    $item = [];
    foreach ($produk_in as $i => $idp) {
        $jml = (int)($jumlah_in[$i] ?? 0);
        if ($idp !== '' && $jml > 0) {
            $item[$idp] = ($item[$idp] ?? 0) + $jml;
        }
    }

    try {
        if ($id_pelanggan === '') {
            throw new Exception('Pelanggan belum dipilih.');
        }
        if (!$item) {
            throw new Exception('Isi minimal satu produk dengan jumlah lebih dari 0.');
        }

        // mulai transaksi
        mysqli_begin_transaction($conn);

        // 1. simpan data transaksi lewat procedure TambahTransaksi
        // total awal 0, nanti ditambah otomatis oleh trigger
        $id_transaksi = 'TRX' . date('ymdHis');
        $total_awal   = 0;
        $stmt = mysqli_prepare($conn, "CALL TambahTransaksi(?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'ssd', $id_transaksi, $id_pelanggan, $total_awal);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // 2. simpan detail transaksi
        // trigger akan cek stok, isi harga_satuan, potong stok, dan hitung total
        $stmt = mysqli_prepare($conn,
            "INSERT INTO detail_transaksi (id_transaksi, id_produk, jumlah, harga_satuan) VALUES (?, ?, ?, 0)");
        foreach ($item as $idp => $jml) {
            mysqli_stmt_bind_param($stmt, 'ssi', $id_transaksi, $idp, $jml);
            mysqli_stmt_execute($stmt);
        }
        mysqli_stmt_close($stmt);

        // 3. ambil total untuk ditampilkan di pesan sukses
        $stmt = mysqli_prepare($conn, "SELECT total_bayar FROM transaksi WHERE id_transaksi = ?");
        mysqli_stmt_bind_param($stmt, 's', $id_transaksi);
        mysqli_stmt_execute($stmt);
        $row   = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        $total = $row['total_bayar'] ?? 0;
        mysqli_stmt_close($stmt);

        // error buatan untuk mencoba ROLLBACK
        if ($simulasi_err) {
            throw new Exception('Simulasi error: semua perubahan dibatalkan (ROLLBACK).');
        }

        // semua berhasil, simpan permanen
        mysqli_commit($conn);
        $_SESSION['flash'] = ['success', "Transaksi $id_transaksi berhasil disimpan (COMMIT). Total " . rupiah($total) . '.'];
    } catch (Throwable $e) {
        // ada error, batalkan semua perubahan
        try {
            mysqli_rollback($conn);
        } catch (Throwable $ignore) {
        }
        $_SESSION['flash'] = ['danger', 'Transaksi dibatalkan (ROLLBACK). ' . $e->getMessage()];
    }

    header('Location: transaksi.php');
    exit;
}

// data untuk tampilan
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$pelanggan = mysqli_query($conn, "SELECT id_pelanggan, nama FROM pelanggan ORDER BY nama");
$produk    = mysqli_query($conn, "SELECT id_produk, nama_produk, harga, stok FROM produk ORDER BY nama_produk");
$opsi_produk = [];
while ($r = mysqli_fetch_assoc($produk)) {
    $opsi_produk[] = $r;
}

$riwayat = mysqli_query($conn,
    "SELECT t.id_transaksi, p.nama, t.tanggal_transaksi, t.total_bayar, hitung_total_transaksi(t.id_transaksi) AS total_fungsi, t.status
     FROM transaksi t JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
     ORDER BY t.tanggal_transaksi DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Transaksi Baru - Logistik DC Cakung</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">DC Cakung</a>
        <div class="d-flex align-items-center text-white">
            <a href="index.php" class="text-white me-3 text-decoration-none">Dashboard</a>
            <span class="badge bg-light text-primary me-3"><?= htmlspecialchars($_SESSION['db_user']) ?> (<?= htmlspecialchars($role) ?>)</span>
            <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4">
    <h3 class="mb-3">Transaksi Baru</h3>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash[0] ?>"><?= htmlspecialchars($flash[1]) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="post">
                <div class="mb-3">
                    <label class="form-label">Pelanggan</label>
                    <select name="id_pelanggan" class="form-select" required>
                        <option value="">-- pilih pelanggan --</option>
                        <?php while ($pl = mysqli_fetch_assoc($pelanggan)): ?>
                            <option value="<?= htmlspecialchars($pl['id_pelanggan']) ?>">
                                <?= htmlspecialchars($pl['id_pelanggan'] . ' - ' . $pl['nama']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <label class="form-label">Item</label>
                <div id="baris-item">
                    <div class="row g-2 mb-2 item-row">
                        <div class="col-md-8">
                            <select name="id_produk[]" class="form-select">
                                <option value="">-- pilih produk --</option>
                                <?php foreach ($opsi_produk as $o): ?>
                                    <option value="<?= htmlspecialchars($o['id_produk']) ?>">
                                        <?= htmlspecialchars($o['id_produk'] . ' - ' . $o['nama_produk']) ?>
                                        (<?= rupiah($o['harga']) ?>, stok <?= (int)$o['stok'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="number" name="jumlah[]" class="form-control" min="1" placeholder="Jumlah">
                        </div>
                        <div class="col-md-1">
                            <button type="button" class="btn btn-outline-danger w-100 hapus-baris">&times;</button>
                        </div>
                    </div>
                </div>
                <button type="button" id="tambah-baris" class="btn btn-sm btn-outline-secondary mb-3">+ Tambah item</button>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="simulasi_error" id="simulasi_error">
                    <label class="form-check-label" for="simulasi_error">
                        Simulasikan error di akhir proses (untuk menguji ROLLBACK)
                    </label>
                </div>

                <button type="submit" class="btn btn-primary">Simpan Transaksi</button>
            </form>
        </div>
    </div>

    <h5>10 Transaksi Terakhir</h5>
    <div class="table-responsive">
        <table class="table table-striped table-sm bg-white align-middle">
            <thead>
                <tr><th>ID</th><th>Pelanggan</th><th>Tanggal</th><th class="text-end">Total</th><th class="text-end">Total (Function)</th><th>Status</th></tr>
            </thead>
            <tbody>
            <?php while ($t = mysqli_fetch_assoc($riwayat)): ?>
                <tr>
                    <td><?= htmlspecialchars($t['id_transaksi']) ?></td>
                    <td><?= htmlspecialchars($t['nama']) ?></td>
                    <td><?= htmlspecialchars($t['tanggal_transaksi']) ?></td>
                    <td class="text-end"><?= rupiah($t['total_bayar']) ?></td>
                    <td class="text-end"><?= rupiah($t['total_fungsi']) ?></td>
                    <td><span class="badge text-bg-<?= $t['status'] === 'Lunas' ? 'success' : 'secondary' ?>"><?= htmlspecialchars($t['status']) ?></span></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    const wadah = document.getElementById('baris-item');
    document.getElementById('tambah-baris').addEventListener('click', () => {
        const baru = wadah.querySelector('.item-row').cloneNode(true);
        baru.querySelector('select').value = '';
        baru.querySelector('input').value = '';
        wadah.appendChild(baru);
    });
    wadah.addEventListener('click', (e) => {
        if (e.target.classList.contains('hapus-baris') && wadah.querySelectorAll('.item-row').length > 1) {
            e.target.closest('.item-row').remove();
        }
    });
</script>
</body>
</html>
