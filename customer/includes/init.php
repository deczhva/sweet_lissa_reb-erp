<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/site.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/id_generator.php';
require_once __DIR__ . '/../../includes/kuota.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Ambil status PO saat ini ('Buka' / 'Tutup') langsung dari database.
 * Dipakai di navbar & hero — TIDAK di-hardcode di frontend.
 */
function get_status_po(PDO $pdo): string
{
    $status = $pdo->query("SELECT status_po FROM pengaturan_po WHERE id = 1")->fetchColumn();
    return $status ?: 'Tutup';
}

/**
 * Catatan: normalize_phone() didefinisikan di includes/functions.php
 * (sudah ter-load lewat require_once di atas), tidak diduplikasi di sini.
 */

/**
 * Cari customer berdasarkan no_telp (dinormalisasi). Jika belum ada, buat baru.
 * Mengembalikan id_customer.
 */
function get_or_create_customer(PDO $pdo, string $nama, string $no_telp): string
{
    $normalized = normalize_phone($no_telp);

    $stmt = $pdo->prepare('SELECT id_customer FROM customers WHERE no_telp = ?');
    $stmt->execute([$normalized]);
    $existing = $stmt->fetchColumn();

    if ($existing) {
        $upd = $pdo->prepare('UPDATE customers SET nama_customer = ? WHERE id_customer = ?');
        $upd->execute([$nama, $existing]);
        return $existing;
    }

    $new_id = generate_next_id($pdo, 'customers', 'id_customer', 'CUS');
    $ins = $pdo->prepare('INSERT INTO customers (id_customer, nama_customer, no_telp) VALUES (?, ?, ?)');
    $ins->execute([$new_id, $nama, $normalized]);
    return $new_id;
}

/**
 * Ambil 1 order beserta item-itemnya dan data customer. null jika tidak ditemukan.
 */
function get_order_with_items(PDO $pdo, string $id_order): ?array
{
    expire_stale_orders($pdo);
    $stmt = $pdo->prepare(
        "SELECT o.*, c.nama_customer, c.no_telp,
                GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(o.tgl_order, INTERVAL " . (int) QRIS_PAY_WINDOW_MINUTES . " MINUTE))) AS detik_bayar_tersisa,
                DATE_FORMAT(DATE_ADD(o.tgl_order, INTERVAL " . (int) QRIS_PAY_WINDOW_MINUTES . " MINUTE), '%H.%i') AS batas_bayar_jam
         FROM orders o JOIN customers c ON o.id_customer = c.id_customer
         WHERE o.id_order = ?"
    );
    $stmt->execute([$id_order]);
    $order = $stmt->fetch();
    if (!$order) {
        return null;
    }

    $items_stmt = $pdo->prepare(
        'SELECT od.*, p.nama_product FROM order_details od
         JOIN products p ON od.id_product = p.id_product
         WHERE od.id_order = ?'
    );
    $items_stmt->execute([$id_order]);
    $order['items'] = $items_stmt->fetchAll();

    return $order;
}

/**
 * Batalkan pesanan — hanya diizinkan jika status masih "Menunggu Konfirmasi"
 * (sesuai brief bagian 6 & I). Mengembalikan true jika berhasil dibatalkan.
 */
function cancel_order(PDO $pdo, string $id_order): bool
{
    // Hanya boleh dibatalkan sendiri oleh customer jika masih Menunggu Konfirmasi DAN belum dibayar.
    // Jika sudah dibayar, pembatalan lewat WhatsApp supaya pengembalian dana dicek manual.
    $stmt = $pdo->prepare(
        "UPDATE orders SET status_order = 'Dibatalkan', alasan_batal = 'Dibatalkan oleh customer'
         WHERE id_order = ? AND status_order = 'Menunggu Konfirmasi' AND status_pembayaran = 'Belum Dibayar'"
    );
    $stmt->execute([$id_order]);
    return $stmt->rowCount() > 0;
}

/**
 * Customer menekan "Saya sudah bayar" (khusus QRIS Bayar Sekarang). Status pembayaran
 * menjadi "Menunggu Verifikasi" supaya admin tahu harus mengecek mutasi.
 */
function report_payment(PDO $pdo, string $id_order): bool
{
    // Satu UPDATE atomik: hanya berhasil jika batas waktu belum lewat (jam database) dan
    // pesanan belum dibatalkan. Kalau waktu habis lebih dulu, pesanan dibatalkan sistem
    // dan tombol ini tidak berpengaruh. Status Lunas TIDAK pernah diset di sini.
    $menit = max(1, (int) QRIS_PAY_WINDOW_MINUTES);
    $stmt = $pdo->prepare(
        "UPDATE orders SET status_pembayaran = 'Menunggu Verifikasi', bayar_dilaporkan_at = NOW()
         WHERE id_order = ? AND status_order = 'Menunggu Konfirmasi' AND metode_pembayaran = 'Qris'
           AND waktu_bayar = 'Sekarang' AND status_pembayaran = 'Belum Dibayar'
           AND bayar_dilaporkan_at IS NULL
           AND tgl_order > (NOW() - INTERVAL {$menit} MINUTE)"
    );
    $stmt->execute([$id_order]);
    return $stmt->rowCount() > 0;
}


/**
 * Ringkasan tampilan untuk status sebuah order. Dipakai bersama oleh partial
 * halaman (render awal) dan endpoint order-status.php (polling), supaya semua teks
 * selalu cocok dengan status pesanan DAN status pembayaran yang sebenarnya.
 */
