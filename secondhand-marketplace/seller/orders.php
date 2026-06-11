<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('seller');

$sellerId = currentUserId();

$stmt = $pdo->prepare("
    SELECT 
        t.*,
        p.name AS product_name,
        p.product_status,
        buyer.name AS buyer_account_name,
        buyer.email AS buyer_email,
        pi.image_path,
        pay.status AS payment_status
    FROM transactions t
    LEFT JOIN products p ON t.product_id = p.id
    LEFT JOIN users buyer ON t.buyer_id = buyer.id
    LEFT JOIN product_images pi ON pi.id = (
        SELECT id
        FROM product_images
        WHERE product_id = p.id
        ORDER BY id ASC
        LIMIT 1
    )
    LEFT JOIN payments pay ON pay.id = (
        SELECT id
        FROM payments
        WHERE transaction_id = t.id
        ORDER BY id DESC
        LIMIT 1
    )
    WHERE t.seller_id = ?
    ORDER BY t.created_at DESC
");

$stmt->execute([$sellerId]);
$orders = $stmt->fetchAll();

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pesanan Masuk</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Pesanan Masuk</h1>
    <p>Daftar transaksi pembelian produk kamu.</p>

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
          <th>Kode Transaksi</th>
          <th>Produk</th>
          <th>Pembeli</th>
          <th>Total</th>
          <th>Pembayaran</th>
          <th>Status Transaksi</th>
          <th>Kurir</th>
          <th>Resi</th>
          <th>Tanggal</th>
          <th>Aksi</th>
        </tr>
      </thead>

      <tbody>
        <?php if (count($orders) > 0) : ?>
          <?php foreach ($orders as $order) : ?>
            <tr>
              <td>
                <?php if ($order['image_path']) : ?>
                  <img class="product-img" src="<?= BASE_URL . '/' . htmlspecialchars($order['image_path']) ?>" alt="Foto Produk">
                <?php else : ?>
                  Tidak ada foto
                <?php endif; ?>
              </td>

              <td><?= htmlspecialchars($order['transaction_code']) ?></td>

              <td>
                <strong><?= htmlspecialchars($order['product_name']) ?></strong><br>
                <small>Status produk: <?= statusLabel($order['product_status']) ?></small>
              </td>

              <td>
                <?= htmlspecialchars($order['buyer_account_name']) ?><br>
                <small><?= htmlspecialchars($order['buyer_email']) ?></small>
              </td>

              <td><?= rupiah($order['total_amount']) ?></td>

              <td>
                <span class="badge">
                  <?= $order['payment_status'] ? statusLabel($order['payment_status']) : 'Belum Ada' ?>
                </span>
              </td>

              <td>
                <span class="badge"><?= statusLabel($order['status']) ?></span>
              </td>

              <td><?= htmlspecialchars($order['courier'] ?? '-') ?></td>
              <td><?= $order['tracking_number'] ? htmlspecialchars($order['tracking_number']) : '-' ?></td>
              <td><?= formatTanggal($order['created_at']) ?></td>

              <td>
                <?php if ($order['status'] === 'escrow') : ?>
                  <a class="btn" href="<?= BASE_URL ?>/seller/input_resi.php?transaction_id=<?= $order['id'] ?>">
                    Input Resi
                  </a>
                <?php elseif ($order['status'] === 'pending_payment') : ?>
                  <span class="badge">Menunggu Pembayaran</span>
                <?php elseif ($order['status'] === 'waiting_verification') : ?>
                  <span class="badge">Menunggu Admin</span>
                <?php elseif ($order['status'] === 'payment_rejected') : ?>
                  <span class="badge">Pembayaran Ditolak</span>
                <?php elseif ($order['status'] === 'shipped') : ?>
                  <span class="badge">Sudah Dikirim</span>
                <?php elseif ($order['status'] === 'delivered') : ?>
                  <span class="badge">Barang Diterima</span>
                <?php elseif ($order['status'] === 'completed') : ?>
                  <span class="badge">Selesai</span>
                <?php else : ?>
                  <span class="badge">Tidak ada aksi</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else : ?>
          <tr>
            <td colspan="11">Belum ada pesanan masuk.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>