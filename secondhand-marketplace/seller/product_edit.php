<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('seller');

$sellerId = currentUserId();
$productId = $_GET['id'] ?? '';

if ($productId === '') {
  header("Location: " . BASE_URL . "/seller/products.php?error=" . urlencode("ID produk tidak ditemukan."));
  exit;
}

$stmt = $pdo->prepare("
    SELECT 
        p.*,
        pi.image_path
    FROM products p
    LEFT JOIN product_images pi ON pi.id = (
        SELECT id 
        FROM product_images 
        WHERE product_id = p.id 
        ORDER BY id ASC 
        LIMIT 1
    )
    WHERE p.id = ? AND p.seller_id = ?
    LIMIT 1
");

$stmt->execute([$productId, $sellerId]);
$product = $stmt->fetch();

if (!$product) {
  header("Location: " . BASE_URL . "/seller/products.php?error=" . urlencode("Produk tidak ditemukan atau bukan milik kamu."));
  exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Produk</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Edit Produk</h1>
    <p>Ubah data produk yang kamu jual.</p>

    <?php if ($error) : ?>
      <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($product['image_path']) : ?>
      <p>Foto saat ini:</p>
      <img class="product-img" src="<?= BASE_URL . '/' . htmlspecialchars($product['image_path']) ?>" alt="Foto Produk">
      <br><br>
    <?php endif; ?>

    <form action="<?= BASE_URL ?>/seller/product_update.php" method="POST" enctype="multipart/form-data">

      <input type="hidden" name="id" value="<?= $product['id'] ?>">

      <div class="form-group">
        <label>Nama Produk</label>
        <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" required>
      </div>

      <div class="form-group">
        <label>Kategori</label>
        <select name="category_id" required>
          <option value="">-- Pilih Kategori --</option>
          <?php foreach ($categories as $category) : ?>
            <option value="<?= $category['id'] ?>" <?= $category['id'] == $product['category_id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($category['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label>Harga</label>
        <input type="number" name="price" min="1" value="<?= htmlspecialchars($product['price']) ?>" required>
      </div>

      <div class="form-group">
        <label>Kondisi Barang</label>
        <select name="condition_status" required>
          <option value="new" <?= $product['condition_status'] === 'new' ? 'selected' : '' ?>>Baru</option>
          <option value="like_new" <?= $product['condition_status'] === 'like_new' ? 'selected' : '' ?>>Seperti Baru</option>
          <option value="good" <?= $product['condition_status'] === 'good' ? 'selected' : '' ?>>Baik</option>
          <option value="fair" <?= $product['condition_status'] === 'fair' ? 'selected' : '' ?>>Cukup</option>
          <option value="damaged" <?= $product['condition_status'] === 'damaged' ? 'selected' : '' ?>>Rusak</option>
        </select>
      </div>

      <div class="form-group">
        <label>Status Produk</label>
        <select name="product_status" required>
          <option value="available" <?= $product['product_status'] === 'available' ? 'selected' : '' ?>>Tersedia</option>
          <option value="inactive" <?= $product['product_status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
        <small>Status reserved dan sold nanti diubah otomatis oleh sistem transaksi.</small>
      </div>

      <div class="form-group">
        <label>Deskripsi</label>
        <textarea name="description" rows="6" required><?= htmlspecialchars($product['description']) ?></textarea>
      </div>

      <div class="form-group">
        <label>Ganti Foto Produk</label>
        <input type="file" name="product_image" accept="image/*">
        <small>Kosongkan jika tidak ingin mengganti foto.</small>
      </div>

      <button type="submit">Update Produk</button>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/seller/products.php">Batal</a>
    </form>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>