function order_status_info(array $order): array
{
    $class_map = [
        'Menunggu Konfirmasi' => 'status-menunggu',
        'Diproses'            => 'status-diproses',
        'Siap'                => 'status-siap',
        'Selesai'             => 'status-selesai',
        'Dibatalkan'          => 'status-dibatalkan',
    ];
    $status = $order['status_order'];

    // Nama lama (jika migrasi_4 belum dijalankan) dipetakan ke nama baru agar teks tidak salah.
    $pay = $order['status_pembayaran'];
    if ($pay === 'Belum Bayar') { $pay = 'Belum Dibayar'; }
    if ($pay === 'Sudah Bayar') { $pay = 'Lunas'; }

    $cancel_wa = '';
    switch ($status) {
        case 'Menunggu Konfirmasi':
            $message = 'Pesanan sedang menunggu konfirmasi dari Sweet Lissa. Status di halaman ini akan diperbarui otomatis.';
            if ($pay === 'Lunas') {
                // sudah dibayar: pembatalan lewat WhatsApp
                $cancel_state = 'locked';
                $cancel_label = 'Pesanan sudah dibayar. Untuk membatalkan, hubungi Sweet Lissa.';
                $cancel_wa    = whatsapp_link('Halo Sweet Lissa, saya ingin menanyakan pembatalan pesanan ' . $order['id_order'] . '.');
            } elseif ($pay === 'Menunggu Verifikasi') {
                // sudah melapor bayar: sedang diperiksa admin
                $cancel_state = 'locked';
                $cancel_label = 'Pembayaranmu sedang diverifikasi. Untuk membatalkan, hubungi Sweet Lissa.';
                $cancel_wa    = whatsapp_link('Halo Sweet Lissa, saya ingin menanyakan pembatalan pesanan ' . $order['id_order'] . '.');
            } else {
                // belum membayar: boleh membatalkan sendiri
                $cancel_state = 'active';
                $cancel_label = 'Batalkan Pesanan';
            }
            break;
        case 'Diproses':
            $message = 'Pesananmu sudah dikonfirmasi dan sedang diproses.';
            $cancel_state = 'locked';
            $cancel_label = 'Pesanan sudah diproses, tidak dapat dibatalkan';
            break;
        case 'Siap':
            $message = $order['metode_pengambilan'] === 'Diantar'
                ? 'Pesananmu sudah siap dan akan segera diantar.'
                : 'Pesananmu sudah siap untuk diambil.';
            $cancel_state = 'locked';
            $cancel_label = 'Pesanan sudah diproses, tidak dapat dibatalkan';
            break;
        case 'Selesai':
            $message = 'Pesanan selesai. Terima kasih sudah memesan di Sweet Lissa!';
            $cancel_state = 'hidden';
            $cancel_label = '';
            break;
        default:
            $message = 'Pesanan ini dibatalkan.' . (!empty($order['alasan_batal']) ? ' Alasan: ' . rtrim($order['alasan_batal'], '.') . '.' : '');
            $cancel_state = 'cancelled';
            $cancel_label = 'Pesanan ini sudah dibatalkan';
    }

    $qris_now       = $order['metode_pembayaran'] === 'Qris' && ($order['waktu_bayar'] ?? '') === 'Sekarang';
    $can_report_pay = $qris_now && $pay === 'Belum Dibayar' && $status === 'Menunggu Konfirmasi'
                      && empty($order['bayar_dilaporkan_at']);

    // Batas pembayaran selalu dari jam database (sama dengan yang dipakai pembatalan otomatis)
    $batas = $order['batas_bayar_jam'] ?? date('H.i', strtotime($order['tgl_order']) + (int) QRIS_PAY_WINDOW_MINUTES * 60);

    if ($status === 'Dibatalkan') {
        $pay_label = ''; $pay_class = ''; $pay_hint = '';
    } elseif ($pay === 'Lunas') {
        $pay_label = 'Pembayaran diterima'; $pay_class = 'pay-ok'; $pay_hint = '';
    } elseif ($pay === 'Menunggu Verifikasi') {
        $pay_label = 'Menunggu verifikasi pembayaran'; $pay_class = 'pay-wait';
        $pay_hint  = 'Terima kasih! Sweet Lissa sedang memeriksa pembayaranmu. Status ini berubah otomatis setelah pembayaran dikonfirmasi.';
    } elseif ($qris_now) {
        $pay_label = 'Menunggu pembayaran'; $pay_class = 'pay-wait';
        $pay_hint  = "Bayar lewat QRIS di bawah, lalu tekan \"Saya sudah bayar\" sebelum pukul {$batas}. Jika sampai batas itu belum ditekan, pesanan dibatalkan otomatis.";
    } elseif ($order['metode_pembayaran'] === 'Qris') {
        $pay_label = 'Bayar saat pengambilan'; $pay_class = 'pay-later';
        $pay_hint  = 'Pembayaran QRIS dilakukan saat pesananmu diambil atau diterima.';
    } else {
        $pay_label = 'Bayar tunai saat pengambilan'; $pay_class = 'pay-later';
        $pay_hint  = 'Siapkan uang tunai saat pesananmu diambil atau diterima.';
    }

    return [
        'status_order'      => $status,
        'status_class'      => $class_map[$status] ?? '',
        'status_pembayaran' => $pay,
        'message'           => $message,
        'cancel_state'      => $cancel_state,
        'cancel_label'      => $cancel_label,
        'cancel_wa'         => $cancel_wa,
        'pay_label'         => $pay_label,
        'pay_class'         => $pay_class,
        'pay_hint'          => $pay_hint,
        'pay_deadline'      => $can_report_pay ? $batas : null,
        'show_qris'         => $can_report_pay,
        'pay_seconds_left'  => $can_report_pay ? (int) ($order['detik_bayar_tersisa'] ?? 0) : null,
        'final'             => in_array($status, ['Selesai', 'Dibatalkan'], true),
    ];
}
