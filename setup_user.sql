-- Setup akun MySQL dan hak akses untuk aplikasi web db_logistik_cakung
-- Jalankan 1 kali setelah database db_logistik_cakung berhasil diimport

-- hapus akun lama kalau ada
DROP USER IF EXISTS 'admin_logistik'@'localhost';
DROP USER IF EXISTS 'kasir_finance'@'localhost';
DROP USER IF EXISTS 'viewer_gudang'@'localhost';

-- buat 3 akun
CREATE USER 'admin_logistik'@'localhost' IDENTIFIED BY 'Admin123!';
CREATE USER 'kasir_finance'@'localhost'  IDENTIFIED BY 'Kasir123!';
CREATE USER 'viewer_gudang'@'localhost'  IDENTIFIED BY 'Viewer123!';

-- admin: semua hak akses
GRANT ALL PRIVILEGES ON db_logistik_cakung.* TO 'admin_logistik'@'localhost';

-- kasir: select, insert, update, dan execute (untuk procedure/function)
GRANT SELECT, INSERT, UPDATE, EXECUTE ON db_logistik_cakung.* TO 'kasir_finance'@'localhost';

-- viewer: select dan execute (supaya halaman yang memanggil function tidak error)
GRANT SELECT, EXECUTE ON db_logistik_cakung.* TO 'viewer_gudang'@'localhost';

FLUSH PRIVILEGES;

-- cek hak akses
SHOW GRANTS FOR 'admin_logistik'@'localhost';
SHOW GRANTS FOR 'kasir_finance'@'localhost';
SHOW GRANTS FOR 'viewer_gudang'@'localhost';

-- catatan: procedure jalan dengan hak pembuatnya (root), jadi viewer yang punya
-- EXECUTE tetap bisa menjalankan procedure yang mengubah data.
-- Karena itu halaman tambah/ubah data untuk Viewer dibatasi di PHP lewat $role.
