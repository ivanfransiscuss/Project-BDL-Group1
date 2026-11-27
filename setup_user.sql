-- =====================================================================
-- setup_user.sql
-- Pengaturan akun MySQL dan hak akses untuk aplikasi web db_logistik_cakung
-- Dijalankan 1 kali oleh setiap anggota (phpMyAdmin > Import, atau DBeaver Alt + X)
-- Pastikan database db_logistik_cakung sudah diimpor terlebih dahulu.
-- =====================================================================

USE db_logistik_cakung;

-- 0. Bersihkan akun lama (aman dijalankan ulang)
DROP USER IF EXISTS 'admin_logistik'@'localhost';
DROP USER IF EXISTS 'kasir_finance'@'localhost';
DROP USER IF EXISTS 'viewer_gudang'@'localhost';

-- 1. Buat akun
CREATE USER 'admin_logistik'@'localhost' IDENTIFIED BY 'Admin123!';
CREATE USER 'kasir_finance'@'localhost' IDENTIFIED BY 'Kasir123!';
CREATE USER 'viewer_gudang'@'localhost' IDENTIFIED BY 'Viewer123!';

-- 2. Admin: semua hak akses
GRANT ALL PRIVILEGES ON db_logistik_cakung.* TO 'admin_logistik'@'localhost';

-- 3. Kasir / Staf Finance: SELECT, INSERT, UPDATE + EXECUTE (untuk Stored Procedure/Function)
GRANT SELECT, INSERT, UPDATE, EXECUTE ON db_logistik_cakung.* TO 'kasir_finance'@'localhost';

-- 4. Viewer / Staf Gudang: SELECT + EXECUTE (agar Stored Function/halaman laporan tidak error)
GRANT SELECT, EXECUTE ON db_logistik_cakung.* TO 'viewer_gudang'@'localhost';

FLUSH PRIVILEGES;
