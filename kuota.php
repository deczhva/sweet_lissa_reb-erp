<?php
// Endpoint JSON: kuota PO global terkini + status PO (untuk polling di Beranda & Katalog).
require_once __DIR__ . '/customer/includes/init.php';
session_write_close();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$k = get_kuota_info($pdo);
echo json_encode([
    'total'    => $k['total'],
    'terpakai' => $k['terpakai'],
    'sisa'     => $k['sisa'],
    'po'       => get_status_po($pdo),
]);
