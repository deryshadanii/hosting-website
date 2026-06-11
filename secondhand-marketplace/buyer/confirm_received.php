<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('buyer');

$buyerId = currentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $transactionId = $_POST['transaction_id'] ?? '';

  if ($transactionId === '') {
    header("Location: " . BASE_URL . "/buyer/transactions.php?error=" . urlencode("ID transaksi tidak ditemukan."));
    exit;
  }

  try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
            SELECT *
            FROM transactions
            WHERE id = ?
              AND buyer_id = ?
            LIMIT 1
        ");

    $stmt->execute([$transactionId, $buyerId]);
    $transaction = $stmt->fetch();

    if (!$transaction) {
      $pdo->rollBack();
      header("Location: " . BASE_URL . "/buyer/transactions.php?error=" . urlencode("Transaksi tidak ditemukan."));
      exit;
    }

    if ($transaction['status'] !== 'shipped') {
      $pdo->rollBack();
      header("Location: " . BASE_URL . "/buyer/transaction_detail.php?id=" . urlencode($transactionId) . "&error=" . urlencode("Barang hanya bisa dikonfirmasi jika status transaksi sudah dikirim."));
      exit;
    }

    $update = $pdo->prepare("
            UPDATE transactions
            SET 
                status = 'delivered',
                delivered_at = NOW()
            WHERE id = ?
              AND buyer_id = ?
              AND status = 'shipped'
        ");

    $update->execute([$transactionId, $buyerId]);

    if ($update->rowCount() < 1) {
      $pdo->rollBack();
      header("Location: " . BASE_URL . "/buyer/transaction_detail.php?id=" . urlencode($transactionId) . "&error=" . urlencode("Gagal mengonfirmasi barang diterima."));
      exit;
    }

    $pdo->commit();

    header("Location: " . BASE_URL . "/buyer/transaction_detail.php?id=" . urlencode($transactionId) . "&success=" . urlencode("Barang berhasil dikonfirmasi diterima. Dana akan diproses admin untuk dicairkan ke penjual."));
    exit;
  } catch (PDOException $e) {
    if ($pdo->inTransaction()) {
      $pdo->rollBack();
    }

    header("Location: " . BASE_URL . "/buyer/transaction_detail.php?id=" . urlencode($transactionId) . "&error=" . urlencode("Gagal memproses konfirmasi: " . $e->getMessage()));
    exit;
  }
}

$transactionId = $_GET['transaction_id'] ?? '';

if ($transactionId === '') {
  header("Location: " . BASE_URL . "/buyer/transactions.php?error=" . urlencode("ID transaksi tidak ditemukan."));
  exit;
}

$stmt = $pdo->prepare("
    SELECT 
        t.*,
        p.name AS product_name,
        p.description AS product_description,
        seller.name AS seller_name,
        seller.email AS seller_email,
        pi.image_path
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

if ($transaction['status'] !== 'shipped') {
  header("Location: " . BASE_URL . "/buyer/transaction_detail.php?id=" . urlencode($transactionId) . "&error=" . urlencode("Transaksi ini belum bisa dikonfirmasi diterima."));
  exit;
}

$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Konfirmasi Barang Diterima</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Konfirmasi Barang Diterima</h1>
    <p>Pastikan barang sudah benar-benar diterima sebelum melakukan konfirmasi.</p>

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
          <strong>Penjual:</strong>
          <?= htmlspecialchars($transaction['seller_name']) ?>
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
          <?= htmlspecialchars($transaction['tracking_number'] ?? '-') ?>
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

        <div class="status-timeline">
          <p>
            Dengan menekan tombol konfirmasi, kamu menyatakan bahwa barang sudah diterima.
            Setelah itu, admin dapat mencairkan dana rekber ke penjual.
          </p>
        </div>

        <br>

        <form action="<?= BASE_URL ?>/buyer/confirm_received.php" method="POST" onsubmit="return confirm('Yakin barang sudah diterima? Setelah dikonfirmasi, transaksi akan masuk proses pencairan dana.')">
          <input type="hidden" name="transaction_id" value="<?= $transaction['id'] ?>">

          <button type="submit">Ya, Barang Sudah Diterima</button>
          <a class="btn btn-secondary" href="<?= BASE_URL ?>/buyer/transaction_detail.php?id=<?= $transaction['id'] ?>">Batal</a>
        </form>
      </div>
    </div>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>