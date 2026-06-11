<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('buyer');

$keyword = trim($_GET['keyword'] ?? '');
$categoryId = $_GET['category_id'] ?? '';

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

$sql = "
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
    WHERE p.product_status = 'available'
";

$params = [];

if ($keyword !== '') {
  $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
  $params[] = "%{$keyword}%";
  $params[] = "%{$keyword}%";
}

if ($categoryId !== '') {
  $sql .= " AND p.category_id = ?";
  $params[] = $categoryId;
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Marketplace - LoopMarket</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

  <div class="container">
    <section class="marketplace-hero">
      <div>
        <span class="hero-eyebrow">Marketplace Barang Bekas Terpercaya</span>
        <h1>Temukan barang bekas berkualitas di LoopMarket.</h1>
        <p>Jual beli barang bekas jadi lebih mudah, aman, dan nyaman dengan fitur negosiasi, pembayaran, dan rekber dalam satu platform.</p>
        <div class="hero-actions">
          <a href="#product-list" class="btn hero-primary">Lihat Produk</a>
          <a href="<?= BASE_URL ?>/buyer/transactions.php" class="btn hero-secondary">Transaksi Saya</a>
        </div>
      </div>

      <div class="hero-logo-card">
        <img src="<?= BASE_URL ?>/public/assets/img/logo.png" alt="LoopMarket Logo">
        <h3>LoopMarket</h3>
        <p>Reuse. Resell. Relove.</p>
        <div class="hero-stats">
          <div>
            <strong><?= count($products) ?></strong>
            <span>Produk</span>
          </div>
          <div>
            <strong><?= count($categories) ?></strong>
            <span>Kategori</span>
          </div>
        </div>
      </div>
    </section>

    <div class="marketplace-filter">
      <div class="filter-header">
        <h2>Cari Barang Bekas Pilihanmu</h2>
        <p>Gunakan pencarian dan kategori untuk menemukan produk yang kamu butuhkan.</p>
      </div>

      <form method="GET" action="" class="filter-form">
        <div class="filter-input">
          <label>Nama Produk</label>
          <input type="text" name="keyword" placeholder="Contoh: laptop, sepatu, kamera..." value="<?= htmlspecialchars($keyword) ?>">
        </div>

        <div class="filter-input">
          <label>Kategori</label>
          <select name="category_id">
            <option value="">Semua Kategori</option>
            <?php foreach ($categories as $category) : ?>
              <option value="<?= $category['id'] ?>" <?= $categoryId == $category['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($category['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-action">
          <button type="submit">Cari Produk</button>
          <a class="btn btn-secondary" href="<?= BASE_URL ?>/buyer/marketplace.php">Reset</a>
        </div>
      </form>
    </div>

    <?php if (count($products) > 0) : ?>
      <div class="marketplace-result-head" id="product-list">
        <div>
          <h2>Produk Tersedia</h2>
          <p><?= count($products) ?> produk ditemukan di LoopMarket.</p>
        </div>
      </div>

      <div class="product-grid">
        <?php foreach ($products as $product) : ?>
          <?php
          $description = strip_tags($product['description'] ?? '');
          $shortDescription = strlen($description) > 85 ? substr($description, 0, 85) . '...' : $description;
          ?>
          <div class="product-card">
            <div class="product-media">
              <?php if (!empty($product['image_path'])) : ?>
                <img src="<?= BASE_URL . '/' . htmlspecialchars($product['image_path']) ?>" alt="Foto Produk">
              <?php else : ?>
                <img src="<?= BASE_URL ?>/public/assets/img/no-image.png" alt="Tidak ada foto">
              <?php endif; ?>
              <span class="product-badge"><?= statusLabel($product['condition_status']) ?></span>
            </div>

            <div class="product-card-body">
              <p class="product-category"><?= htmlspecialchars($product['category_name'] ?? 'Tanpa kategori') ?></p>
              <h3 class="product-title"><?= htmlspecialchars($product['name']) ?></h3>
              <p class="product-desc"><?= htmlspecialchars($shortDescription) ?></p>
              <p class="price"><?= rupiah($product['price']) ?></p>
              <div class="product-meta">
                <span>Penjual</span>
                <strong><?= htmlspecialchars($product['seller_name'] ?? 'Tidak diketahui') ?></strong>
              </div>
              <a class="btn product-action" href="<?= BASE_URL ?>/buyer/product_detail.php?id=<?= $product['id'] ?>">Lihat Detail</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else : ?>
      <div class="empty-state">
        <h2>Produk belum tersedia</h2>
        <p>Belum ada produk yang sesuai dengan pencarian kamu.</p>
        <a class="btn" href="<?= BASE_URL ?>/buyer/marketplace.php">Lihat Semua Produk</a>
      </div>
    <?php endif; ?>
  </div>

  <?php include '../partials/footer.php'; ?>
</body>

</html>
