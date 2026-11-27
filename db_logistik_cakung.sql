-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 27 Nov 2026 pada 14.54
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_logistik_cakung`
--
CREATE DATABASE IF NOT EXISTS `db_logistik_cakung` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `db_logistik_cakung`;

DELIMITER $$
--
-- Prosedur
--
DROP PROCEDURE IF EXISTS `TambahTransaksi`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `TambahTransaksi` (IN `p_id_transaksi` VARCHAR(15), IN `p_id_pelanggan` VARCHAR(10), IN `p_total_bayar` DECIMAL(12,2))   BEGIN
    INSERT INTO transaksi (id_transaksi, id_pelanggan, tanggal_transaksi, total_bayar, status)
    VALUES (p_id_transaksi, p_id_pelanggan, NOW(), p_total_bayar, 'Lunas');
END$$

DROP PROCEDURE IF EXISTS `TotalRefundPetugas`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `TotalRefundPetugas` (IN `p_id_petugas` VARCHAR(10), OUT `total_nominal` DECIMAL(12,2))   BEGIN
    SELECT COALESCE(SUM(nominal_refund), 0) INTO total_nominal
    FROM refund
    WHERE id_petugas = p_id_petugas AND status_bayar = 'Lunas';
END$$

DROP PROCEDURE IF EXISTS `UpdateStatusRetur`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `UpdateStatusRetur` (IN `p_id_retur` VARCHAR(15), IN `p_status` VARCHAR(20))   BEGIN
    IF p_status = 'Disetujui' OR p_status = 'Ditolak' THEN
        UPDATE pengajuan_retur
        SET status = p_status
        WHERE id_retur = p_id_retur;
    END IF;
END$$

--
-- Fungsi
--
DROP FUNCTION IF EXISTS `hitung_diskon_logistik`$$
CREATE DEFINER=`root`@`localhost` FUNCTION `hitung_diskon_logistik` (`p_total_belanja` DECIMAL(12,2)) RETURNS DECIMAL(12,2) DETERMINISTIC BEGIN
    DECLARE v_diskon DECIMAL(12,2);
    
    IF p_total_belanja >= 1000000 THEN
        SET v_diskon = p_total_belanja * 0.10; -- Diskon 10% jika >= 1 Juta
    ELSEIF p_total_belanja >= 500000 THEN
        SET v_diskon = p_total_belanja * 0.05; -- Diskon 5% jika >= 500 Ribu
    ELSE
        SET v_diskon = 0.00;
    END IF;
    
    RETURN v_diskon;
END$$

DROP FUNCTION IF EXISTS `hitung_total_transaksi`$$
CREATE DEFINER=`root`@`localhost` FUNCTION `hitung_total_transaksi` (`p_id_transaksi` VARCHAR(15)) RETURNS DECIMAL(12,2) DETERMINISTIC BEGIN
    DECLARE v_total DECIMAL(12,2);
    
    SELECT SUM(jumlah * harga_satuan) INTO v_total
    FROM detail_transaksi
    WHERE id_transaksi = p_id_transaksi;
    
    RETURN IFNULL(v_total, 0.00);
END$$

DROP FUNCTION IF EXISTS `total_stok_terjual`$$
CREATE DEFINER=`root`@`localhost` FUNCTION `total_stok_terjual` (`p_id_produk` VARCHAR(10)) RETURNS INT(11) DETERMINISTIC BEGIN
    DECLARE v_total_terjual INT;
    
    SELECT SUM(jumlah) INTO v_total_terjual
    FROM detail_transaksi
    WHERE id_produk = p_id_produk;
    
    RETURN IFNULL(v_total_terjual, 0);
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `arsip_pengajuan_retur`
--

DROP TABLE IF EXISTS `arsip_pengajuan_retur`;
CREATE TABLE `arsip_pengajuan_retur` (
  `id_retur` varchar(15) NOT NULL,
  `id_transaksi` varchar(15) NOT NULL,
  `tanggal_pengajuan` datetime NOT NULL,
  `alasan_retur` text NOT NULL,
  `foto_bukti` varchar(255) NOT NULL,
  `status` enum('Pending','Disetujui','Ditolak') DEFAULT 'Pending',
  `tanggal_diarsipkan` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_retur`
