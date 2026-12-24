<?php
// Endpoint polling untuk panel admin. Hanya untuk admin yang sudah login.
require_once __DIR__ . '/../includes/bootstrap.php';

if (empty($_SESSION['admin_id'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'unauthorized']);
    exit;
}
session_write_close();
header('Cache-Control: no-store');
expire_stale_orders($pdo);

$resource = $_GET['r'] ?? '';

if ($resource === 'orders') {
    // Fragmen HTML baris tabel pesanan (sama persis dengan render awal di orders.php)
    $filter_status = $_GET['status'] ?? '';
    $sql = 'SELECT o.*, c.nama_customer, c.no_telp
            FROM orders o JOIN customers c ON o.id_customer = c.id_customer';
    $params = [];
    if ($filter_status !== '') {
        $sql .= ' WHERE o.status_order = ?';
        $params[] = $filter_status;
    }
    $sql .= ' ORDER BY o.tgl_order DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();

    header('Content-Type: text/html; charset=utf-8');
    require __DIR__ . '/includes/orders_rows.php';
    exit;
}

header('Content-Type: application/json; charset=utf-8');

if ($resource === 'stock') {
    $k = get_kuota_info($pdo);
    echo json_encode([
        'total'      => $k['total'],
        'terpakai'   => $k['terpakai'],
        'sisa'       => $k['sisa'],
        'per_produk' => get_kuota_per_produk($pdo, $k['periode_mulai']),
    ]);
    exit;
}

if ($resource === 'stats') {
    $k = get_kuota_info($pdo);
    echo json_encode([
        'menunggu'   => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status_order = 'Menunggu Konfirmasi'")->fetchColumn(),
        'diproses'   => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status_order = 'Diproses'")->fetchColumn(),
        'produk'     => (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
        'verifikasi' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status_pembayaran = 'Menunggu Verifikasi' AND status_order != 'Dibatalkan'")->fetchColumn(),
        'kuota'      => $k['sisa'] . ' / ' . $k['total'] . ' pcs',
        'pendapatan' => format_rupiah(get_pendapatan_bulan_ini($pdo)),
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'unknown_resource']);
