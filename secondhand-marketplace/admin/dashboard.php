<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('admin');

$totalUsers = $pdo->query("SELECT COUNT(*) AS total FROM users")->fetch()['total'];
$totalProducts = $pdo->query("SELECT COUNT(*) AS total FROM products")->fetch()['total'];
$totalTransactions = $pdo->query("SELECT COUNT(*) AS total FROM transactions")->fetch()['total'];

$totalPendingPayments = $pdo->query("
    SELECT COUNT(*) AS total 
    FROM transactions 
    WHERE status = 'waiting_verification'
")->fetch()['total'];

$totalEscrow = $pdo->query("
    SELECT COUNT(*) AS total 
    FROM transactions 
    WHERE status = 'escrow'
")->fetch()['total'];

$totalReadyRelease = $pdo->query("
    SELECT COUNT(*) AS total 
    FROM transactions 
    WHERE status = 'delivered'
")->fetch()['total'];

$totalCompleted = $pdo->query("
    SELECT COUNT(*) AS total 
    FROM transactions 
    WHERE status = 'completed'
")->fetch()['total'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Admin - LoopMarket</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

  <div class="container">
    <section class="dashboard-hero">
      <div>
        <span class="hero-eyebrow">Dashboard Admin</span>
        <h1>Halo, <?= htmlspecialchars(currentUserName()) ?>.</h1>
        <p>Pantau user, produk, pembayaran, transaksi, dan dana rekber dalam satu dashboard.</p>
        <div class="hero-actions">
          <a class="btn hero-primary" href="<?= BASE_URL ?>/admin/payments.php">Verifikasi Pembayaran</a>
          <a class="btn hero-secondary" href="<?= BASE_URL ?>/admin/escrow.php">Kelola Rekber</a>
        </div>
      </div>
      <div class="hero-logo-card">
        <img src="<?= BASE_URL ?>/public/assets/img/logo.png" alt="LoopMarket Logo">
        <h3>Admin Panel</h3>
        <p>Kontrol transaksi LoopMarket.</p>
      </div>
    </section>

    <div class="stats-grid">
      <div class="stat-card"><strong><?= $totalUsers ?></strong><span>Total User</span></div>
      <div class="stat-card"><strong><?= $totalProducts ?></strong><span>Total Produk</span></div>
      <div class="stat-card"><strong><?= $totalTransactions ?></strong><span>Total Transaksi</span></div>
      <div class="stat-card"><strong><?= $totalPendingPayments ?></strong><span>Menunggu Verifikasi</span></div>
      <div class="stat-card"><strong><?= $totalEscrow ?></strong><span>Dana Ditahan Rekber</span></div>
      <div class="stat-card"><strong><?= $totalReadyRelease ?></strong><span>Siap Dicairkan</span></div>
      <div class="stat-card"><strong><?= $totalCompleted ?></strong><span>Transaksi Selesai</span></div>
    </div>

    <div class="menu-grid">
      <div class="menu-card"><div><h3>Kelola User</h3><p>Atur status akun pembeli, penjual, dan admin.</p></div><a class="btn" href="<?= BASE_URL ?>/admin/users.php">Buka Users</a></div>
      <div class="menu-card"><div><h3>Kelola Produk</h3><p>Monitoring produk yang tampil di marketplace.</p></div><a class="btn" href="<?= BASE_URL ?>/admin/products.php">Buka Produk</a></div>
      <div class="menu-card"><div><h3>Pembayaran</h3><p>Verifikasi bukti transfer dari pembeli.</p></div><a class="btn btn-warning" href="<?= BASE_URL ?>/admin/payments.php">Verifikasi</a></div>
      <div class="menu-card"><div><h3>Rekber</h3><p>Kelola dana yang ditahan dan pencairan ke penjual.</p></div><a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/escrow.php">Buka Rekber</a></div>
    </div>
  </div>

  <?php include '../partials/footer.php'; ?>
</body>

</html>