--

DROP TABLE IF EXISTS `detail_retur`;
CREATE TABLE `detail_retur` (
  `id_detail_retur` int(11) NOT NULL,
  `id_retur` varchar(15) NOT NULL,
  `id_produk` varchar(10) NOT NULL,
  `jumlah_retur` int(11) NOT NULL,
  `kondisi_barang` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `detail_retur`
--

INSERT INTO `detail_retur` (`id_detail_retur`, `id_retur`, `id_produk`, `jumlah_retur`, `kondisi_barang`) VALUES
(1, 'RTR-001', 'PRD-001', 10, 'Rusak'),
(2, 'RTR-001', 'PRD-002', 2, 'Cacat'),
(3, 'RTR-002', 'PRD-003', 1, 'Cacat'),
(4, 'RTR-003', 'PRD-004', 2, 'Rusak'),
(5, 'RTR-004', 'PRD-005', 20, 'Salah Kirim'),
(6, 'RTR-005', 'PRD-006', 5, 'Cacat'),
(7, 'RTR-006', 'PRD-007', 3, 'Cacat'),
(8, 'RTR-007', 'PRD-008', 1, 'Rusak'),
(9, 'RTR-008', 'PRD-009', 2, 'Cacat'),
(10, 'RTR-009', 'PRD-010', 4, 'Rusak'),
(11, 'RTR-010', 'PRD-011', 2, 'Rusak'),
(12, 'RTR-011', 'PRD-012', 10, 'Cacat'),
(13, 'RTR-012', 'PRD-014', 1, 'Rusak'),
(14, 'RTR-013', 'PRD-015', 2, 'Bocor'),
(15, 'RTR-014', 'PRD-002', 3, 'Rusak');

--
-- Trigger `detail_retur`
--
DROP TRIGGER IF EXISTS `trg_before_insert_detail_retur`;
DELIMITER $$
CREATE TRIGGER `trg_before_insert_detail_retur` BEFORE INSERT ON `detail_retur` FOR EACH ROW begin
    declare v_id_transaksi varchar(15);
    declare v_jumlah_beli int default 0;

    select id_transaksi into v_id_transaksi
    from pengajuan_retur
    where id_retur = new.id_retur;

    select coalesce(sum(jumlah), 0) into v_jumlah_beli
    from detail_transaksi
    where id_transaksi = v_id_transaksi
      and id_produk = new.id_produk;

    if v_jumlah_beli = 0 then
        signal sqlstate '45000'
        set message_text = 'retur ditolak: produk tidak ditemukan pada transaksi tersebut!';
    elseif new.jumlah_retur > v_jumlah_beli then
        signal sqlstate '45000'
        set message_text = 'retur ditolak: jumlah retur melebihi jumlah barang yang dibeli!';
    end if;
end
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_transaksi`
--

DROP TABLE IF EXISTS `detail_transaksi`;
CREATE TABLE `detail_transaksi` (
  `id_detail_transaksi` int(11) NOT NULL,
  `id_transaksi` varchar(15) NOT NULL,
  `id_produk` varchar(10) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga_satuan` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `detail_transaksi`
--

INSERT INTO `detail_transaksi` (`id_detail_transaksi`, `id_transaksi`, `id_produk`, `jumlah`, `harga_satuan`) VALUES
(1, 'TRX-001', 'PRD-001', 100, 5000.00),
(2, 'TRX-001', 'PRD-002', 10, 12000.00),
(3, 'TRX-002', 'PRD-003', 5, 85000.00),
(4, 'TRX-002', 'PRD-001', 20, 5000.00),
(5, 'TRX-003', 'PRD-004', 5, 65000.00),
(6, 'TRX-004', 'PRD-005', 50, 2500.00),
(7, 'TRX-005', 'PRD-006', 10, 15000.00),
(8, 'TRX-006', 'PRD-007', 10, 45000.00),
(9, 'TRX-007', 'PRD-008', 2, 120000.00),
(10, 'TRX-008', 'PRD-009', 5, 35000.00),
(11, 'TRX-009', 'PRD-010', 10, 28000.00),
(12, 'TRX-010', 'PRD-011', 10, 55000.00),
(13, 'TRX-011', 'PRD-012', 50, 8000.00),
(14, 'TRX-013', 'PRD-014', 2, 350000.00),
(15, 'TRX-014', 'PRD-015', 5, 40000.00),
(16, 'TRX-001', 'PRD-001', 5, 5000.00);

--
-- Trigger `detail_transaksi`
--
DROP TRIGGER IF EXISTS `trg_after_insert_detail_transaksi`;
DELIMITER $$
CREATE TRIGGER `trg_after_insert_detail_transaksi` AFTER INSERT ON `detail_transaksi` FOR EACH ROW begin
    update produk
    set stok = stok - new.jumlah
    where id_produk = new.id_produk;

    update transaksi
    set total_bayar = total_bayar + (new.jumlah * new.harga_satuan)
    where id_transaksi = new.id_transaksi;
end
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `trg_before_insert_detail_transaksi`;
DELIMITER $$
CREATE TRIGGER `trg_before_insert_detail_transaksi` BEFORE INSERT ON `detail_transaksi` FOR EACH ROW begin
    declare v_stok int;
    declare v_harga decimal(12,2);

    select stok, harga into v_stok, v_harga
    from produk
    where id_produk = new.id_produk;

    if v_stok < new.jumlah then
        signal sqlstate '45000'
        set message_text = 'transaksi gagal: stok produk di gudang dc cakung tidak mencukupi!';
    end if;

    if new.harga_satuan is null or new.harga_satuan <= 0 then
        set new.harga_satuan = v_harga;
    end if;
end
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pelanggan`
--

DROP TABLE IF EXISTS `pelanggan`;
CREATE TABLE `pelanggan` (
  `id_pelanggan` varchar(10) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `no_hp` varchar(15) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pelanggan`
--

INSERT INTO `pelanggan` (`id_pelanggan`, `nama`, `email`, `no_hp`) VALUES
('PLG-001', 'Prabowo', 'prabowo@mail.com', '081234567890'),
('PLG-002', 'Gibran', 'gibran@mail.com', '081298765432'),
('PLG-003', 'Ivan Fransiscus', 'ivan.frans@mail.com', '081311223344'),
('PLG-004', 'Nayshilla Nesvy', 'nayshilla@mail.com', '081322334455'),
('PLG-005', 'Misya Adina', 'misya.adina@mail.com', '081333445566'),
('PLG-006', 'Ananda Darryl', 'darryl.putra@mail.com', '081344556677'),
('PLG-007', 'Aulia Adzkia', 'aulia.rahma@mail.com', '081355667788'),
('PLG-008', 'Bramantyo Putra', 'bram.putra@mail.com', '081366778899'),
('PLG-009', 'Nindira Kirana', 'nindira.k@mail.com', '081377889900'),
('PLG-010', 'Arkan', 'arkan@mail.com', '081388990011'),
('PLG-011', 'Tina Agustina', 'tina.ags@mail.com', '081399001122'),
('PLG-012', 'Sadewo', 'sadewo@mail.com', '081211112222'),
('PLG-013', 'Dewi', 'dewi@mail.com', '081233334444'),
('PLG-014', 'Panji', 'panji@mail.com', '081255556666'),
('PLG-015', 'Ibrahim', 'ibrahim@mail.com', '081277778888');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengajuan_retur`
--

DROP TABLE IF EXISTS `pengajuan_retur`;
CREATE TABLE `pengajuan_retur` (
  `id_retur` varchar(15) NOT NULL,
  `id_transaksi` varchar(15) NOT NULL,
  `tanggal_pengajuan` datetime NOT NULL,
  `alasan_retur` text NOT NULL,
  `foto_bukti` varchar(255) NOT NULL,
  `status` enum('Pending','Disetujui','Ditolak') DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pengajuan_retur`
--

INSERT INTO `pengajuan_retur` (`id_retur`, `id_transaksi`, `tanggal_pengajuan`, `alasan_retur`, `foto_bukti`, `status`) VALUES
('RTR-001', 'TRX-001', '2026-10-08 09:00:00', 'Barang penyok dan sobek pas nyampe di gudang kita', '/uploads/rtr001.jpg', 'Disetujui'),
('RTR-002', 'TRX-002', '2026-10-09 11:20:00', 'Kemasan cacat produksi, gulungan stretch film lengket sebelah', '/uploads/rtr002.jpg', 'Disetujui'),
('RTR-003', 'TRX-003', '2026-10-10 15:10:00', 'Gelembung bubble wrap banyak yang kempes dari sananya', '/uploads/rtr003.jpg', 'Disetujui'),
('RTR-004', 'TRX-004', '2026-10-11 10:05:00', 'Kardus die cut salah ukuran, pesen 20x15 yang dateng kekecilan', '/uploads/rtr004.jpg', 'Disetujui'),
('RTR-005', 'TRX-005', '2026-10-12 14:20:00', 'Lem lakban fragile udah kering, ga nempel sama sekali di kardus', '/uploads/rtr005.jpg', 'Disetujui'),
('RTR-006', 'TRX-006', '2026-10-13 16:40:00', 'Plastik polymailer bagian pinggirnya bolong-bolong kena mesin press', '/uploads/rtr006.jpg', 'Disetujui'),
('RTR-007', 'TRX-007', '2026-10-14 09:30:00', 'Strapping band getas banget, baru ditarik dikit langsung putus', '/uploads/rtr007.jpg', 'Disetujui'),
('RTR-008', 'TRX-008', '2026-10-15 13:15:00', 'Pisau pemotong di dispenser lakbannya karatan dan tumpul', '/uploads/rtr008.jpg', 'Disetujui'),
('RTR-009', 'TRX-009', '2026-10-16 11:50:00', 'Kertas thermal lembab kena air hujan pas pengiriman kurir', '/uploads/rtr009.jpg', 'Disetujui'),
('RTR-010', 'TRX-010', '2026-10-17 15:00:00', 'Foam sheet robek memanjang di bagian tengah gulungan', '/uploads/rtr010.jpg', 'Disetujui'),
('RTR-011', 'TRX-011', '2026-10-18 10:25:00', 'Karung goni bau apek parah dan jahitan bawahnya lepas', '/uploads/rtr011.jpg', 'Disetujui'),
('RTR-012', 'TRX-013', '2026-10-19 14:10:00', 'Ujung palet plastik retak pecah ketiban barang berat di truk', '/uploads/rtr012.jpg', 'Disetujui'),
('RTR-013', 'TRX-014', '2026-10-20 16:30:00', 'Bungkusan silica gel banyak yang bocor berhamburan di dalam dus', '/uploads/rtr013.jpg', 'Disetujui'),
('RTR-014', 'TRX-001', '2026-10-21 09:45:00', 'Susulan retur lakban bening yang inti kartonnya penyok parah', '/uploads/rtr014.jpg', 'Disetujui'),
('RTR-015', 'TRX-015', '2026-10-22 13:00:00', 'Salah checkout ukuran kardus dari pihak admin kita sendiri', '/uploads/rtr015.jpg', 'Disetujui');

--
-- Trigger `pengajuan_retur`
--
DROP TRIGGER IF EXISTS `trg_after_update_status_retur`;
DELIMITER $$
CREATE TRIGGER `trg_after_update_status_retur` AFTER UPDATE ON `pengajuan_retur` FOR EACH ROW begin
    if old.status <> 'Disetujui' and new.status = 'Disetujui' then
        update produk p
        join detail_retur dr on p.id_produk = dr.id_produk
        set p.stok = p.stok + dr.jumlah_retur
        where dr.id_retur = new.id_retur
          and dr.kondisi_barang = 'Salah Kirim';
    end if;
end
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `petugas`
--

DROP TABLE IF EXISTS `petugas`;
CREATE TABLE `petugas` (
  `id_petugas` varchar(10) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `peran` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `petugas`
--

INSERT INTO `petugas` (`id_petugas`, `nama`, `peran`) VALUES
('PTG-001', 'Attar', 'Finance'),
('PTG-002', 'Bima', 'Finance'),
('PTG-003', 'Dimas', 'Verifikator'),
('PTG-004', 'Khairista', 'Verifikator'),
('PTG-005', 'Bagas', 'Finance'),
('PTG-006', 'Raissa', 'Verifikator'),
('PTG-007', 'Aldi Taher', 'Verifikator'),
('PTG-008', 'Nadia Omara', 'Finance'),
('PTG-009', 'Reza Rahadian', 'Verifikator'),
('PTG-010', 'Ivander', 'Finance'),
('PTG-011', 'Baim', 'Verifikator'),
('PTG-012', 'Abi', 'Finance'),
('PTG-013', 'Dapa', 'Verifikator'),
('PTG-014', 'Nadhif', 'Finance'),
('PTG-015', 'Vincent', 'Verifikator');

-- --------------------------------------------------------

--
-- Struktur dari tabel `produk`
--

DROP TABLE IF EXISTS `produk`;
CREATE TABLE `produk` (
  `id_produk` varchar(10) NOT NULL,
  `nama_produk` varchar(150) NOT NULL,
  `kategori` varchar(50) NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `stok` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `produk`
--

INSERT INTO `produk` (`id_produk`, `nama_produk`, `kategori`, `harga`, `stok`) VALUES
('PRD-001', 'Kardus Box 40x30', 'Kemasan', 5000.00, 495),
('PRD-002', 'Lakban Bening', 'Kemasan', 12000.00, 200),
('PRD-003', 'Stretch Film', 'Kemasan', 85000.00, 150),
('PRD-004', 'Bubble Wrap 50m Hitam', 'Pelindung', 65000.00, 80),
('PRD-005', 'Kardus Die Cut 20x15', 'Kemasan', 2500.00, 1220),
('PRD-006', 'Lakban Fragile Merah', 'Kemasan', 15000.00, 3),
('PRD-007', 'Plastik Polymailer 30x40', 'Kemasan', 45000.00, 95),
('PRD-008', 'Strapping Band Kuning 15mm', 'Pengikat', 120000.00, 4),
('PRD-009', 'Dispenser Lakban Besi', 'Alat Gudang', 35000.00, 45),
('PRD-010', 'Kertas Thermal Resi 100x150', 'Label', 28000.00, 2),
('PRD-011', 'Foam Sheet Pelindung 2mm', 'Pelindung', 55000.00, 60),
('PRD-012', 'Karung Goni Logistik 50kg', 'Kemasan', 8000.00, 300),
('PRD-013', 'Segel Plastik Kontainer', 'Pengikat', 1500.00, 1),
('PRD-014', 'Palet Plastik Gudang Heavy Duty', 'Alat Gudang', 350000.00, 12),
('PRD-015', 'Silica Gel Natural 1kg', 'Pelindung', 40000.00, 75);

-- --------------------------------------------------------

--
-- Struktur dari tabel `refund`
--

DROP TABLE IF EXISTS `refund`;
CREATE TABLE `refund` (
  `id_refund` varchar(15) NOT NULL,
  `id_retur` varchar(15) NOT NULL,
  `id_petugas` varchar(10) NOT NULL,
  `nominal_refund` decimal(12,2) NOT NULL,
  `metode_transfer` varchar(50) NOT NULL,
  `status_bayar` enum('Draft','Lunas') DEFAULT 'Draft'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `refund`
--

INSERT INTO `refund` (`id_refund`, `id_retur`, `id_petugas`, `nominal_refund`, `metode_transfer`, `status_bayar`) VALUES
('RFD-001', 'RTR-001', 'PTG-001', 74000.00, 'BCA Virtual Account', 'Lunas'),
('RFD-002', 'RTR-002', 'PTG-002', 85000.00, 'Mandiri Transfer', 'Draft'),
('RFD-003', 'RTR-003', 'PTG-005', 130000.00, 'BCA Transfer', 'Lunas'),
('RFD-004', 'RTR-004', 'PTG-008', 50000.00, 'GoPay Corporate', 'Lunas'),
('RFD-005', 'RTR-005', 'PTG-010', 75000.00, 'BNI Virtual Account', 'Lunas'),
('RFD-006', 'RTR-006', 'PTG-012', 135000.00, 'BRI Transfer', 'Draft'),
('RFD-007', 'RTR-007', 'PTG-014', 120000.00, 'BCA Virtual Account', 'Lunas'),
('RFD-008', 'RTR-008', 'PTG-001', 70000.00, 'OVO Bisnis', 'Lunas'),
('RFD-009', 'RTR-009', 'PTG-002', 112000.00, 'Mandiri Transfer', 'Lunas'),
('RFD-010', 'RTR-010', 'PTG-005', 110000.00, 'BCA Transfer', 'Draft'),
('RFD-011', 'RTR-011', 'PTG-008', 80000.00, 'ShopeePay Later Bisnis', 'Lunas'),
('RFD-012', 'RTR-012', 'PTG-010', 350000.00, 'BCA Virtual Account', 'Lunas'),
('RFD-013', 'RTR-013', 'PTG-012', 80000.00, 'Mandiri Transfer', 'Draft'),
('RFD-014', 'RTR-014', 'PTG-014', 36000.00, 'BCA Transfer', 'Lunas'),
('RFD-015', 'RTR-015', 'PTG-001', 0.00, 'Ditolak - Tanpa Pencairan', 'Draft');

-- --------------------------------------------------------

--
-- Struktur dari tabel `rekap_retur_harian`
--

DROP TABLE IF EXISTS `rekap_retur_harian`;
CREATE TABLE `rekap_retur_harian` (
  `id_rekap` int(11) NOT NULL,
  `tanggal_rekap` date NOT NULL,
  `total_pengajuan` int(11) NOT NULL DEFAULT 0,
  `total_disetujui` int(11) NOT NULL DEFAULT 0,
  `total_refund` decimal(12,2) NOT NULL DEFAULT 0.00,
  `waktu_eksekusi` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `rekap_retur_harian`
--

INSERT INTO `rekap_retur_harian` (`id_rekap`, `tanggal_rekap`, `total_pengajuan`, `total_disetujui`, `total_refund`, `waktu_eksekusi`) VALUES
(1, '2026-11-27', 0, 0, 0.00, '2026-11-27 20:34:04');

-- --------------------------------------------------------

--
-- Struktur dari tabel `transaksi`
--

DROP TABLE IF EXISTS `transaksi`;
CREATE TABLE `transaksi` (
  `id_transaksi` varchar(15) NOT NULL,
  `id_pelanggan` varchar(10) NOT NULL,
  `tanggal_transaksi` datetime NOT NULL,
  `total_bayar` decimal(12,2) NOT NULL,
  `status` enum('Lunas','Batal') DEFAULT 'Lunas'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `transaksi`
--

INSERT INTO `transaksi` (`id_transaksi`, `id_pelanggan`, `tanggal_transaksi`, `total_bayar`, `status`) VALUES
('TRX-001', 'PLG-001', '2026-10-05 10:15:00', 645000.00, 'Lunas'),
('TRX-002', 'PLG-002', '2026-10-06 14:30:00', 525000.00, 'Lunas'),
('TRX-003', 'PLG-003', '2026-10-07 09:45:00', 325000.00, 'Lunas'),
('TRX-004', 'PLG-004', '2026-10-08 11:20:00', 125000.00, 'Lunas'),
('TRX-005', 'PLG-005', '2026-10-09 16:05:00', 150000.00, 'Lunas'),
('TRX-006', 'PLG-006', '2026-10-10 13:10:00', 450000.00, 'Lunas'),
('TRX-007', 'PLG-007', '2026-10-11 08:30:00', 240000.00, 'Lunas'),
('TRX-008', 'PLG-008', '2026-10-12 15:40:00', 175000.00, 'Lunas'),
('TRX-009', 'PLG-009', '2026-10-13 10:00:00', 280000.00, 'Lunas'),
('TRX-010', 'PLG-010', '2026-10-14 19:25:00', 550000.00, 'Lunas'),
('TRX-011', 'PLG-011', '2026-10-15 12:15:00', 400000.00, 'Lunas'),
('TRX-012', 'PLG-012', '2026-10-16 14:50:00', 150000.00, 'Batal'),
('TRX-013', 'PLG-013', '2026-10-17 09:10:00', 700000.00, 'Lunas'),
('TRX-014', 'PLG-014', '2026-10-18 17:00:00', 200000.00, 'Lunas'),
('TRX-015', 'PLG-015', '2026-10-19 11:35:00', 250000.00, 'Lunas'),
('TRX-016', 'PLG-001', '2026-11-18 20:00:31', 150000.00, 'Lunas');

-- --------------------------------------------------------

--
-- Stand-in struktur untuk tampilan `view_laporan_retur_harian`
-- (Lihat di bawah untuk tampilan aktual)
--
DROP VIEW IF EXISTS `view_laporan_retur_harian`;
CREATE TABLE `view_laporan_retur_harian` (
`tanggal_retur` date
,`jumlah_retur` bigint(21)
,`total_pencairan_dana` decimal(34,2)
);

-- --------------------------------------------------------

--
-- Stand-in struktur untuk tampilan `view_stok_kritis`
-- (Lihat di bawah untuk tampilan aktual)
--
DROP VIEW IF EXISTS `view_stok_kritis`;
CREATE TABLE `view_stok_kritis` (
`id_produk` varchar(10)
,`nama_produk` varchar(150)
,`kategori` varchar(50)
,`harga` decimal(12,2)
,`stok` int(11)
);

-- --------------------------------------------------------

--
-- Struktur untuk view `view_laporan_retur_harian`
--
DROP TABLE IF EXISTS `view_laporan_retur_harian`;

DROP VIEW IF EXISTS `view_laporan_retur_harian`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_laporan_retur_harian`  AS SELECT cast(`pr`.`tanggal_pengajuan` as date) AS `tanggal_retur`, count(distinct `pr`.`id_retur`) AS `jumlah_retur`, sum(case when `r`.`status_bayar` = 'Lunas' then `r`.`nominal_refund` else 0 end) AS `total_pencairan_dana` FROM (`pengajuan_retur` `pr` left join `refund` `r` on(`pr`.`id_retur` = `r`.`id_retur`)) GROUP BY cast(`pr`.`tanggal_pengajuan` as date) ;

-- --------------------------------------------------------

--
-- Struktur untuk view `view_stok_kritis`
--
DROP TABLE IF EXISTS `view_stok_kritis`;

DROP VIEW IF EXISTS `view_stok_kritis`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_stok_kritis`  AS SELECT `produk`.`id_produk` AS `id_produk`, `produk`.`nama_produk` AS `nama_produk`, `produk`.`kategori` AS `kategori`, `produk`.`harga` AS `harga`, `produk`.`stok` AS `stok` FROM `produk` WHERE `produk`.`kategori` = 'Kemasan' AND `produk`.`stok` < 10 ;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `arsip_pengajuan_retur`
--
ALTER TABLE `arsip_pengajuan_retur`
  ADD PRIMARY KEY (`id_retur`);

--
-- Indeks untuk tabel `detail_retur`
--
ALTER TABLE `detail_retur`
  ADD PRIMARY KEY (`id_detail_retur`),
  ADD KEY `fk_dr_retur` (`id_retur`),
  ADD KEY `fk_dr_produk` (`id_produk`);

--
-- Indeks untuk tabel `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD PRIMARY KEY (`id_detail_transaksi`),
  ADD KEY `fk_dt_transaksi` (`id_transaksi`),
  ADD KEY `fk_dt_produk` (`id_produk`);

--
-- Indeks untuk tabel `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`id_pelanggan`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `pengajuan_retur`
--
ALTER TABLE `pengajuan_retur`
  ADD PRIMARY KEY (`id_retur`),
  ADD KEY `fk_retur_transaksi` (`id_transaksi`),
  ADD KEY `idx_retur_status_tanggal` (`status`,`tanggal_pengajuan`);

--
-- Indeks untuk tabel `petugas`
--
ALTER TABLE `petugas`
  ADD PRIMARY KEY (`id_petugas`);

--
-- Indeks untuk tabel `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id_produk`),
  ADD KEY `idx_produk_nama` (`nama_produk`),
  ADD KEY `idx_produk_kategori_stok` (`kategori`,`stok`);

--
-- Indeks untuk tabel `refund`
--
ALTER TABLE `refund`
  ADD PRIMARY KEY (`id_refund`),
  ADD UNIQUE KEY `id_retur` (`id_retur`),
  ADD KEY `fk_refund_petugas` (`id_petugas`);

--
-- Indeks untuk tabel `rekap_retur_harian`
--
ALTER TABLE `rekap_retur_harian`
  ADD PRIMARY KEY (`id_rekap`),
  ADD UNIQUE KEY `tanggal_rekap` (`tanggal_rekap`);

--
-- Indeks untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD KEY `fk_trx_pelanggan` (`id_pelanggan`),
  ADD KEY `idx_transaksi_tanggal` (`tanggal_transaksi`),
  ADD KEY `idx_transaksi_status_pelanggan` (`status`,`id_pelanggan`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `detail_retur`
--
ALTER TABLE `detail_retur`
  MODIFY `id_detail_retur` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT untuk tabel `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  MODIFY `id_detail_transaksi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT untuk tabel `rekap_retur_harian`
--
ALTER TABLE `rekap_retur_harian`
  MODIFY `id_rekap` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `detail_retur`
--
ALTER TABLE `detail_retur`
  ADD CONSTRAINT `fk_dr_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_dr_retur` FOREIGN KEY (`id_retur`) REFERENCES `pengajuan_retur` (`id_retur`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD CONSTRAINT `fk_dt_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_dt_transaksi` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pengajuan_retur`
--
ALTER TABLE `pengajuan_retur`
  ADD CONSTRAINT `fk_retur_transaksi` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `refund`
--
ALTER TABLE `refund`
  ADD CONSTRAINT `fk_refund_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `petugas` (`id_petugas`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_refund_retur` FOREIGN KEY (`id_retur`) REFERENCES `pengajuan_retur` (`id_retur`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `fk_trx_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON UPDATE CASCADE;

DELIMITER $$
--
-- Event
--
DROP EVENT IF EXISTS `evt_rekap_retur_harian`$$
CREATE DEFINER=`root`@`localhost` EVENT `evt_rekap_retur_harian` ON SCHEDULE EVERY 1 DAY STARTS '2026-11-27 23:59:00' ON COMPLETION NOT PRESERVE ENABLE DO insert into rekap_retur_harian (
        tanggal_rekap,
        total_pengajuan,
        total_disetujui,
        total_refund,
        waktu_eksekusi
    )
    select
        curdate(),
        count(r.id_retur),
        coalesce(sum(case when r.status = 'Disetujui' then 1 else 0 end), 0),
        coalesce(sum(rf.nominal_refund), 0),
        now()
    from pengajuan_retur r
    left join refund rf on r.id_retur = rf.id_retur and rf.status_bayar = 'Lunas'
    where date(r.tanggal_pengajuan) = curdate()
    on duplicate key update
        total_pengajuan = values(total_pengajuan),
        total_disetujui = values(total_disetujui),
        total_refund = values(total_refund),
        waktu_eksekusi = values(waktu_eksekusi)$$

DROP EVENT IF EXISTS `evt_arsip_retur_lama`$$
CREATE DEFINER=`root`@`localhost` EVENT `evt_arsip_retur_lama` ON SCHEDULE EVERY 1 DAY STARTS '2026-11-27 23:59:00' ON COMPLETION NOT PRESERVE ENABLE DO BEGIN
    -- 1. Salin data pengajuan retur yang berumur lebih dari 30 hari ke tabel arsip
    INSERT INTO arsip_pengajuan_retur (
        id_retur, id_transaksi, tanggal_pengajuan, alasan_retur, foto_bukti, status, tanggal_diarsipkan
    )
    SELECT
        id_retur, id_transaksi, tanggal_pengajuan, alasan_retur, foto_bukti, status, NOW()
    FROM pengajuan_retur
    WHERE tanggal_pengajuan < NOW() - INTERVAL 30 DAY;

    -- 2. Hapus data lama tersebut dari tabel operasional utama
    DELETE FROM pengajuan_retur
    WHERE tanggal_pengajuan < NOW() - INTERVAL 30 DAY;
END$$

DELIMITER ;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
