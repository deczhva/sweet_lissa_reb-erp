<?php
require_once __DIR__ . '/customer/includes/init.php';
$page_title  = 'FAQ';
$active_page = 'faq';
require __DIR__ . '/customer/includes/header.php';
?>

<section class="tight">
    <div class="wrap">
        <div class="section-head center">
            <span class="badge badge-rose" style="margin-bottom:14px;">FAQ</span>
            <h2>Pertanyaan yang Sering Ditanyakan</h2>
            <p>Sudah dijelaskan lebih lengkap di halaman Cara Pesan — di sini cuma yang beda.</p>
        </div>

        <div class="faq-list" style="max-width:680px;margin:0 auto;">
            <details class="faq-item" open>
                <summary>Apakah harus membuat akun untuk memesan?</summary>
                <p>Tidak. Customer cukup mengisi nama dan nomor WhatsApp sebelum melakukan pemesanan.</p>
            </details>
            <details class="faq-item">
                <summary>Apakah pengantaran tersedia untuk semua alamat?</summary>
                <p><?= h(delivery_area_text()) ?> <?= h(delivery_check_text()) ?></p>
            </details>
            <details class="faq-item">
                <summary>Apakah bisa membatalkan pesanan?</summary>
                <p>Pesanan bisa dibatalkan sendiri selama status masih Menunggu Konfirmasi dan belum dibayar. Jika sudah dibayar, hubungi Sweet Lissa lewat WhatsApp.</p>
            </details>
            <details class="faq-item">
                <summary>Sudah bayar QRIS, apa yang harus dilakukan?</summary>
                <p>Tekan tombol "Saya sudah bayar" di halaman pesananmu. Sweet Lissa akan memeriksa pembayaranmu, dan status di halaman itu berubah otomatis menjadi "Pembayaran diterima".</p>
            </details>
            <details class="faq-item">
                <summary>Kenapa pesananku dibatalkan otomatis?</summary>
                <p>Pesanan QRIS "Bayar Sekarang" dibatalkan otomatis jika dalam <?= (int) QRIS_PAY_WINDOW_MINUTES ?> menit sejak dibuat kamu belum menekan "Saya sudah bayar". Setelah tombol itu ditekan, pesananmu tidak dibatalkan otomatis dan menunggu Sweet Lissa memeriksa pembayaranmu. Pesanan dengan pembayaran saat serah terima (QRIS atau tunai) tidak punya batas waktu pembayaran. Kalau pesananmu dibatalkan, kamu bisa langsung membuat pesanan baru.</p>
            </details>
            <details class="faq-item">
                <summary>Bagaimana jika masih membutuhkan informasi lebih lanjut?</summary>
                <p>Hubungi Sweet Lissa melalui WhatsApp — kami siap bantu jawab pertanyaanmu.</p>
            </details>
        </div>

        <div class="card" style="max-width:680px;margin:32px auto 0;text-align:center;">
            <a href="<?= h(whatsapp_link()) ?>" target="_blank" class="btn btn-primary btn-sm">Chat WhatsApp Sweet Lissa</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/customer/includes/footer.php'; ?>
