<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('admin');

$stmt = $pdo->query("
    SELECT 
        e.*,
        t.transaction_code,
        t.product_id,
        t.final_price,
        t.shipping_cost,
        t.total_amount,
        t.status AS transaction_status,
        t.created_at AS transaction_date,
        t.shipped_at,
        t.delivered_at,
        t.completed_at,
        p.name AS product_name,
        p.product_status,
        buyer.name AS buyer_name,
        buyer.email AS buyer_email,
        seller.name AS seller_name,
        seller.email AS seller_email
    FROM escrow_logs e
    LEFT JOIN transactions t ON e.transaction_id = t.id
    LEFT JOIN products p ON t.product_id = p.id
    LEFT JOIN users buyer ON t.buyer_id = buyer.id
    LEFT JOIN users seller ON t.seller_id = seller.id
    ORDER BY e.created_at DESC
");

$escrows = $stmt->fetchAll();

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Rekber</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Data Rekber</h1>
    <p>Kelola dana transaksi yang sedang ditahan dan siap dicairkan ke penjual.</p>

    <?php if ($success) : ?>
      <div class="alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error) : ?>
      <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <p>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/dashboard.php">Kembali ke Dashboard</a>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/payments.php">Verifikasi Pembayaran</a>
    </p>

    <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Kode Transaksi</th>
          <th>Produk</th>
          <th>Pembeli</th>
          <th>Penjual</th>
          <th>Nominal Rekber</th>
          <th>Status Rekber</th>
          <th>Status Transaksi</th>
          <th>Status Produk</th>
          <th>Tanggal Diterima</th>
          <th>Tanggal Cair</th>
          <th>Catatan</th>
          <th>Aksi</th>
        </tr>
      </thead>

      <tbody>
        <?php if (count($escrows) > 0) : ?>
          <?php foreach ($escrows as $escrow) : ?>
            <tr>
              <td><?= htmlspecialchars($escrow['transaction_code']) ?></td>

              <td>
                <strong><?= htmlspecialchars($escrow['product_name']) ?></strong><br>
                <small>Total transaksi: <?= rupiah($escrow['total_amount']) ?></small>
              </td>

              <td>
                <?= htmlspecialchars($escrow['buyer_name']) ?><br>
                <small><?= htmlspecialchars($escrow['buyer_email']) ?></small>
              </td>

              <td>
                <?= htmlspecialchars($escrow['seller_name']) ?><br>
                <small><?= htmlspecialchars($escrow['seller_email']) ?></small>
              </td>

              <td><?= rupiah($escrow['amount']) ?></td>

              <td>
                <span class="badge"><?= statusLabel($escrow['status']) ?></span>
              </td>

              <td>
                <span class="badge"><?= statusLabel($escrow['transaction_status']) ?></span>
              </td>

              <td>
                <span class="badge"><?= statusLabel($escrow['product_status']) ?></span>
              </td>

              <td>
                <?= $escrow['delivered_at'] ? formatTanggal($escrow['delivered_at']) : '-' ?>
              </td>
              <td>
                <?= isset($escrow['released_at']) && $escrow['released_at'] ? formatTanggal($escrow['released_at']) : '-' ?>
              </td>

              <td>
                <?= $escrow['note'] ? nl2br(htmlspecialchars($escrow['note'])) : '-' ?>
              </td>

              <td>
                <?php if ($escrow['status'] === 'held' && $escrow['transaction_status'] === 'delivered') : ?>
                  <form
                    action="<?= BASE_URL ?>/admin/release_fund.php"
                    method="POST"
                    onsubmit="return confirm('Yakin ingin mencairkan dana ke penjual? Setelah diproses, transaksi akan selesai.')">
                    <input type="hidden" name="escrow_id" value="<?= $escrow['id'] ?>">

                    <div class="form-group">
                      <input
                        type="text"
                        name="note"
                        placeholder="Catatan pencairan dana"
                        value="Dana dicairkan ke penjual karena barang sudah diterima pembeli.">
                    </div>

                    <button type="submit">Release Dana</button>
                  </form>
                <?php elseif ($escrow['status'] === 'held' && $escrow['transaction_status'] !== 'delivered') : ?>
                  <span class="badge">Belum siap cair</span>
                <?php elseif ($escrow['status'] === 'released') : ?>
                  <span class="badge">Sudah dicairkan</span>
                <?php elseif ($escrow['status'] === 'refunded') : ?>
                  <span class="badge">Dana dikembalikan</span>
                <?php else : ?>
                  <span class="badge">Tidak ada aksi</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else : ?>
          <tr>
            <td colspan="12">Belum ada data rekber.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>