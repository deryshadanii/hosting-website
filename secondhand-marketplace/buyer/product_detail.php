<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('buyer');

$productId = $_GET['id'] ?? '';

if ($productId === '') {
  header("Location: " . BASE_URL . "/buyer/marketplace.php");
  exit;
}

$stmt = $pdo->prepare("
    SELECT 
        p.*,
        c.name AS category_name,
        u.name AS seller_name,
        u.phone AS seller_phone,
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
  header("Location: " . BASE_URL . "/buyer/marketplace.php");
  exit;
}

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($product['name']) ?> - LoopMarket</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

  <div class="container">
    <div class="detail-top">
      <a class="back-link" href="<?= BASE_URL ?>/buyer/marketplace.php">← Kembali ke Marketplace</a>
    </div>

    <?php if ($success) : ?>
      <div class="alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error) : ?>
      <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <section class="product-detail-modern">
      <div class="detail-gallery">
        <?php if (!empty($product['image_path'])) : ?>
          <img src="<?= BASE_URL . '/' . htmlspecialchars($product['image_path']) ?>" alt="Foto Produk">
        <?php else : ?>
          <img src="<?= BASE_URL ?>/public/assets/img/no-image.png" alt="Tidak ada foto produk">
        <?php endif; ?>
      </div>

      <div class="detail-info">
        <div class="detail-badges">
          <span class="badge-yellow"><?= statusLabel($product['condition_status']) ?></span>
          <span class="badge-green"><?= htmlspecialchars($product['category_name'] ?? 'Tanpa kategori') ?></span>
        </div>

        <h1><?= htmlspecialchars($product['name']) ?></h1>
        <p class="detail-price"><?= rupiah($product['price']) ?></p>

        <div class="seller-box">
          <div class="seller-avatar"><?= strtoupper(substr($product['seller_name'] ?? 'S', 0, 1)) ?></div>
          <div>
            <span>Penjual</span>
            <strong><?= htmlspecialchars($product['seller_name'] ?? 'Tidak diketahui') ?></strong>
          </div>
        </div>

        <div class="detail-section">
          <h3>Deskripsi Produk</h3>
          <p><?= nl2br(htmlspecialchars($product['description'])) ?></p>
        </div>

        <div class="detail-action-grid">
          <div class="action-card negotiate-card">
            <h3>Ajukan Negosiasi</h3>
            <p>Tawar harga produk ini sesuai kesepakatan dengan penjual.</p>
            <a class="btn btn-warning full-btn" href="<?= BASE_URL ?>/buyer/negotiation_create.php?product_id=<?= $product['id'] ?>">Nego Harga</a>
          </div>

          <div class="action-card checkout-card">
            <h3>Beli Sekarang</h3>
            <p>Lanjutkan pembelian dengan sistem pembayaran dan rekber.</p>
            <a class="btn full-btn" href="<?= BASE_URL ?>/buyer/checkout.php?product_id=<?= $product['id'] ?>">Checkout Produk</a>
          </div>
        </div>
      </div>
    </section>
  </div>

  <?php include '../partials/footer.php'; ?>
</body>

</html>