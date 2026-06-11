<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('buyer');

$buyerId = currentUserId();
$transactionId = $_GET['transaction_id'] ?? '';

if ($transactionId === '') {
  header("Location: " . BASE_URL . "/buyer/transactions.php");
  exit;
}

$stmt = $pdo->prepare("
    SELECT 
        t.*,
        p.name AS product_name,
        pi.image_path,
        seller.name AS seller_name
    FROM transactions t
    LEFT JOIN products p ON t.product_id = p.id
    LEFT JOIN users seller ON t.seller_id = seller.id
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

if (!in_array($transaction['status'], ['pending_payment', 'payment_rejected'])) {
  header("Location: " . BASE_URL . "/buyer/transaction_detail.php?id=" . urlencode($transactionId) . "&error=" . urlencode("Transaksi ini tidak bisa upload pembayaran."));
  exit;
}

$checkPending = $pdo->prepare("
    SELECT id 
    FROM payments 
    WHERE transaction_id = ?
      AND status = 'pending'
    LIMIT 1
");
$checkPending->execute([$transactionId]);

if ($checkPending->fetch()) {
  header("Location: " . BASE_URL . "/buyer/transaction_detail.php?id=" . urlencode($transactionId) . "&error=" . urlencode("Bukti pembayaran sudah diupload dan sedang menunggu verifikasi admin."));
  exit;
}

$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Upload Bukti Pembayaran</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Upload Bukti Pembayaran</h1>
    <p>Silakan transfer sesuai total pembayaran, lalu upload bukti transfer.</p>

    <?php if ($error) : ?>
      <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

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
          <strong>Penjual:</strong>
          <?= htmlspecialchars($transaction['seller_name']) ?>
        </p>

        <p>
          <strong>Harga Barang:</strong>
          <?= rupiah($transaction['final_price']) ?>
        </p>

        <p>
          <strong>Ongkir:</strong>
          <?= rupiah($transaction['shipping_cost']) ?>
        </p>

        <p class="price">
          Total Bayar: <?= rupiah($transaction['total_amount']) ?>
        </p>

        <hr>

        <h3>Instruksi Pembayaran</h3>

        <div class="status-timeline">
          <p><strong>Transfer ke rekening admin/platform:</strong></p>
          <p>Bank: BCA</p>
          <p>No. Rekening: 1234567890</p>
          <p>Atas Nama: Admin Secondhand Marketplace</p>
          <p><strong>Nominal:</strong> <?= rupiah($transaction['total_amount']) ?></p>
        </div>

        <hr>

        <form action="<?= BASE_URL ?>/buyer/payment_store.php" method="POST" enctype="multipart/form-data">
          <input type="hidden" name="transaction_id" value="<?= $transaction['id'] ?>">

          <div class="form-group">
            <label>Metode Pembayaran</label>
            <select name="payment_method" required>
              <option value="">-- Pilih Metode --</option>
              <option value="Transfer Bank">Transfer Bank</option>
              <option value="E-Wallet">E-Wallet</option>
            </select>
          </div>

          <div class="form-group">
            <label>Bank/E-Wallet Pengirim</label>
            <input type="text" name="sender_bank" placeholder="Contoh: BCA, BRI, Dana, OVO">
          </div>

          <div class="form-group">
            <label>Nama Pengirim</label>
            <input type="text" name="sender_name" required>
          </div>

          <div class="form-group">
            <label>Jumlah Transfer</label>
            <input type="number" name="amount" min="1" value="<?= (int) $transaction['total_amount'] ?>" required>
            <small>Jumlah transfer harus sesuai total pembayaran.</small>
          </div>

          <div class="form-group">
            <label>Bukti Pembayaran</label>
            <input type="file" name="proof_image" accept="image/*" required>
            <small>Format: JPG, JPEG, PNG, WEBP. Maksimal 2 MB.</small>
          </div>

          <button type="submit">Upload Bukti Pembayaran</button>
          <a class="btn btn-secondary" href="<?= BASE_URL ?>/buyer/transaction_detail.php?id=<?= $transaction['id'] ?>">Batal</a>
        </form>
      </div>
    </div>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>