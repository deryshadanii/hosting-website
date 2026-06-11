<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';

requireRole('seller');

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tambah Produk</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Tambah Produk</h1>
    <p>Masukkan data barang bekas yang ingin dijual.</p>

    <?php if ($error) : ?>
      <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="<?= BASE_URL ?>/seller/product_store.php" method="POST" enctype="multipart/form-data">

      <div class="form-group">
        <label>Nama Produk</label>
        <input type="text" name="name" required>
      </div>

      <div class="form-group">
        <label>Kategori</label>
        <select name="category_id" required>
          <option value="">-- Pilih Kategori --</option>
          <?php foreach ($categories as $category) : ?>
            <option value="<?= $category['id'] ?>">
              <?= htmlspecialchars($category['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label>Harga</label>
        <input type="number" name="price" min="1" required>
      </div>

      <div class="form-group">
        <label>Kondisi Barang</label>
        <select name="condition_status" required>
          <option value="new">Baru</option>
          <option value="like_new">Seperti Baru</option>
          <option value="good" selected>Baik</option>
          <option value="fair">Cukup</option>
          <option value="damaged">Rusak</option>
        </select>
      </div>

      <div class="form-group">
        <label>Deskripsi</label>
        <textarea name="description" rows="6" required></textarea>
      </div>

      <div class="form-group">
        <label>Foto Produk</label>
        <input type="file" name="product_image" accept="image/*" required>
        <small>Format: JPG, JPEG, PNG, WEBP. Maksimal 2 MB.</small>
      </div>

      <button type="submit">Simpan Produk</button>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/seller/products.php">Batal</a>
    </form>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>