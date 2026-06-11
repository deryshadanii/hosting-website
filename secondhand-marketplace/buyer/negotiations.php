<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('buyer');

$buyerId = currentUserId();

$stmt = $pdo->prepare("
    SELECT 
        n.*,
        p.name AS product_name,
        p.price AS original_price,
        p.product_status,
        u.name AS seller_name,
        pi.image_path
    FROM negotiations n
    LEFT JOIN products p ON n.product_id = p.id
    LEFT JOIN users u ON n.seller_id = u.id
    LEFT JOIN product_images pi ON pi.id = (
        SELECT id 
        FROM product_images 
        WHERE product_id = p.id 
        ORDER BY id ASC 
        LIMIT 1
    )
    WHERE n.buyer_id = ?
    ORDER BY n.created_at DESC
");

$stmt->execute([$buyerId]);
$negotiations = $stmt->fetchAll();

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nego Saya</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Nego Saya</h1>
    <p>Daftar tawaran harga yang pernah kamu ajukan.</p>

    <?php if ($success) : ?>
      <div class="alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error) : ?>
      <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <p>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/buyer/dashboard.php">Kembali ke Dashboard</a>
      <a class="btn" href="<?= BASE_URL ?>/buyer/marketplace.php">Cari Produk Lagi</a>
    </p>

    <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Foto</th>
          <th>Produk</th>
          <th>Harga Awal</th>
          <th>Harga Tawaran</th>
          <th>Penjual</th>
          <th>Status Nego</th>
          <th>Status Produk</th>
          <th>Tanggal</th>
          <th>Aksi</th>
        </tr>
      </thead>

      <tbody>
        <?php if (count($negotiations) > 0) : ?>
          <?php foreach ($negotiations as $nego) : ?>
            <tr>
              <td>
                <?php if ($nego['image_path']) : ?>
                  <img class="product-img" src="<?= BASE_URL . '/' . htmlspecialchars($nego['image_path']) ?>" alt="Foto Produk">
                <?php else : ?>
                  Tidak ada foto
                <?php endif; ?>
              </td>

              <td><?= htmlspecialchars($nego['product_name']) ?></td>
              <td><?= rupiah($nego['original_price']) ?></td>
              <td><?= rupiah($nego['offered_price']) ?></td>
              <td><?= htmlspecialchars($nego['seller_name']) ?></td>
              <td><span class="badge"><?= statusLabel($nego['status']) ?></span></td>
              <td><span class="badge"><?= statusLabel($nego['product_status']) ?></span></td>
              <td><?= formatTanggal($nego['created_at']) ?></td>

              <td>
                <a class="btn btn-secondary" href="<?= BASE_URL ?>/buyer/product_detail.php?id=<?= $nego['product_id'] ?>">
                  Detail
                </a>

                <?php if ($nego['status'] === 'accepted' && $nego['product_status'] === 'available') : ?>
                  <a class="btn" href="<?= BASE_URL ?>/buyer/checkout.php?product_id=<?= $nego['product_id'] ?>&negotiation_id=<?= $nego['id'] ?>">
                    Checkout
                  </a>
                <?php elseif ($nego['status'] === 'accepted' && $nego['product_status'] !== 'available') : ?>
                  <span class="badge">Produk tidak tersedia</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else : ?>
          <tr>
            <td colspan="9">Belum ada data nego.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>