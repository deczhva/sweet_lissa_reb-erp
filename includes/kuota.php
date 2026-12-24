<?php
/**
 * Kuota PO global.
 *
 * Kuota adalah batas TOTAL pcs semua pesanan dalam satu periode PO, bukan kuota per varian.
 * - Total kuota disimpan di pengaturan_po.kuota_total.
 * - Periode PO dimulai saat admin membuka PO (pengaturan_po.periode_mulai).
 * - Terpakai = jumlah qty semua order di periode ini yang BUKAN "Dibatalkan".
 *   Order "Menunggu Konfirmasi" langsung dihitung (reserved), jadi kapasitas
 *   tidak bisa diambil customer lain. Order dibatalkan otomatis melepas kuota.
 */

require_once __DIR__ . '/../config/site.php';

/**
 * Batalkan otomatis pesanan QRIS "Bayar Sekarang" yang melewati batas waktu pembayaran
 * (QRIS_PAY_WINDOW_MINUTES, default 30 menit sejak pesanan dibuat) padahal customer belum
 * menekan "Saya sudah bayar". Tidak ada cron di XAMPP, jadi dijalankan setiap kali kuota
 * atau pesanan dibaca.
 *
 * Satu-satunya aturan pembatalan otomatis:
 * - Hanya QRIS + Bayar Sekarang, status pesanan masih Menunggu Konfirmasi, status pembayaran
 *   masih Belum Dibayar, dan bayar_dilaporkan_at kosong (belum menekan tombol).
 * - Pesanan yang sudah menekan "Saya sudah bayar" (Menunggu Verifikasi) tidak pernah dibatalkan otomatis.
 * - Metode Bayar Nanti (QRIS saat serah terima / tunai) tidak punya batas waktu otomatis;
 *   pesanan menunggu admin memproses atau membatalkan secara manual.
 *
 * Pesanan yang dibatalkan tetap tersimpan (status_order = Dibatalkan, alasan_batal terisi).
 * Aman dipanggil berulang atau bersamaan: UPDATE hanya menyentuh baris yang masih
 * "Menunggu Konfirmasi", jadi satu pesanan dibatalkan satu kali. Kuota tidak disimpan sebagai
 * angka terpisah, tetapi selalu dihitung dari pesanan yang tidak dibatalkan, sehingga kuota
 * dikembalikan tepat satu kali dan tidak mungkin bertambah dua kali.
 */
function expire_stale_orders(PDO $pdo): int
{
    $menit = max(1, (int) QRIS_PAY_WINDOW_MINUTES);

    try {
        $stmt = $pdo->prepare(
            "UPDATE orders SET status_order = 'Dibatalkan', alasan_batal = ?
             WHERE status_order = 'Menunggu Konfirmasi' AND metode_pembayaran = 'Qris'
               AND waktu_bayar = 'Sekarang' AND status_pembayaran = 'Belum Dibayar'
               AND bayar_dilaporkan_at IS NULL
               AND tgl_order <= (NOW() - INTERVAL {$menit} MINUTE)"
        );
        $stmt->execute(["Batas waktu pembayaran habis ({$menit} menit)."]);
        return $stmt->rowCount();
    } catch (PDOException $e) {
        error_log('expire_stale_orders gagal (sudah menjalankan migrasi_4?): ' . $e->getMessage());
        return 0;
    }
}

/**
 * @return array{total:int, terpakai:int, sisa:int, periode_mulai:string}
 */
function get_kuota_info(PDO $pdo): array
{
    expire_stale_orders($pdo); // pesanan kedaluwarsa melepas kuota sebelum dihitung
    $row = $pdo->query('SELECT kuota_total, periode_mulai FROM pengaturan_po WHERE id = 1')->fetch();
    $total = (int) ($row['kuota_total'] ?? 0);
    $mulai = $row['periode_mulai'] ?? '1970-01-01 00:00:00';

    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(od.qty), 0)
         FROM order_details od
         JOIN orders o ON o.id_order = od.id_order
         WHERE o.status_order != 'Dibatalkan' AND o.tgl_order >= ?"
    );
    $stmt->execute([$mulai]);
    $terpakai = (int) $stmt->fetchColumn();

    return [
        'total'         => $total,
        'terpakai'      => $terpakai,
        'sisa'          => max(0, $total - $terpakai),
        'periode_mulai' => $mulai,
    ];
}

/**
 * Jumlah pcs per produk pada periode PO berjalan (order dibatalkan tidak dihitung).
 * @return array<string,int> id_product => pcs
 */
function get_kuota_per_produk(PDO $pdo, string $periode_mulai): array
{
    $stmt = $pdo->prepare(
        "SELECT od.id_product, SUM(od.qty) AS pcs
         FROM order_details od
         JOIN orders o ON o.id_order = od.id_order
         WHERE o.status_order != 'Dibatalkan' AND o.tgl_order >= ?
         GROUP BY od.id_product"
    );
    $stmt->execute([$periode_mulai]);
    $out = [];
    foreach ($stmt->fetchAll() as $r) {
        $out[$r['id_product']] = (int) $r['pcs'];
    }
    return $out;
}
