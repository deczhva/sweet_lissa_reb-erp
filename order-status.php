<?php
// Endpoint JSON untuk polling status order dari sisi customer.
// Boleh diakses jika order dibuat di sesi ini, ATAU Nomor Pesanan + nomor WhatsApp cocok.
require_once __DIR__ . '/customer/includes/init.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$id_order      = trim($_GET['id'] ?? '');
$no_telp       = trim($_GET['no_telp'] ?? '');
$session_orders = $_SESSION['sl_orders'] ?? [];
session_write_close(); // lepas lock session supaya polling tidak menahan request lain

$order = $id_order !== '' ? get_order_with_items($pdo, $id_order) : null;

$allowed = $order && (
    in_array($id_order, $session_orders, true)
    || ($no_telp !== '' && normalize_phone($order['no_telp']) === normalize_phone($no_telp))
);

if (!$allowed) {
    http_response_code(404);
    echo json_encode(['error' => 'not_found']);
    exit;
}

echo json_encode(order_status_info($order));
