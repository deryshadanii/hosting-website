<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('admin');

$paymentId = $_GET['id'] ?? '';

if ($paymentId === '') {
  header("Location: " . BASE_URL . "/admin/payments.php");
  exit;
}

$stmt = $pdo->prepare("
    SELECT 
        pay.*,
        t.transaction_code,
        t.final_price,
        t.shipping_cost,
        t.total_amount,
        t.status AS transaction_status,
        t.buyer_name AS receiver_name,
        t.buyer_phone AS receiver_phone,
        t.buyer_address,
        t.courier,
        p.name AS product_name,
        buyer.name AS buyer_account_name,
        buyer.email AS buyer_email,
        seller.name AS seller_name,
        seller.email AS seller_email
    FROM payments pay
    LEFT JOIN transactions t ON pay.transaction_id = t.id
    LEFT JOIN products p ON t.product_id = p.id
    LEFT JOIN users buyer ON t.buyer_id = buyer.id
    LEFT JOIN users seller ON t.seller_id = seller.id
    WHERE pay.id = ?
    LIMIT 1
");

$stmt->execute([$paymentId]);
$payment = $stmt->fetch();

if (!$payment) {
  header("Location: " . BASE_URL . "/admin/payments.php?error=" . urlencode("Data pembayaran tidak ditemukan."));
  exit;
}

$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Detail Pembayaran</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Detail Pembayaran</h1>

    <?php if ($error) : ?>
      <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <p>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/payments.php">Kembali ke Daftar Pembayaran</a>
    </p>

    <div class="product-detail">
      <div class="detail-box">
        <h3>Bukti Pembayaran</h3>

        <?php if ($payment['proof_image']) : ?>
          <img class="payment-proof" src="<?= BASE_URL . '/' . htmlspecialchars($payment['proof_image']) ?>" alt="Bukti Pembayaran">
        <?php else : ?>
          <p>Tidak ada bukti pembayaran.</p>
        <?php endif; ?>
      </div>

      <div class="detail-box">
        <h2><?= htmlspecialchars($payment['product_name']) ?></h2>

        <p>
          <strong>Kode Transaksi:</strong>
          <?= htmlspecialchars($payment['transaction_code']) ?>
        </p>

        <p>
          <strong>Status Pembayaran:</strong>
          <span class="badge"><?= statusLabel($payment['status']) ?></span>
        </p>

        <p>
          <strong>Status Transaksi:</strong>
          <span class="badge"><?= statusLabel($payment['transaction_status']) ?></span>
        </p>

        <hr>

        <h3>Data Pembayaran</h3>

        <p>
          <strong>Metode:</strong>
          <?= htmlspecialchars($payment['payment_method']) ?>
        </p>

        <p>
          <strong>Bank/E-Wallet Pengirim:</strong>
          <?= $payment['sender_bank'] ? htmlspecialchars($payment['sender_bank']) : '-' ?>
        </p>

        <p>
          <strong>Nama Pengirim:</strong>
          <?= htmlspecialchars($payment['sender_name']) ?>
        </p>

        <p>
          <strong>Jumlah Transfer:</strong>
          <?= rupiah($payment['amount']) ?>
        </p>

        <p>
          <strong>Total Seharusnya:</strong>
          <?= rupiah($payment['total_amount']) ?>
        </p>

        <hr>

        <h3>Rincian Transaksi</h3>

        <p><strong>Harga Barang:</strong> <?= rupiah($payment['final_price']) ?></p>
        <p><strong>Ongkir:</strong> <?= rupiah($payment['shipping_cost']) ?></p>
        <p class="price">Total: <?= rupiah($payment['total_amount']) ?></p>

        <hr>

        <h3>Data Pembeli dan Penjual</h3>

        <p>
          <strong>Akun Pembeli:</strong>
          <?= htmlspecialchars($payment['buyer_account_name']) ?> —
          <?= htmlspecialchars($payment['buyer_email']) ?>
        </p>

        <p>
          <strong>Penjual:</strong>
          <?= htmlspecialchars($payment['seller_name']) ?> —
          <?= htmlspecialchars($payment['seller_email']) ?>
        </p>

        <p>
          <strong>Penerima:</strong>
          <?= htmlspecialchars($payment['receiver_name']) ?>
        </p>

        <p>
          <strong>No. HP Penerima:</strong>
          <?= htmlspecialchars($payment['receiver_phone']) ?>
        </p>

        <p>
          <strong>Alamat:</strong><br>
          <?= nl2br(htmlspecialchars($payment['buyer_address'])) ?>
        </p>

        <hr>

        <?php if ($payment['status'] === 'pending') : ?>
          <h3>Verifikasi Admin</h3>

          <form action="<?= BASE_URL ?>/admin/payment_verify.php" method="POST" style="margin-bottom: 12px;">
            <input type="hidden" name="payment_id" value="<?= $payment['id'] ?>">
            <input type="hidden" name="action" value="verified">

            <div class="form-group">
              <label>Catatan Admin</label>
              <textarea name="admin_note" rows="3">Pembayaran valid dan dana masuk rekber.</textarea>
            </div>

            <button type="submit">Verifikasi Pembayaran</button>
          </form>

          <form action="<?= BASE_URL ?>/admin/payment_verify.php" method="POST">
            <input type="hidden" name="payment_id" value="<?= $payment['id'] ?>">
            <input type="hidden" name="action" value="rejected">

            <div class="form-group">
              <label>Alasan Penolakan</label>
              <textarea name="admin_note" rows="3" placeholder="Contoh: Bukti pembayaran tidak jelas atau nominal tidak sesuai."></textarea>
            </div>

            <button type="submit" class="btn-danger">Tolak Pembayaran</button>
          </form>
        <?php else : ?>
          <h3>Catatan Admin</h3>
          <p><?= $payment['admin_note'] ? nl2br(htmlspecialchars($payment['admin_note'])) : '-' ?></p>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>