<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_login();

$page_title  = 'Kelola Kategori';
$active_menu = 'categories';

$success = '';
$error   = '';

// Tambah / Edit (form yang sama; dibedakan lewat id_category kosong atau tidak)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'simpan') {
    $id        = trim($_POST['id_category'] ?? '');
    $nama      = trim($_POST['nama_category'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($nama === '') {
        $error = 'Nama kategori wajib diisi.';
    } elseif ($id === '') {
        $new_id = generate_next_id($pdo, 'categories', 'id_category', 'CAT');
        $stmt = $pdo->prepare('INSERT INTO categories (id_category, nama_category, deskripsi) VALUES (?, ?, ?)');
        $stmt->execute([$new_id, $nama, $deskripsi !== '' ? $deskripsi : null]);
        $success = 'Kategori berhasil ditambahkan.';
    } else {
        $stmt = $pdo->prepare('UPDATE categories SET nama_category = ?, deskripsi = ? WHERE id_category = ?');
        $stmt->execute([$nama, $deskripsi !== '' ? $deskripsi : null, $id]);
        $success = 'Kategori berhasil diperbarui.';
    }
}

// Hapus
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'hapus') {
    $id = $_POST['id_category'] ?? '';

    $check = $pdo->prepare('SELECT COUNT(*) FROM products WHERE id_category = ?');
    $check->execute([$id]);

    if ($check->fetchColumn() > 0) {
        $error = 'Kategori tidak bisa dihapus karena masih digunakan oleh produk.';
    } else {
        $stmt = $pdo->prepare('DELETE FROM categories WHERE id_category = ?');
        $stmt->execute([$id]);
        $success = 'Kategori berhasil dihapus.';
    }
}

// Data untuk form edit (jika ?edit=ID)
$editing = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id_category = ?');
    $stmt->execute([$_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY id_category')->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<?php if ($success): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

<div class="card">
    <h2><?= $editing ? 'Edit Kategori' : 'Tambah Kategori' ?></h2>
    <form method="POST" class="stacked-form">
        <input type="hidden" name="action" value="simpan">
        <input type="hidden" name="id_category" value="<?= h($editing['id_category'] ?? '') ?>">

        <label>Nama Kategori</label>
        <input type="text" name="nama_category" value="<?= h($editing['nama_category'] ?? '') ?>" required>

        <label>Deskripsi (opsional)</label>
        <input type="text" name="deskripsi" value="<?= h($editing['deskripsi'] ?? '') ?>">

        <div class="form-actions">
            <button type="submit"><?= $editing ? 'Simpan Perubahan' : 'Tambah' ?></button>
            <?php if ($editing): ?><a href="categories.php" class="btn-secondary">Batal</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h2>Daftar Kategori</h2>
    <table class="data-table">
        <thead>
            <tr><th>ID</th><th>Nama</th><th>Deskripsi</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php foreach ($categories as $cat): ?>
            <tr>
                <td><?= h($cat['id_category']) ?></td>
                <td><?= h($cat['nama_category']) ?></td>
                <td><?= h($cat['deskripsi'] ?? '-') ?></td>
                <td class="actions">
                    <a href="categories.php?edit=<?= urlencode($cat['id_category']) ?>" class="btn-small">Edit</a>
                    <form method="POST" class="inline" onsubmit="return confirm('Hapus kategori ini?');">
                        <input type="hidden" name="action" value="hapus">
                        <input type="hidden" name="id_category" value="<?= h($cat['id_category']) ?>">
                        <button type="submit" class="btn-small btn-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$categories): ?>
            <tr><td colspan="4" class="empty-row">Belum ada kategori.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
