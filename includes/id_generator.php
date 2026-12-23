<?php
/**
 * Generate ID kode berikutnya untuk sebuah tabel, berformat PREFIX-XXX.
 * Contoh: generate_next_id($pdo, 'products', 'id_product', 'PRD') -> 'PRD-004'
 *
 * Catatan: ID diambil dari kode terakhir yang ada (ORDER BY DESC), lalu
 * di-increment. Tidak menggunakan AUTO_INCREMENT karena PK tabel berupa
 * VARCHAR sesuai ERD, bukan INT.
 */
function generate_next_id(PDO $pdo, string $table, string $pk_column, string $prefix): string
{
    $stmt = $pdo->prepare("SELECT {$pk_column} FROM {$table} ORDER BY {$pk_column} DESC LIMIT 1");
    $stmt->execute();
    $last = $stmt->fetchColumn();

    if (!$last) {
        $next_number = 1;
    } else {
        $parts = explode('-', $last);
        $last_number = (int) end($parts);
        $next_number = $last_number + 1;
    }

    // Padding minimal 3 digit; otomatis melebar sendiri jika angka > 999.
    $padded = str_pad((string) $next_number, 3, '0', STR_PAD_LEFT);

    return $prefix . '-' . $padded;
}
