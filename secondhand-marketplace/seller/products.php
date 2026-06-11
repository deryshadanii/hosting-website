<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('seller');

$sellerId = currentUserId();

$stmt = $pdo->prepare("
    SELECT 
        p.*,
        c.name AS category_name,
        pi.image_path
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN product_images pi ON pi.id = (
        SELECT id 
        FROM product_images 
        WHERE product_id = p.id 
        ORDER BY id ASC 
        LIMIT 1
    )
    WHERE p.seller_id = ?
    ORDER BY p.created_at DESC
");

$stmt->execute([$sellerId]);
$products = $stmt->fetchAll();

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Produk Saya</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Produk Saya</h1>
    <p>Kelola barang bekas yang kamu jual di marketplace.</p>

    <?php if ($success) : ?>
      <div class="alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error) : ?>
      <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <p>
      <a class="btn" href="<?= BASE_URL ?>/seller/product_create.php">+ Tambah Produk</a>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/seller/dashboard.php">Kembali ke Dashboard</a>
    </p>

    <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Foto</th>
          <th>Nama Produk</th>
          <th>Kategori</th>
          <th>Harga</th>
          <th>Kondisi</th>
          <th>Status</th>
          <th>Tanggal Upload</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($products) > 0) : ?>
          <?php foreach ($products as $product) : ?>
            <tr>
              <td>
                <?php if ($product['image_path']) : ?>
                  <img class="product-img" src="<?= BASE_URL . '/' . htmlspecialchars($product['image_path']) ?>" alt="Foto Produk">
                <?php else : ?>
                  Tidak ada foto
                <?php endif; ?>
              </td>
              <td>
                <strong><?= htmlspecialchars($product['name']) ?></strong><br>
                <small><?= htmlspecialchars(substr($product['description'], 0, 80)) ?>...</small>
              </td>
              <td><?= htmlspecialchars($product['category_name']) ?></td>
              <td><?= rupiah($product['price']) ?></td>
              <td><?= statusLabel($product['condition_status']) ?></td>
              <td><span class="badge"><?= statusLabel($product['product_status']) ?></span></td>
              <td><?= formatTanggal($product['created_at']) ?></td>
              <td>
                <a class="btn btn-warning" href="<?= BASE_URL ?>/seller/product_edit.php?id=<?= $product['id'] ?>">Edit</a>

                <?php if ($product['product_status'] !== 'inactive') : ?>
                  <form action="<?= BASE_URL ?>/seller/product_delete.php" method="POST" style="display:inline;" onsubmit="return confirm('Nonaktifkan produk ini?')">
                    <input type="hidden" name="id" value="<?= $product['id'] ?>">
                    <button type="submit" class="btn-danger">Nonaktifkan</button>
                  </form>
                <?php else : ?>
                  <span class="badge">Sudah nonaktif</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else : ?>
          <tr>
            <td colspan="8">Belum ada produk.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>