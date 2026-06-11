<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('admin');

$keyword = trim($_GET['keyword'] ?? '');
$status = $_GET['status'] ?? '';
$categoryId = $_GET['category_id'] ?? '';

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

$sql = "
    SELECT 
        p.*,
        c.name AS category_name,
        seller.name AS seller_name,
        seller.email AS seller_email,
        pi.image_path
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN users seller ON p.seller_id = seller.id
    LEFT JOIN product_images pi ON pi.id = (
        SELECT id
        FROM product_images
        WHERE product_id = p.id
        ORDER BY id ASC
        LIMIT 1
    )
    WHERE 1=1
";

$params = [];

if ($keyword !== '') {
  $sql .= " AND (p.name LIKE ? OR p.description LIKE ? OR seller.name LIKE ?)";
  $params[] = "%{$keyword}%";
  $params[] = "%{$keyword}%";
  $params[] = "%{$keyword}%";
}

if ($status !== '') {
  $sql .= " AND p.product_status = ?";
  $params[] = $status;
}

if ($categoryId !== '') {
  $sql .= " AND p.category_id = ?";
  $params[] = $categoryId;
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Produk</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Kelola Produk</h1>
    <p>Admin dapat memantau dan menonaktifkan produk yang bermasalah.</p>

    <?php if ($success) : ?>
      <div class="alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error) : ?>
      <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <p>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/dashboard.php">Kembali ke Dashboard</a>
    </p>

    <div class="search-box">
      <form method="GET" action="">
        <input
          type="text"
          name="keyword"
          placeholder="Cari produk atau penjual..."
          value="<?= htmlspecialchars($keyword) ?>">

        <select name="category_id">
          <option value="">Semua Kategori</option>
          <?php foreach ($categories as $category) : ?>
            <option value="<?= $category['id'] ?>" <?= $categoryId == $category['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($category['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <select name="status">
          <option value="">Semua Status</option>
          <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Available</option>
          <option value="reserved" <?= $status === 'reserved' ? 'selected' : '' ?>>Reserved</option>
          <option value="sold" <?= $status === 'sold' ? 'selected' : '' ?>>Sold</option>
          <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>

        <button type="submit">Filter</button>
        <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/products.php">Reset</a>
      </form>
    </div>

    <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Foto</th>
          <th>Produk</th>
          <th>Penjual</th>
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

              <td>
                <?= htmlspecialchars($product['seller_name']) ?><br>
                <small><?= htmlspecialchars($product['seller_email']) ?></small>
              </td>

              <td><?= htmlspecialchars($product['category_name']) ?></td>
              <td><?= rupiah($product['price']) ?></td>
              <td><?= statusLabel($product['condition_status']) ?></td>
              <td><span class="badge"><?= statusLabel($product['product_status']) ?></span></td>
              <td><?= formatTanggal($product['created_at']) ?></td>

              <td>
                <?php if ($product['product_status'] === 'available') : ?>
                  <form action="<?= BASE_URL ?>/admin/product_status.php" method="POST" onsubmit="return confirm('Nonaktifkan produk ini?')">
                    <input type="hidden" name="id" value="<?= $product['id'] ?>">
                    <input type="hidden" name="status" value="inactive">
                    <button type="submit" class="btn-danger">Nonaktifkan</button>
                  </form>
                <?php elseif ($product['product_status'] === 'inactive') : ?>
                  <form action="<?= BASE_URL ?>/admin/product_status.php" method="POST" onsubmit="return confirm('Aktifkan produk ini?')">
                    <input type="hidden" name="id" value="<?= $product['id'] ?>">
                    <input type="hidden" name="status" value="available">
                    <button type="submit">Aktifkan</button>
                  </form>
                <?php else : ?>
                  <span class="badge">Terkunci transaksi</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else : ?>
          <tr>
            <td colspan="9">Data produk tidak ditemukan.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>