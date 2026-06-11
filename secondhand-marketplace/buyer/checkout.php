<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('buyer');

$buyerId = currentUserId();

$productId = $_GET['product_id'] ?? '';
$negotiationId = $_GET['negotiation_id'] ?? null;

if ($productId === '') {
  header("Location: " . BASE_URL . "/buyer/marketplace.php");
  exit;
}

try {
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
    header("Location: " . BASE_URL . "/buyer/marketplace.php?error=" . urlencode("Produk tidak tersedia."));
    exit;
  }

  if ($buyerId == $product['seller_id']) {
    header("Location: " . BASE_URL . "/buyer/product_detail.php?id=" . urlencode($productId) . "&error=" . urlencode("Kamu tidak bisa membeli produk sendiri."));
    exit;
  }

  $finalPrice = $product['price'];
  $negotiation = null;

  if ($negotiationId) {
    $negoStmt = $pdo->prepare("
            SELECT *
            FROM negotiations
            WHERE id = ?
              AND product_id = ?
              AND buyer_id = ?
              AND status = 'accepted'
            LIMIT 1
        ");

    $negoStmt->execute([
      $negotiationId,
      $productId,
      $buyerId
    ]);

    $negotiation = $negoStmt->fetch();

    if (!$negotiation) {
      header("Location: " . BASE_URL . "/buyer/negotiations.php?error=" . urlencode("Data nego tidak valid atau belum diterima."));
      exit;
    }

    $finalPrice = $negotiation['offered_price'];
  }

  $couriers = [
    'JNE' => 15000,
    'J&T' => 14000,
    'SiCepat' => 13000,
    'Anteraja' => 12000
  ];

  $error = $_GET['error'] ?? '';
} catch (PDOException $e) {
  die("Terjadi kesalahan: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Checkout</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Checkout</h1>
    <p>Lengkapi data pengiriman sebelum melakukan pembayaran.</p>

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

        <p>
          <strong>Kategori:</strong>
          <?= htmlspecialchars($product['category_name']) ?>
        </p>

        <p>
          <strong>Kondisi:</strong>
          <?= statusLabel($product['condition_status']) ?>
        </p>

        <p>
          <strong>Penjual:</strong>
          <?= htmlspecialchars($product['seller_name']) ?>
        </p>

        <p>
          <strong>Harga Awal:</strong>
          <?= rupiah($product['price']) ?>
        </p>

        <?php if ($negotiation) : ?>
          <p>
            <strong>Harga Hasil Nego:</strong>
            <span class="price"><?= rupiah($finalPrice) ?></span>
          </p>
        <?php else : ?>
          <p>
            <strong>Harga Barang:</strong>
            <span class="price"><?= rupiah($finalPrice) ?></span>
          </p>
        <?php endif; ?>

        <hr>

        <form action="<?= BASE_URL ?>/buyer/checkout_store.php" method="POST">
          <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
          <input type="hidden" name="negotiation_id" value="<?= htmlspecialchars($negotiationId ?? '') ?>">

          <div class="form-group">
            <label>Nama Penerima</label>
            <input type="text" name="buyer_name" value="<?= htmlspecialchars(currentUserName()) ?>" required>
          </div>

          <div class="form-group">
            <label>No. HP Penerima</label>
            <input type="text" name="buyer_phone" required>
          </div>

          <div class="form-group">
            <label>Alamat Lengkap</label>
            <textarea name="buyer_address" rows="5" required></textarea>
          </div>

          <div class="form-group">
            <label>Pilih Kurir</label>
            <select name="courier" required>
              <option value="">-- Pilih Kurir --</option>
              <?php foreach ($couriers as $courierName => $shippingCost) : ?>
                <option value="<?= htmlspecialchars($courierName) ?>">
                  <?= htmlspecialchars($courierName) ?> - <?= rupiah($shippingCost) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <p>
            <strong>Catatan:</strong> Setelah checkout, produk akan dikunci sementara dan tidak tampil lagi di marketplace.
          </p>

          <button type="submit">Buat Transaksi</button>
          <a class="btn btn-secondary" href="<?= BASE_URL ?>/buyer/product_detail.php?id=<?= $product['id'] ?>">Batal</a>
        </form>
      </div>
    </div>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>