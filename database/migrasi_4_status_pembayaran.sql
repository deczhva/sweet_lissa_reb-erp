-- =========================================================
-- MIGRASI 4: status pembayaran baru + penanda "Saya sudah bayar"
--   Belum Bayar  -> Belum Dibayar
--   Sudah Bayar  -> Lunas
--   (Menunggu Verifikasi tetap)
-- Jalankan SEKALI di phpMyAdmin (tab SQL) pada database sweet_lissa,
-- SETELAH migrasi 1-3. Data order lama ikut diubah namanya.
-- =========================================================
USE sweet_lissa;

-- 1) tambah nilai baru sambil mempertahankan yang lama
ALTER TABLE orders
    MODIFY COLUMN status_pembayaran
        ENUM('Belum Bayar','Belum Dibayar','Menunggu Verifikasi','Sudah Bayar','Lunas')
        NOT NULL DEFAULT 'Belum Bayar';

-- 2) pindahkan data lama ke nama baru
UPDATE orders SET status_pembayaran = 'Belum Dibayar' WHERE status_pembayaran = 'Belum Bayar';
UPDATE orders SET status_pembayaran = 'Lunas'         WHERE status_pembayaran = 'Sudah Bayar';

-- 3) sisakan hanya nilai baru
ALTER TABLE orders
    MODIFY COLUMN status_pembayaran
        ENUM('Belum Dibayar','Menunggu Verifikasi','Lunas')
        NOT NULL DEFAULT 'Belum Dibayar';

-- 4) waktu customer menekan "Saya sudah bayar". Pesanan yang kolom ini terisi
--    tidak pernah dibatalkan otomatis; ia menunggu admin memeriksa pembayaran.
ALTER TABLE orders
    ADD COLUMN bayar_dilaporkan_at DATETIME NULL AFTER status_pembayaran;

-- pesanan yang sudah Menunggu Verifikasi sebelum migrasi ikut dilindungi
UPDATE orders SET bayar_dilaporkan_at = NOW() WHERE status_pembayaran = 'Menunggu Verifikasi';
