<?php
require_once 'config/database.php';
require_once 'helpers/auth.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LoopMarket - Marketplace Barang Bekas</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include 'partials/header.php'; ?>

  <div class="container">
    <section class="hero-home">
      <div>
        <span class="hero-eyebrow">Reuse. Resell. Relove.</span>
        <h1>Marketplace barang bekas yang aman, rapi, dan mudah dipakai.</h1>
        <p>LoopMarket membantu pembeli dan penjual melakukan transaksi barang bekas dengan fitur negosiasi harga, pembayaran, dan rekber dalam satu sistem.</p>

        <div class="hero-actions">
          <?php if (isLoggedIn()) : ?>
            <?php if (currentUserRole() === 'admin') : ?>
              <a class="btn hero-primary" href="<?= BASE_URL ?>/admin/dashboard.php">Masuk Dashboard</a>
            <?php elseif (currentUserRole() === 'seller') : ?>
              <a class="btn hero-primary" href="<?= BASE_URL ?>/seller/dashboard.php">Masuk Dashboard</a>
            <?php else : ?>
              <a class="btn hero-primary" href="<?= BASE_URL ?>/buyer/marketplace.php">Lihat Marketplace</a>
            <?php endif; ?>
            <a class="btn hero-secondary" href="<?= BASE_URL ?>/auth/logout.php">Logout</a>
          <?php else : ?>
            <a class="btn hero-primary" href="<?= BASE_URL ?>/auth/register.php">Mulai Sekarang</a>
            <a class="btn hero-secondary" href="<?= BASE_URL ?>/auth/login.php">Login</a>
          <?php endif; ?>
        </div>
      </div>

      <div class="hero-logo-card">
        <img src="<?= BASE_URL ?>/public/assets/img/logo.png" alt="Logo LoopMarket">
        <h3>LoopMarket</h3>
        <p>Barang bekas bernilai kembali.</p>
      </div>
    </section>

    <section class="feature-grid">
      <div class="feature-card">
        <h3>Nego Harga</h3>
        <p>Pembeli bisa mengajukan harga tawaran sebelum melakukan checkout.</p>
      </div>
      <div class="feature-card">
        <h3>Rekber</h3>
        <p>Dana transaksi ditahan terlebih dahulu sampai barang diterima pembeli.</p>
      </div>
      <div class="feature-card">
        <h3>Kelola Produk</h3>
        <p>Penjual dapat menambah, mengedit, dan memantau produk yang dijual.</p>
      </div>
    </section>
  </div>

  <?php include 'partials/footer.php'; ?>
</body>

</html>
