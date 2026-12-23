-- =========================================================
-- MIGRASI: kuota PO global + foto produk
-- Jalankan SEKALI di phpMyAdmin (tab SQL), pada database sweet_lissa
-- yang sudah ada. Data order/customer TIDAK dihapus.
-- =========================================================
USE sweet_lissa;

-- 1) Kuota global per periode PO
ALTER TABLE pengaturan_po
    ADD COLUMN kuota_total   INT      NOT NULL DEFAULT 100 AFTER status_po,
    ADD COLUMN periode_mulai DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER kuota_total;

-- Mulai periode baru sekarang: order lama (testing) tidak ikut dihitung.
UPDATE pengaturan_po SET periode_mulai = NOW() WHERE id = 1;

-- 2) Foto produk (file ada di assets/uploads/products/)
UPDATE products SET foto = 'classic_og.jpg'       WHERE id_product = 'PRD-001';
UPDATE products SET foto = 'smores.jpg'           WHERE id_product = 'PRD-002';
UPDATE products SET foto = 'strawbelle.jpg'       WHERE id_product = 'PRD-003';
UPDATE products SET foto = 'dark_choco.jpg'       WHERE id_product = 'PRD-004';
UPDATE products SET foto = 'skippy_queen.jpg'     WHERE id_product = 'PRD-005';
UPDATE products SET foto = 'midnight_chijeu.jpg'  WHERE id_product = 'PRD-006';
UPDATE products SET foto = 'matcha_og.jpg'        WHERE id_product = 'PRD-007';
UPDATE products SET foto = 'chase.jpg'            WHERE id_product = 'PRD-008';
UPDATE products SET foto = 'matcha_berry.jpg'     WHERE id_product = 'PRD-009';
UPDATE products SET foto = 'red_velvet_og.jpg'    WHERE id_product = 'PRD-010';
UPDATE products SET foto = 'red_cheese.jpg'       WHERE id_product = 'PRD-011';
UPDATE products SET foto = 'red_nutty.jpg'        WHERE id_product = 'PRD-012';
UPDATE products SET foto = 'tiramisu.jpg'         WHERE id_product = 'PRD-013';
