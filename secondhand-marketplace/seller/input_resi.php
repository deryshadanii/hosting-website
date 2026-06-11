<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('seller');

$sellerId = currentUserId();
$transactionId = $_GET['transaction_id'] ?? '';

if ($transactionId === '') {
  header("Location: " . BASE_URL . "/seller/orders.php?error=" . urlencode("ID transaksi tidak ditemukan."));
  exit;
}

$stmt = $pdo->prepare("
    SELECT 
        t.*,
        p.name AS product_name,
        p.description AS product_description,
        buyer.name AS buyer_account_name,
        buyer.email AS buyer_email,
        pi.image_path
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
    WHERE t.id = ?
      AND t.seller_id = ?
    LIMIT 1
");

$stmt->execute([$transactionId, $sellerId]);
$transaction = $stmt->fetch();

if (!$transaction) {
  header("Location: " . BASE_URL . "/seller/orders.php?error=" . urlencode("Transaksi tidak ditemukan."));
  exit;
}

if ($transaction['status'] !== 'escrow') {
  header("Location: " . BASE_URL . "/seller/orders.php?error=" . urlencode("Resi hanya bisa diinput setelah pembayaran masuk rekber."));
  exit;
}

$couriers = ['JNE', 'J&T', 'SiCepat', 'Anteraja'];

$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Input Resi Pengiriman</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Input Resi Pengiriman</h1>
    <p>Masukkan nomor resi setelah barang dikirim melalui ekspedisi.</p>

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
          <strong>Status Transaksi:</strong>
          <span class="badge"><?= statusLabel($transaction['status']) ?></span>
        </p>

        <p>
          <strong>Pembeli:</strong>
          <?= htmlspecialchars($transaction['buyer_account_name']) ?> —
          <?= htmlspecialchars($transaction['buyer_email']) ?>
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

        <hr>

        <h3>Rincian Transaksi</h3>

        <p><strong>Harga Barang:</strong> <?= rupiah($transaction['final_price']) ?></p>
        <p><strong>Ongkir:</strong> <?= rupiah($transaction['shipping_cost']) ?></p>
        <p class="price">Total: <?= rupiah($transaction['total_amount']) ?></p>

        <hr>

        <form action="<?= BASE_URL ?>/seller/resi_update.php" method="POST">
          <input type="hidden" name="transaction_id" value="<?= $transaction['id'] ?>">

          <div class="form-group">
            <label>Kurir</label>
            <select name="courier" required>
              <option value="">-- Pilih Kurir --</option>
              <?php foreach ($couriers as $courier) : ?>
                <option value="<?= htmlspecialchars($courier) ?>" <?= $transaction['courier'] === $courier ? 'selected' : '' ?>>
                  <?= htmlspecialchars($courier) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <small>Kurir awal dipilih pembeli saat checkout. Penjual dapat menyesuaikan jika diperlukan.</small>
          </div>

          <div class="form-group">
            <label>Nomor Resi</label>
            <input type="text" name="tracking_number" required placeholder="Contoh: JNE1234567890">
          </div>

          <button type="submit">Simpan Resi dan Tandai Dikirim</button>
          <a class="btn btn-secondary" href="<?= BASE_URL ?>/seller/orders.php">Batal</a>
        </form>
      </div>
    </div>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>