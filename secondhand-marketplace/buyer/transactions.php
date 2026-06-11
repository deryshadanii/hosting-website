<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('buyer');

$buyerId = currentUserId();

$stmt = $pdo->prepare("
    SELECT 
        t.*,
        p.name AS product_name,
        pi.image_path,
        u.name AS seller_name
    FROM transactions t
    LEFT JOIN products p ON t.product_id = p.id
    LEFT JOIN users u ON t.seller_id = u.id
    LEFT JOIN product_images pi ON pi.id = (
        SELECT id
        FROM product_images
        WHERE product_id = p.id
        ORDER BY id ASC
        LIMIT 1
    )
    WHERE t.buyer_id = ?
    ORDER BY t.created_at DESC
");

$stmt->execute([$buyerId]);
$transactions = $stmt->fetchAll();

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Transaksi Saya</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Transaksi Saya</h1>
    <p>Daftar transaksi pembelian yang sudah kamu buat.</p>

    <?php if ($success) : ?>
      <div class="alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error) : ?>
      <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <p>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/buyer/dashboard.php">Kembali ke Dashboard</a>
      <a class="btn" href="<?= BASE_URL ?>/buyer/marketplace.php">Belanja Lagi</a>
    </p>

    <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Foto</th>
          <th>Kode Transaksi</th>
          <th>Produk</th>
          <th>Penjual</th>
          <th>Total</th>
          <th>Kurir</th>
          <th>Status</th>
          <th>Tanggal</th>
          <th>Aksi</th>
        </tr>
      </thead>

      <tbody>
        <?php if (count($transactions) > 0) : ?>
          <?php foreach ($transactions as $transaction) : ?>
            <tr>
              <td>
                <?php if ($transaction['image_path']) : ?>
                  <img class="product-img" src="<?= BASE_URL . '/' . htmlspecialchars($transaction['image_path']) ?>" alt="Foto Produk">
                <?php else : ?>
                  Tidak ada foto
                <?php endif; ?>
              </td>

              <td><?= htmlspecialchars($transaction['transaction_code']) ?></td>
              <td><?= htmlspecialchars($transaction['product_name']) ?></td>
              <td><?= htmlspecialchars($transaction['seller_name']) ?></td>
              <td><?= rupiah($transaction['total_amount']) ?></td>
              <td><?= htmlspecialchars($transaction['courier'] ?? '-') ?></td>
              <td><span class="badge"><?= statusLabel($transaction['status']) ?></span></td>
              <td><?= formatTanggal($transaction['created_at']) ?></td>
              <td>
                <a class="btn" href="<?= BASE_URL ?>/buyer/transaction_detail.php?id=<?= $transaction['id'] ?>">
                  Detail
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else : ?>
          <tr>
            <td colspan="9">Belum ada transaksi.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>