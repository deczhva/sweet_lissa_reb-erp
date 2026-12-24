<?php
/**
 * File ini di-include di setiap halaman admin.
 * Menyiapkan: session, koneksi database, helper functions, dan helper auth.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/id_generator.php';
require_once __DIR__ . '/kuota.php';

/**
 * Panggil di awal setiap halaman admin (kecuali login.php) untuk memastikan
 * hanya admin yang sudah login yang bisa mengakses halaman tersebut.
 */
function require_admin_login(): void
{
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}
