<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('buyer');

$buyerId = currentUserId();
$transactionId = $_GET['id'] ?? '';

if ($transactionId === '') {
  header("Location: " . BASE_URL . "/buyer/transactions.php");
  exit;
}

$stmt = $pdo->prepare("
    SELECT 
        t.*,
        p.name AS product_name,
        p.description AS product_description,
        pi.image_path,
        seller.name AS seller_name,
        seller.email AS seller_email,
        seller.phone AS seller_phone,
        n.offered_price
    FROM transactions t
    LEFT JOIN products p ON t.product_id = p.id
    LEFT JOIN users seller ON t.seller_id = seller.id
    LEFT JOIN negotiations n ON t.negotiation_id = n.id
    LEFT JOIN product_images pi ON pi.id = (
        SELECT id
        FROM product_images
        WHERE product_id = p.id
        ORDER BY id ASC
        LIMIT 1
    )
    WHERE t.id = ?
      AND t.buyer_id = ?
    LIMIT 1
");

$stmt->execute([$transactionId, $buyerId]);
$transaction = $stmt->fetch();

if (!$transaction) {
  header("Location: " . BASE_URL . "/buyer/transactions.php?error=" . urlencode("Transaksi tidak ditemukan."));
  exit;
}

$paymentStmt = $pdo->prepare("
    SELECT *
    FROM payments
    WHERE transaction_id = ?
    ORDER BY created_at DESC
    LIMIT 1
");

$paymentStmt->execute([$transactionId]);
$payment = $paymentStmt->fetch();

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Detail Transaksi</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Detail Transaksi</h1>

    <?php if ($success) : ?>
      <div class="alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error) : ?>
      <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <p>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/buyer/transactions.php">Kembali ke Transaksi Saya</a>
    </p>

    <div class="product-detail">
      <div>
        <?php if ($transaction['image_path']) : ?>
          <img src="<?= BASE_URL . '/' . htmlspecialchars($transaction['image_path']) ?>" alt="Foto Produk">
        <?php else : ?>
          <div class="detail-box">Tidak ada foto produk.</div>
        <?php endif; ?>
      </div>

      <div class="detail-box">
        <h2><?= htmlspecialchars($transaction['product_name']) ?></h2>

        <p>
          <strong>Kode Transaksi:</strong>
          <?= htmlspecialchars($transaction['transaction_code']) ?>
        </p>

        <p>
          <strong>Status Transaksi:</strong>
          <span class="badge"><?= statusLabel($transaction['status']) ?></span>
        </p>

        <p>
          <strong>Penjual:</strong>
          <?= htmlspecialchars($transaction['seller_name']) ?>
        </p>

        <hr>

        <h3>Rincian Pembayaran</h3>

        <p>
          <strong>Harga Barang:</strong>
          <?= rupiah($transaction['final_price']) ?>
        </p>

        <p>
          <strong>Ongkir:</strong>
          <?= rupiah($transaction['shipping_cost']) ?>
        </p>

        <p class="price">
          Total: <?= rupiah($transaction['total_amount']) ?>
        </p>

        <hr>

        <h3>Data Pengiriman</h3>

        <p>
          <strong>Nama Penerima:</strong>
          <?= htmlspecialchars($transaction['buyer_name']) ?>
        </p>

        <p>
          <strong>No. HP:</strong>
          <?= htmlspecialchars($transaction['buyer_phone']) ?>
        </p>

        <p>
          <strong>Alamat:</strong><br>
          <?= nl2br(htmlspecialchars($transaction['buyer_address'])) ?>
        </p>

        <p>
          <strong>Kurir:</strong>
          <?= htmlspecialchars($transaction['courier'] ?? '-') ?>
        </p>

        <p>
          <strong>No. Resi:</strong>
          <?= $transaction['tracking_number'] ? htmlspecialchars($transaction['tracking_number']) : '-' ?>
        </p>

        <hr>

        <h3>Status Pembayaran</h3>

        <?php if ($payment) : ?>
          <p>
            <strong>Metode:</strong>
            <?= htmlspecialchars($payment['payment_method']) ?>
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
            <strong>Status Pembayaran:</strong>
            <span class="badge"><?= statusLabel($payment['status']) ?></span>
          </p>

          <?php if ($payment['admin_note']) : ?>
            <p>
              <strong>Catatan Admin:</strong>
              <?= htmlspecialchars($payment['admin_note']) ?>
            </p>
          <?php endif; ?>

        <?php else : ?>
          <p>Belum ada bukti pembayaran.</p>
        <?php endif; ?>

        <?php if ($transaction['status'] === 'pending_payment' || $transaction['status'] === 'payment_rejected') : ?>
          <p>
            <a class="btn" href="<?= BASE_URL ?>/buyer/payment_upload.php?transaction_id=<?= $transaction['id'] ?>">
              Upload Bukti Pembayaran
            </a>
          </p>
        <?php endif; ?>

        <?php if ($transaction['status'] === 'shipped') : ?>
          <p>
            <a class="btn" href="<?= BASE_URL ?>/buyer/confirm_received.php?transaction_id=<?= $transaction['id'] ?>">
              Barang Sudah Diterima
            </a>
          </p>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>