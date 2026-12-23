<?php
require_once __DIR__ . '/customer/includes/init.php';
$page_title  = 'Cara Pesan';
$active_page = 'cara-pesan';
require __DIR__ . '/customer/includes/header.php';
?>

<section class="tight">
    <div class="wrap">
        <div class="section-head center">
            <span class="badge badge-toffee" style="margin-bottom:14px;">Panduan Pembeli</span>
            <h2>Cara Pesan di Sweet Lissa</h2>
            <p>Gampang, tanpa perlu bikin akun. Ikuti 5 langkah berikut.</p>
        </div>

        <div class="steps" style="max-width:680px;margin:0 auto;">
            <div class="step">
                <span class="step-num">01</span>
                <div><h3>Isi Data</h3><p>Nama dan nomor WhatsApp.</p></div>
            </div>
            <div class="step">
                <span class="step-num">02</span>
                <div><h3>Pilih Cookies</h3><p>Pilih varian dan jumlah favoritmu.</p></div>
            </div>
            <div class="step">
                <span class="step-num">03</span>
                <div><h3>Checkout</h3><p>Pilih pengambilan dan pembayaran.</p></div>
            </div>
            <div class="step">
                <span class="step-num">04</span>
                <div><h3>Tunggu Konfirmasi</h3><p>Pesananmu dikonfirmasi oleh Sweet Lissa.</p></div>
            </div>
            <div class="step">
                <span class="step-num">05</span>
                <div><h3>Pesanan Siap</h3><p>Pesanan diambil atau diantar sesuai pilihanmu.</p></div>
            </div>
        </div>

        <div class="info-strip">
            <div class="info-col">
                <div class="card ic-1">
                    <h4>🏠 Self Pickup</h4>
                    <p>Ambil langsung di lokasi Sweet Lissa, tanpa perlu isi alamat.</p>
                </div>
                <div class="card ic-3">
                    <h4>💳 Pembayaran</h4>
                    <p>QRIS (bayar sekarang atau saat pengambilan) atau tunai saat pengambilan.</p>
                </div>
                <div class="card ic-4">
                    <h4>📦 Cek Status</h4>
                    <p>Gunakan menu "Cek Pesanan" dengan Nomor Pesanan + nomor WhatsApp.</p>
                </div>
            </div>
            <div class="card info-tall ic-2">
                <h4>🚴 Diantar</h4>
                <p><?= h(delivery_area_text()) ?> <?= h(delivery_check_text()) ?></p>
            </div>
        </div>

        <div class="card" style="max-width:680px;margin:36px auto 0;text-align:center;">
            <p style="margin-bottom:14px;">Masih punya pertanyaan?</p>
            <a href="<?= h(whatsapp_link()) ?>" target="_blank" class="btn btn-primary btn-sm">Hubungi Sweet Lissa via WhatsApp</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/customer/includes/footer.php'; ?>
