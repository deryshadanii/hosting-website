<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('buyer');

$productId = $_GET['product_id'] ?? '';

if ($productId === '') {
  header("Location: " . BASE_URL . "/buyer/marketplace.php");
  exit;
}

$stmt = $pdo->prepare("
    SELECT 
        p.*,
        c.name AS category_name,
        u.name AS seller_name,
        pi.image_path
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN users u ON p.seller_id = u.id
    LEFT JOIN product_images pi ON pi.id = (
        SELECT id 
        FROM product_images 
        WHERE product_id = p.id 
        ORDER BY id ASC 
        LIMIT 1
    )
    WHERE p.id = ?
      AND p.product_status = 'available'
    LIMIT 1
");

$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
  header("Location: " . BASE_URL . "/buyer/marketplace.php?error=" . urlencode("Produk tidak ditemukan atau tidak tersedia."));
  exit;
}

$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nego Harga</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Nego Harga</h1>
    <p>Ajukan harga tawaran untuk produk ini.</p>

    <?php if ($error) : ?>
      <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="product-detail">
      <div>
        <?php if ($product['image_path']) : ?>
          <img src="<?= BASE_URL . '/' . htmlspecialchars($product['image_path']) ?>" alt="Foto Produk">
        <?php else : ?>
          <div class="detail-box">Tidak ada foto produk.</div>
        <?php endif; ?>
      </div>

      <div class="detail-box">
        <h2><?= htmlspecialchars($product['name']) ?></h2>
        <p class="price"><?= rupiah($product['price']) ?></p>

        <p><strong>Kategori:</strong> <?= htmlspecialchars($product['category_name']) ?></p>
        <p><strong>Kondisi:</strong> <?= statusLabel($product['condition_status']) ?></p>
        <p><strong>Penjual:</strong> <?= htmlspecialchars($product['seller_name']) ?></p>

        <hr>

        <form action="<?= BASE_URL ?>/buyer/negotiation_store.php" method="POST">
          <input type="hidden" name="product_id" value="<?= $product['id'] ?>">

          <div class="form-group">
            <label>Harga Tawaran</label>
            <input
              type="number"
              name="offered_price"
              min="1"
              max="<?= (int) $product['price'] ?>"
              required>
            <small>Harga awal produk: <?= rupiah($product['price']) ?></small>
          </div>

          <button type="submit">Kirim Tawaran</button>
          <a class="btn btn-secondary" href="<?= BASE_URL ?>/buyer/product_detail.php?id=<?= $product['id'] ?>">Batal</a>
        </form>
      </div>
    </div>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>