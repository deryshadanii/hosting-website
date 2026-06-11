<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';

requireRole('seller');

$sellerId = currentUserId();

$totalProductsStmt = $pdo->prepare("
    SELECT COUNT(*) AS total 
    FROM products 
    WHERE seller_id = ?
");
$totalProductsStmt->execute([$sellerId]);
$totalProducts = $totalProductsStmt->fetch()['total'];

$totalNegotiationsStmt = $pdo->prepare("
    SELECT COUNT(*) AS total 
    FROM negotiations 
    WHERE seller_id = ?
");
$totalNegotiationsStmt->execute([$sellerId]);
$totalNegotiations = $totalNegotiationsStmt->fetch()['total'];

$totalOrdersStmt = $pdo->prepare("
    SELECT COUNT(*) AS total 
    FROM transactions 
    WHERE seller_id = ?
");
$totalOrdersStmt->execute([$sellerId]);
$totalOrders = $totalOrdersStmt->fetch()['total'];

$readyToShipStmt = $pdo->prepare("
    SELECT COUNT(*) AS total 
    FROM transactions 
    WHERE seller_id = ?
      AND status = 'escrow'
");
$readyToShipStmt->execute([$sellerId]);
$readyToShip = $readyToShipStmt->fetch()['total'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Penjual - LoopMarket</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

  <div class="container">
    <section class="dashboard-hero">
      <div>
        <span class="hero-eyebrow">Dashboard Penjual</span>
        <h1>Halo, <?= htmlspecialchars(currentUserName()) ?>.</h1>
        <p>Kelola produk, pantau pesanan, dan tanggapi negosiasi pembeli dengan lebih cepat.</p>
        <div class="hero-actions">
          <a class="btn hero-primary" href="<?= BASE_URL ?>/seller/product_create.php">Tambah Produk</a>
          <a class="btn hero-secondary" href="<?= BASE_URL ?>/seller/orders.php">Pesanan Masuk</a>
        </div>
      </div>
      <div class="hero-logo-card">
        <img src="<?= BASE_URL ?>/public/assets/img/logo.png" alt="LoopMarket Logo">
        <h3>Akun Penjual</h3>
        <p>Ubah barang bekas menjadi nilai baru.</p>
      </div>
    </section>

    <div class="stats-grid">
      <div class="stat-card"><strong><?= $totalProducts ?></strong><span>Total Produk Saya</span></div>
      <div class="stat-card"><strong><?= $totalNegotiations ?></strong><span>Tawaran Nego</span></div>
      <div class="stat-card"><strong><?= $totalOrders ?></strong><span>Total Pesanan</span></div>
      <div class="stat-card"><strong><?= $readyToShip ?></strong><span>Siap Dikirim</span></div>
    </div>

    <div class="menu-grid">
      <div class="menu-card">
        <div><h3>Produk Saya</h3><p>Kelola produk yang kamu jual di marketplace.</p></div>
        <a class="btn" href="<?= BASE_URL ?>/seller/products.php">Kelola Produk</a>
      </div>
      <div class="menu-card">
        <div><h3>Tawaran Nego</h3><p>Terima atau tolak tawaran harga dari pembeli.</p></div>
        <a class="btn btn-warning" href="<?= BASE_URL ?>/seller/negotiations.php">Lihat Nego</a>
      </div>
      <div class="menu-card">
        <div><h3>Pesanan Masuk</h3><p>Input resi dan pantau status pengiriman.</p></div>
        <a class="btn btn-secondary" href="<?= BASE_URL ?>/seller/orders.php">Lihat Pesanan</a>
      </div>
    </div>
  </div>

  <?php include '../partials/footer.php'; ?>
</body>

</html>
