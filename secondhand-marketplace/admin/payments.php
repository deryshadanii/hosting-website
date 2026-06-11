<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('admin');

$stmt = $pdo->query("
    SELECT 
        pay.*,
        t.transaction_code,
        t.total_amount,
        t.status AS transaction_status,
        p.name AS product_name,
        buyer.name AS buyer_name,
        seller.name AS seller_name
    FROM payments pay
    LEFT JOIN transactions t ON pay.transaction_id = t.id
    LEFT JOIN products p ON t.product_id = p.id
    LEFT JOIN users buyer ON t.buyer_id = buyer.id
    LEFT JOIN users seller ON t.seller_id = seller.id
    ORDER BY pay.created_at DESC
");

$payments = $stmt->fetchAll();

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Verifikasi Pembayaran</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Verifikasi Pembayaran</h1>
    <p>Kelola bukti pembayaran yang diupload oleh pembeli.</p>

    <?php if ($success) : ?>
      <div class="alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error) : ?>
      <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <p>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/dashboard.php">Kembali ke Dashboard</a>
    </p>

    <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Kode Transaksi</th>
          <th>Produk</th>
          <th>Pembeli</th>
          <th>Penjual</th>
          <th>Jumlah Transfer</th>
          <th>Total Transaksi</th>
          <th>Status Pembayaran</th>
          <th>Status Transaksi</th>
          <th>Tanggal Upload</th>
          <th>Aksi</th>
        </tr>
      </thead>

      <tbody>
        <?php if (count($payments) > 0) : ?>
          <?php foreach ($payments as $payment) : ?>
            <tr>
              <td><?= htmlspecialchars($payment['transaction_code']) ?></td>
              <td><?= htmlspecialchars($payment['product_name']) ?></td>
              <td><?= htmlspecialchars($payment['buyer_name']) ?></td>
              <td><?= htmlspecialchars($payment['seller_name']) ?></td>
              <td><?= rupiah($payment['amount']) ?></td>
              <td><?= rupiah($payment['total_amount']) ?></td>
              <td><span class="badge"><?= statusLabel($payment['status']) ?></span></td>
              <td><span class="badge"><?= statusLabel($payment['transaction_status']) ?></span></td>
              <td><?= formatTanggal($payment['created_at']) ?></td>
              <td>
                <a class="btn" href="<?= BASE_URL ?>/admin/payment_detail.php?id=<?= $payment['id'] ?>">
                  Detail
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else : ?>
          <tr>
            <td colspan="10">Belum ada pembayaran.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>