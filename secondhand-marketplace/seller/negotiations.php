<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('seller');

$sellerId = currentUserId();

$stmt = $pdo->prepare("
    SELECT 
        n.*,
        p.name AS product_name,
        p.price AS original_price,
        p.product_status,
        u.name AS buyer_name,
        u.email AS buyer_email,
        pi.image_path
    FROM negotiations n
    LEFT JOIN products p ON n.product_id = p.id
    LEFT JOIN users u ON n.buyer_id = u.id
    LEFT JOIN product_images pi ON pi.id = (
        SELECT id 
        FROM product_images 
        WHERE product_id = p.id 
        ORDER BY id ASC 
        LIMIT 1
    )
    WHERE n.seller_id = ?
    ORDER BY n.created_at DESC
");

$stmt->execute([$sellerId]);
$negotiations = $stmt->fetchAll();

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tawaran Nego</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Tawaran Nego</h1>
    <p>Kelola tawaran harga dari pembeli.</p>

    <?php if ($success) : ?>
      <div class="alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error) : ?>
      <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <p>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/seller/dashboard.php">Kembali ke Dashboard</a>
    </p>

    <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Foto</th>
          <th>Produk</th>
          <th>Pembeli</th>
          <th>Harga Awal</th>
          <th>Harga Tawaran</th>
          <th>Status Produk</th>
          <th>Status Nego</th>
          <th>Catatan Penjual</th>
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

              <td>
                <?= htmlspecialchars($nego['buyer_name']) ?><br>
                <small><?= htmlspecialchars($nego['buyer_email']) ?></small>
              </td>

              <td><?= rupiah($nego['original_price']) ?></td>
              <td><?= rupiah($nego['offered_price']) ?></td>
              <td><span class="badge"><?= statusLabel($nego['product_status']) ?></span></td>
              <td><span class="badge"><?= statusLabel($nego['status']) ?></span></td>
              <td><?= $nego['seller_note'] ? htmlspecialchars($nego['seller_note']) : '-' ?></td>
              <td><?= formatTanggal($nego['created_at']) ?></td>

              <td>
                <?php if ($nego['status'] === 'pending' && $nego['product_status'] === 'available') : ?>
                  <form action="<?= BASE_URL ?>/seller/negotiation_update.php" method="POST" style="margin-bottom:8px;">
                    <input type="hidden" name="id" value="<?= $nego['id'] ?>">
                    <input type="hidden" name="action" value="accepted">

                    <div class="form-group">
                      <input type="text" name="seller_note" placeholder="Catatan opsional">
                    </div>

                    <button type="submit">Terima</button>
                  </form>

                  <form action="<?= BASE_URL ?>/seller/negotiation_update.php" method="POST">
                    <input type="hidden" name="id" value="<?= $nego['id'] ?>">
                    <input type="hidden" name="action" value="rejected">

                    <div class="form-group">
                      <input type="text" name="seller_note" placeholder="Alasan ditolak opsional">
                    </div>

                    <button type="submit" class="btn-danger">Tolak</button>
                  </form>
                <?php else : ?>
                  <span class="badge">Tidak ada aksi</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else : ?>
          <tr>
            <td colspan="10">Belum ada tawaran nego.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>