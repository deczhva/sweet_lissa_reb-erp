<?php
/**
 * Konfigurasi koneksi database Sweet Lissa.
 * Sesuaikan kredensial di bawah ini dengan setup XAMPP Anda.
 */

$db_host = 'localhost';
$db_name = 'sweet_lissa';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO(
        "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Koneksi database gagal. Pastikan MySQL aktif dan database "sweet_lissa" sudah di-import. Detail: ' . $e->getMessage());
}
