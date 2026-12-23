-- =========================================================
-- MIGRASI 2: deskripsi produk (per kategori)
-- Jalankan SEKALI di phpMyAdmin (tab SQL) pada database sweet_lissa.
-- =========================================================
USE sweet_lissa;

UPDATE products   SET deskripsi = 'Cookies dengan cita rasa dasar yang familiar, seperti butter, gula, dan cokelat.' WHERE id_category = 'CAT-001';
UPDATE products   SET deskripsi = 'Cookies yang memiliki perpaduan rasa keju dengan buah, cokelat, atau red velvet.' WHERE id_category = 'CAT-002';
UPDATE products   SET deskripsi = 'Cookies dengan matcha sebagai salah satu bahan utama yang dipadukan dengan white chocolate, keju, atau strawberry.' WHERE id_category = 'CAT-003';
UPDATE products   SET deskripsi = 'Cookies berbasis red velvet dengan perpaduan cokelat maupun kacang.' WHERE id_category = 'CAT-004';
UPDATE products   SET deskripsi = 'Varian dengan kombinasi bahan dan rasa yang lebih kompleks, seperti marshmallow, peanut butter, almond, kopi, cokelat, dan keju.' WHERE id_category = 'CAT-005';

UPDATE categories SET deskripsi = 'Cookies dengan cita rasa dasar yang familiar, seperti butter, gula, dan cokelat.' WHERE id_category = 'CAT-001';
UPDATE categories SET deskripsi = 'Cookies yang memiliki perpaduan rasa keju dengan buah, cokelat, atau red velvet.' WHERE id_category = 'CAT-002';
UPDATE categories SET deskripsi = 'Cookies dengan matcha sebagai salah satu bahan utama yang dipadukan dengan white chocolate, keju, atau strawberry.' WHERE id_category = 'CAT-003';
UPDATE categories SET deskripsi = 'Cookies berbasis red velvet dengan perpaduan cokelat maupun kacang.' WHERE id_category = 'CAT-004';
UPDATE categories SET deskripsi = 'Varian dengan kombinasi bahan dan rasa yang lebih kompleks, seperti marshmallow, peanut butter, almond, kopi, cokelat, dan keju.' WHERE id_category = 'CAT-005';
