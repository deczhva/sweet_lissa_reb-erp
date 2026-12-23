<?php
require_once __DIR__ . '/customer/includes/init.php';
$page_title  = 'Menu';
$active_page = 'menu';

$categories = $pdo->query('SELECT * FROM categories ORDER BY nama_category')->fetchAll();

$filter_cat = $_GET['kategori'] ?? '';

$sql = "SELECT p.*, c.nama_category FROM products p
        LEFT JOIN categories c ON p.id_category = c.id_category
        WHERE p.is_active = 1";
$params = [];
if ($filter_cat !== '') {
    $sql .= ' AND p.id_category = ?';
    $params[] = $filter_cat;
}
$sql .= ' ORDER BY c.nama_category, p.nama_product';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

require __DIR__ . '/customer/includes/header.php';
?>

<section class="tight">
    <div class="wrap">
        <div class="section-head">
            <span class="badge badge-toffee" style="margin-bottom:14px;">13 Varian Cookies</span>
            <h2>Menu Sweet Lissa</h2>
            <p>Semua varian bisa dilihat tanpa perlu login. Untuk memesan, klik "Pesan Sekarang".</p>
        </div>

        <div class="filter-pills">
            <a href="menu.php" class="<?= $filter_cat === '' ? 'active' : '' ?>">Semua</a>
            <?php foreach ($categories as $cat): ?>
                <a href="menu.php?kategori=<?= urlencode($cat['id_category']) ?>"
                   class="<?= $filter_cat === $cat['id_category'] ? 'active' : '' ?>">
                    <?= h($cat['nama_category']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="product-grid">
            <?php foreach ($products as $p): ?>
                <div class="product-card">
                    <div class="product-photo">
                        <?php if ($p['foto']): ?>
                            <img src="assets/uploads/products/<?= h($p['foto']) ?>" alt="<?= h($p['nama_product']) ?>" style="width:100%;height:100%;object-fit:cover;">
                        <?php else: ?>🍪<?php endif; ?>
                    </div>
                    <div class="product-body">
                        <span class="product-cat"><?= h($p['nama_category'] ?? '') ?></span>
                        <span class="product-name"><?= h($p['nama_product']) ?></span>
                        <span class="product-desc">
                            <?= $p['deskripsi'] ? h($p['deskripsi']) : '<em style="color:var(--line);">Deskripsi menyusul</em>' ?>
                        </span>
                        <span class="product-price"><?= format_rupiah($p['harga']) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (!$products): ?>
                <div class="empty-state" style="grid-column:1/-1;">Belum ada produk pada kategori ini.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/customer/includes/footer.php'; ?>
