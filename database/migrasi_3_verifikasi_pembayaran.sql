-- =========================================================
-- MIGRASI 3: verifikasi pembayaran + alasan batal otomatis
-- Jalankan SEKALI di phpMyAdmin (tab SQL) pada database sweet_lissa.
-- =========================================================
USE sweet_lissa;

ALTER TABLE orders
    MODIFY COLUMN status_pembayaran ENUM('Belum Bayar','Menunggu Verifikasi','Sudah Bayar') NOT NULL DEFAULT 'Belum Bayar',
    ADD COLUMN alasan_batal VARCHAR(255) NULL AFTER status_order;
