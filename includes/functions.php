<?php
/**
 * Format angka menjadi Rupiah, mis. 66831 -> "Rp 66.831"
 */
function format_rupiah($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

/**
 * Shortcut aman untuk htmlspecialchars, dipakai di semua output ke HTML.
 */
function h($string): string
{
    return htmlspecialchars((string) $string, ENT_QUOTES, 'UTF-8');
}

/**
 * Normalisasi nomor WhatsApp jadi format konsisten (62xxxxxxxxxxx)
 * supaya pencarian di Cek Pesanan cocok walau customer mengetik
 * dengan format 08xx, +62xx, atau 62xx.
 */
function normalize_phone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone);
    if ($digits !== '' && $digits[0] === '0') {
        $digits = '62' . substr($digits, 1);
    }
    return $digits;
}

/**
 * Normalisasi input Nomor Pesanan, mis. "5" atau "005" -> "ORD-005".
 * Kalau sudah berformat ORD-xxx, dibiarkan apa adanya.
 */
function normalize_order_id(string $input): string
{
    $input = strtoupper(trim($input));
    if ($input === '') {
        return '';
    }
    if (str_starts_with($input, 'ORD-')) {
        return $input;
    }
    if (preg_match('/^(\d+)$/', $input, $m)) {
        return 'ORD-' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
    }
    return $input;
}

/**
 * Format tanggal Indonesia singkat, mis. "26 Sep 2026, 14:30"
 */
function format_tanggal($datetime): string
{
    if (!$datetime) {
        return '-';
    }
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $ts = strtotime($datetime);
    return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y, H:i', $ts);
}



/**
 * Pendapatan bulan ini: hanya order yang pembayarannya sudah lunas ("Lunas")
 * dan tidak dibatalkan. Order belum dibayar / menunggu pembayaran tidak dihitung.
 */
function get_pendapatan_bulan_ini(PDO $pdo): float
{
    return (float) $pdo->query(
        "SELECT COALESCE(SUM(total_bayar), 0) FROM orders
         WHERE status_pembayaran = 'Lunas'
           AND status_order != 'Dibatalkan'
           AND MONTH(tgl_order) = MONTH(CURDATE()) AND YEAR(tgl_order) = YEAR(CURDATE())"
    )->fetchColumn();
}


/**
 * Badge status pembayaran untuk tampilan admin.
 */
function pay_badge(string $status): string
{
    $map = [
        'Lunas'               => 'badge-pay-lunas',
        'Menunggu Verifikasi' => 'badge-pay-verifikasi',
        'Belum Dibayar'       => 'badge-pay-belum',
    ];
    return '<span class="badge ' . ($map[$status] ?? 'badge-pay-belum') . '">' . h($status) . '</span>';
}


/**
 * Daftar masalah struktur database (migrasi yang belum dijalankan). Ditampilkan di Dashboard admin
 * supaya tidak ada perilaku aneh yang sulit dilacak, mis. status pembayaran masih bernama lama.
 * @return string[]
 */
function migration_problems(PDO $pdo): array
{
    $p = [];
    try {
        $col = $pdo->query("SHOW COLUMNS FROM orders LIKE 'status_pembayaran'")->fetch();
        $tipe = $col['Type'] ?? '';
        if (strpos($tipe, 'Belum Dibayar') === false || strpos($tipe, 'Lunas') === false) {
            $p[] = 'Status pembayaran masih memakai nama lama (Belum Bayar / Sudah Bayar). Jalankan database/migrasi_4_status_pembayaran.sql.';
        }
        if (!$pdo->query("SHOW COLUMNS FROM orders LIKE 'bayar_dilaporkan_at'")->fetch()) {
            $p[] = 'Kolom orders.bayar_dilaporkan_at belum ada, sehingga tombol "Saya sudah bayar" dan pembatalan otomatis 30 menit tidak berfungsi. Jalankan database/migrasi_4_status_pembayaran.sql.';
        }
        if (!$pdo->query("SHOW COLUMNS FROM orders LIKE 'alasan_batal'")->fetch()) {
            $p[] = 'Kolom orders.alasan_batal belum ada. Jalankan database/migrasi_3_verifikasi_pembayaran.sql.';
        }
        foreach (['kuota_total', 'periode_mulai'] as $c) {
            if (!$pdo->query("SHOW COLUMNS FROM pengaturan_po LIKE '{$c}'")->fetch()) {
                $p[] = "Kolom pengaturan_po.{$c} belum ada. Jalankan database/migrasi_kuota_global_dan_foto.sql.";
            }
        }
    } catch (PDOException $e) {
        $p[] = 'Gagal memeriksa struktur database: ' . $e->getMessage();
    }
    return $p;
}
