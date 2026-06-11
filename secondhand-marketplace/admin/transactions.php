<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('admin');

$keyword = trim($_GET['keyword'] ?? '');
$status = $_GET['status'] ?? '';

$sql = "
    SELECT 
        t.*,
        p.name AS product_name,
        p.product_status,
        buyer.name AS buyer_name,
        buyer.email AS buyer_email,
        seller.name AS seller_name,
        seller.email AS seller_email,
        pay.status AS payment_status,
        e.status AS escrow_status
    FROM transactions t
    LEFT JOIN products p ON t.product_id = p.id
    LEFT JOIN users buyer ON t.buyer_id = buyer.id
    LEFT JOIN users seller ON t.seller_id = seller.id
    LEFT JOIN payments pay ON pay.id = (
        SELECT id
        FROM payments
        WHERE transaction_id = t.id
        ORDER BY id DESC
        LIMIT 1
    )
    LEFT JOIN escrow_logs e ON e.id = (
        SELECT id
        FROM escrow_logs
        WHERE transaction_id = t.id
        ORDER BY id DESC
        LIMIT 1
    )
    WHERE 1=1
";

$params = [];

if ($keyword !== '') {
  $sql .= " AND (
        t.transaction_code LIKE ?
        OR p.name LIKE ?
        OR buyer.name LIKE ?
        OR seller.name LIKE ?
    )";

  $params[] = "%{$keyword}%";
  $params[] = "%{$keyword}%";
  $params[] = "%{$keyword}%";
  $params[] = "%{$keyword}%";
}

if ($status !== '') {
  $sql .= " AND t.status = ?";
  $params[] = $status;
}

$sql .= " ORDER BY t.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Semua Transaksi</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Semua Transaksi</h1>
    <p>Admin dapat memantau seluruh alur transaksi dari pembayaran sampai selesai.</p>

    <?php if ($success) : ?>
      <div class="alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error) : ?>
      <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <p>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/dashboard.php">Kembali ke Dashboard</a>
    </p>

    <div class="search-box">
      <form method="GET" action="">
        <input
          type="text"
          name="keyword"
          placeholder="Cari kode, produk, pembeli, penjual..."
          value="<?= htmlspecialchars($keyword) ?>">

        <select name="status">
          <option value="">Semua Status</option>
          <option value="pending_payment" <?= $status === 'pending_payment' ? 'selected' : '' ?>>Pending Payment</option>
          <option value="waiting_verification" <?= $status === 'waiting_verification' ? 'selected' : '' ?>>Waiting Verification</option>
          <option value="payment_rejected" <?= $status === 'payment_rejected' ? 'selected' : '' ?>>Payment Rejected</option>
          <option value="escrow" <?= $status === 'escrow' ? 'selected' : '' ?>>Escrow</option>
          <option value="shipped" <?= $status === 'shipped' ? 'selected' : '' ?>>Shipped</option>
          <option value="delivered" <?= $status === 'delivered' ? 'selected' : '' ?>>Delivered</option>
          <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
          <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
          <option value="disputed" <?= $status === 'disputed' ? 'selected' : '' ?>>Disputed</option>
        </select>

        <button type="submit">Filter</button>
        <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/transactions.php">Reset</a>
      </form>
    </div>

    <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Kode</th>
          <th>Produk</th>
          <th>Pembeli</th>
          <th>Penjual</th>
          <th>Harga</th>
          <th>Ongkir</th>
          <th>Total</th>
          <th>Pembayaran</th>
          <th>Rekber</th>
          <th>Status Transaksi</th>
          <th>Kurir/Resi</th>
          <th>Tanggal</th>
        </tr>
      </thead>

      <tbody>
        <?php if (count($transactions) > 0) : ?>
          <?php foreach ($transactions as $transaction) : ?>
            <tr>
              <td>
                <strong><?= htmlspecialchars($transaction['transaction_code']) ?></strong>
              </td>

              <td>
                <?= htmlspecialchars($transaction['product_name']) ?><br>
                <small>Status produk: <?= statusLabel($transaction['product_status']) ?></small>
              </td>

              <td>
                <?= htmlspecialchars($transaction['buyer_name']) ?><br>
                <small><?= htmlspecialchars($transaction['buyer_email']) ?></small>
              </td>

              <td>
                <?= htmlspecialchars($transaction['seller_name']) ?><br>
                <small><?= htmlspecialchars($transaction['seller_email']) ?></small>
              </td>

              <td><?= rupiah($transaction['final_price']) ?></td>
              <td><?= rupiah($transaction['shipping_cost']) ?></td>
              <td><strong><?= rupiah($transaction['total_amount']) ?></strong></td>

              <td>
                <span class="badge">
                  <?= $transaction['payment_status'] ? statusLabel($transaction['payment_status']) : 'Belum Ada' ?>
                </span>
              </td>

              <td>
                <span class="badge">
                  <?= $transaction['escrow_status'] ? statusLabel($transaction['escrow_status']) : 'Belum Ada' ?>
                </span>
              </td>

              <td>
                <span class="badge"><?= statusLabel($transaction['status']) ?></span>
              </td>

              <td>
                <?= htmlspecialchars($transaction['courier'] ?? '-') ?><br>
                <small><?= $transaction['tracking_number'] ? htmlspecialchars($transaction['tracking_number']) : '-' ?></small>
              </td>

              <td>
                Dibuat: <?= formatTanggal($transaction['created_at']) ?><br>
                <small>Dikirim: <?= $transaction['shipped_at'] ? formatTanggal($transaction['shipped_at']) : '-' ?></small><br>
                <small>Diterima: <?= $transaction['delivered_at'] ? formatTanggal($transaction['delivered_at']) : '-' ?></small><br>
                <small>Selesai: <?= $transaction['completed_at'] ? formatTanggal($transaction['completed_at']) : '-' ?></small>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else : ?>
          <tr>
            <td colspan="12">Data transaksi tidak ditemukan.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>