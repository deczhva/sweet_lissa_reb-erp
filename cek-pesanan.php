<?php
require_once __DIR__ . '/customer/includes/init.php';
$page_title  = 'Cek Pesanan';
$active_page = 'cek-pesanan';

$error = '';
$order = null;
$searched = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['batalkan', 'lapor_bayar'], true)) {
    $target      = $_POST['id_order'] ?? '';
    $no_telp_chk = normalize_phone($_POST['no_telp_confirm'] ?? '');

    $check = get_order_with_items($pdo, $target);
    if ($check && normalize_phone($check['no_telp']) === $no_telp_chk) {
        if ($_POST['action'] === 'batalkan') {
            cancel_order($pdo, $target);
        } else {
            report_payment($pdo, $target);
        }
    }

    header('Location: cek-pesanan.php?id_order=' . urlencode($target) . '&no_telp=' . urlencode($_POST['no_telp_confirm'] ?? ''));
    exit;
}

$id_order_input = trim($_POST['id_order'] ?? $_GET['id_order'] ?? '');
$no_telp_input  = trim($_POST['no_telp'] ?? $_GET['no_telp'] ?? '');

if ($id_order_input !== '' && $no_telp_input !== '') {
    $searched = true;
    $found = get_order_with_items($pdo, $id_order_input);

    if ($found && normalize_phone($found['no_telp']) === normalize_phone($no_telp_input)) {
        $order = $found;
    } else {
        $error = 'Pesanan tidak ditemukan. Periksa kembali Nomor Pesanan dan Nomor WhatsApp.';
    }
}

require __DIR__ . '/customer/includes/header.php';
?>

<section class="tight">
    <div class="wrap" style="max-width:640px;">
        <div class="section-head">
            <span class="badge badge-toffee" style="margin-bottom:14px;">Cek Pesanan</span>
            <h2>Lacak Status Pesananmu</h2>
            <p>Masukkan Nomor Pesanan dan nomor WhatsApp yang dipakai saat memesan.</p>
        </div>

        <div class="card" style="margin-bottom:24px;">
            <form method="GET">
                <div class="form-field">
                    <label>Nomor Pesanan</label>
                    <input type="text" name="id_order" placeholder="ORD-001" value="<?= h($id_order_input) ?>" required>
                </div>
                <div class="form-field">
                    <label>Nomor WhatsApp</label>
                    <input type="text" name="no_telp" placeholder="08xxxxxxxxxx" value="<?= h($no_telp_input) ?>" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Cek Status</button>
            </form>
        </div>

        <?php if ($searched && $error): ?>
            <div class="alert alert-error"><?= h($error) ?></div>
        <?php endif; ?>

        <?php if ($order): ?>
            <?php
            $show_cancel   = true;
            $cancel_action = 'cek-pesanan.php';
            $cancel_hidden = ['no_telp_confirm' => $no_telp_input];
            $poll_query    = 'id=' . urlencode($order['id_order']) . '&no_telp=' . urlencode($no_telp_input);
            require __DIR__ . '/customer/includes/order-status-partial.php';
            ?>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/customer/includes/footer.php'; ?>
