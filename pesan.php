<?php
require_once __DIR__ . '/customer/includes/init.php';
$page_title  = 'Pesan Sekarang';
$active_page = '';

$status_po = get_status_po($pdo);

// PO harus terbuka untuk mulai memesan
if ($status_po !== 'Buka') {
    require __DIR__ . '/customer/includes/header.php';
    ?>
    <section>
        <div class="wrap">
            <div class="empty-state card" data-reload-on-open>
                <h2 style="font-size:22px;margin-bottom:10px;">PO sedang ditutup 🍪</h2>
                <p>Pemesanan belum bisa dilakukan saat ini. Pantau Beranda untuk info pembukaan berikutnya.</p>
                <a href="index.php" class="btn btn-outline btn-sm" style="margin-top:16px;">Kembali ke Beranda</a>
            </div>
        </div>
    </section>
    <?php
    require __DIR__ . '/customer/includes/footer.php';
    exit;
}

// Mode edit: hanya saat datang dari checkout (ada keranjang yang sedang berjalan)
$is_editing = isset($_GET['edit']) && isset($_SESSION['sl_customer']) && !empty($_SESSION['sl_cart']);

// Membuka form tanpa mode edit = mulai pesanan BARU. Keranjang sebelumnya dibuang
// supaya tidak terbawa sebagai pesanan baru.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !$is_editing) {
    unset($_SESSION['sl_cart']);
}

// Prefill: data sesi yang sedang berjalan, atau data dari pesanan terakhir
$prefill = $_SESSION['sl_customer'] ?? $_SESSION['sl_prefill'] ?? ['nama' => '', 'no_telp' => ''];
if (substr($prefill['no_telp'], 0, 2) === '62') {
    $prefill['no_telp'] = '0' . substr($prefill['no_telp'], 2); // tampil dalam format 08xx
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama    = trim($_POST['nama'] ?? '');
    $no_telp = trim($_POST['no_telp'] ?? '');
    $back_to_checkout = ($_POST['back_to'] ?? '') === 'checkout' && !empty($_SESSION['sl_cart']);

    if ($nama === '' || $no_telp === '') {
        $error = 'Nama dan nomor WhatsApp wajib diisi.';
    } elseif (!preg_match('/^[0-9+\-\s]{9,15}$/', $no_telp)) {
        $error = 'Format nomor WhatsApp tidak valid.';
    } else {
        // Customer lama (nomor WA sama) dipakai lagi, tidak dibuat dobel
        $id_customer = get_or_create_customer($pdo, $nama, $no_telp);
        $_SESSION['sl_customer'] = [
            'id_customer' => $id_customer,
            'nama'        => $nama,
            'no_telp'     => normalize_phone($no_telp),
        ];
        if (!$back_to_checkout) {
            unset($_SESSION['sl_cart']); // pesanan baru selalu mulai dari katalog kosong
        }
        header('Location: ' . ($back_to_checkout ? 'checkout.php' : 'katalog.php'));
        exit;
    }
    $prefill = ['nama' => $nama, 'no_telp' => $no_telp];
}

require __DIR__ . '/customer/includes/header.php';
?>

<section class="tight">
    <div class="wrap">
        <div class="card" style="max-width:440px;margin:0 auto;">
            <span class="badge badge-toffee" style="margin-bottom:14px;">Langkah 1 dari 4</span>
            <h2 style="font-size:22px;margin-bottom:6px;"><?= $is_editing ? 'Edit Data Kamu' : 'Isi Data Kamu Dulu' ?></h2>
            <p style="color:var(--cocoa-soft);font-size:14px;margin-bottom:20px;">Nama dan nomor WhatsApp yang aktif ya.</p>

            <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

            <form method="POST">
                <input type="hidden" name="back_to" value="<?= $is_editing ? 'checkout' : 'katalog' ?>">
                <div class="form-field">
                    <label>Nama</label>
                    <input type="text" name="nama" value="<?= h($prefill['nama']) ?>" required>
                </div>
                <div class="form-field">
                    <label>Nomor WhatsApp</label>
                    <input type="text" name="no_telp" value="<?= h($prefill['no_telp']) ?>" placeholder="08xxxxxxxxxx" required>
                </div>
                <p style="font-size:12.5px;color:var(--cocoa-soft);margin-bottom:18px;">
                    🔒 Data kamu digunakan untuk keperluan pemesanan dan pengiriman.
                </p>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
                    <?= $is_editing ? 'Simpan & Kembali ke Checkout' : 'Lanjut ke Katalog' ?>
                </button>
            </form>
        </div>
    </div>
</section>

<?php require __DIR__ . '/customer/includes/footer.php'; ?>
