<?php
require_once __DIR__ . '/customer/includes/init.php';
$page_title  = 'Pesanan Berhasil';
$active_page = '';

$id_order = $_GET['id'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['batalkan', 'lapor_bayar'], true)) {
    $target = $_POST['id_order'] ?? '';
    // Hanya izinkan untuk pesanan yang dibuat di sesi ini
    if (in_array($target, $_SESSION['sl_orders'] ?? [], true)) {
        if ($_POST['action'] === 'batalkan') {
            cancel_order($pdo, $target);
        } else {
            report_payment($pdo, $target);
        }
    }
    header('Location: pesanan-berhasil.php?id=' . urlencode($target));
    exit;
}

$order = $id_order !== '' ? get_order_with_items($pdo, $id_order) : null;

require __DIR__ . '/customer/includes/header.php';
?>

<section class="tight">
    <div class="wrap" style="max-width:640px;">
        <?php if (!$order): ?>
            <div class="empty-state card">
                <h2 style="font-size:20px;margin-bottom:10px;">Pesanan tidak ditemukan</h2>
                <p>Periksa kembali link yang kamu buka, atau gunakan menu Cek Pesanan.</p>
                <a href="cek-pesanan.php" class="btn btn-outline btn-sm" style="margin-top:16px;">Ke Cek Pesanan</a>
            </div>
        <?php else: ?>
            <div class="section-head">
                <span class="badge badge-sage" style="margin-bottom:14px;">Langkah 4 dari 4</span>
                <h2>Pesananmu Berhasil Dibuat! 🎉</h2>
                <p>Simpan Nomor Pesanan ini untuk cek status nanti.</p>
            </div>

            <?php
            $show_cancel   = true;
            $cancel_action = 'pesanan-berhasil.php';
            $poll_query    = 'id=' . urlencode($order['id_order']);
            require __DIR__ . '/customer/includes/order-status-partial.php';
            ?>

            <a href="index.php" class="btn btn-outline" style="width:100%;justify-content:center;">Kembali ke Beranda</a>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/customer/includes/footer.php'; ?>
