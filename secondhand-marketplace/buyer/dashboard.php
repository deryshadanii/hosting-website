<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';

requireRole('buyer');

$buyerId = currentUserId();

$totalTransactions = $pdo->prepare("
    SELECT COUNT(*) AS total 
    FROM transactions 
    WHERE buyer_id = ?
");
$totalTransactions->execute([$buyerId]);
$totalTransactions = $totalTransactions->fetch()['total'];

$totalNegotiations = $pdo->prepare("
    SELECT COUNT(*) AS total 
    FROM negotiations 
    WHERE buyer_id = ?
");
$totalNegotiations->execute([$buyerId]);
$totalNegotiations = $totalNegotiations->fetch()['total'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Pembeli - LoopMarket</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

  <div class="container">
    <section class="dashboard-hero">
      <div>
        <span class="hero-eyebrow">Dashboard Pembeli</span>
        <h1>Halo, <?= htmlspecialchars(currentUserName()) ?>.</h1>
        <p>Pantau transaksi, negosiasi, dan temukan produk barang bekas pilihanmu di LoopMarket.</p>
        <div class="hero-actions">
          <a class="btn hero-primary" href="<?= BASE_URL ?>/buyer/marketplace.php">Lihat Marketplace</a>
          <a class="btn hero-secondary" href="<?= BASE_URL ?>/buyer/transactions.php">Transaksi Saya</a>
        </div>
      </div>
      <div class="hero-logo-card">
        <img src="<?= BASE_URL ?>/public/assets/img/logo.png" alt="LoopMarket Logo">
        <h3>Akun Pembeli</h3>
        <p>Belanja lebih aman dengan rekber.</p>
      </div>
    </section>

    <div class="stats-grid">
      <div class="stat-card">
        <strong><?= $totalTransactions ?></strong>
        <span>Total Transaksi Saya</span>
      </div>
      <div class="stat-card">
        <strong><?= $totalNegotiations ?></strong>
        <span>Total Nego Saya</span>
      </div>
    </div>

    <div class="menu-grid">
      <div class="menu-card">
        <div>
          <h3>Marketplace</h3>
          <p>Temukan produk barang bekas yang masih layak pakai.</p>
        </div>
        <a class="btn" href="<?= BASE_URL ?>/buyer/marketplace.php">Buka Marketplace</a>
      </div>
      <div class="menu-card">
        <div>
          <h3>Negosiasi</h3>
          <p>Lihat status tawaran harga yang sudah kamu ajukan.</p>
        </div>
        <a class="btn btn-warning" href="<?= BASE_URL ?>/buyer/negotiations.php">Lihat Nego</a>
      </div>
      <div class="menu-card">
        <div>
          <h3>Transaksi</h3>
          <p>Pantau pembayaran, pengiriman, dan konfirmasi barang.</p>
        </div>
        <a class="btn btn-secondary" href="<?= BASE_URL ?>/buyer/transactions.php">Lihat Transaksi</a>
      </div>
    </div>
  </div>

  <?php include '../partials/footer.php'; ?>
</body>

</html>
