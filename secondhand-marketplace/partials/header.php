<?php
$currentPath = $_SERVER['REQUEST_URI'] ?? '';

if (!function_exists('navActive')) {
  function navActive($path)
  {
    global $currentPath;
    return strpos($currentPath, $path) !== false ? 'active' : '';
  }
}

if (!function_exists('dashboardUrlByRole')) {
  function dashboardUrlByRole()
  {
    if (!isLoggedIn()) {
      return BASE_URL . '/index.php';
    }

    if (currentUserRole() === 'admin') {
      return BASE_URL . '/admin/dashboard.php';
    }

    if (currentUserRole() === 'seller') {
      return BASE_URL . '/seller/dashboard.php';
    }

    return BASE_URL . '/buyer/dashboard.php';
  }
}
?>

<header class="lm-header">
  <div class="lm-navbar">
    <a href="<?= dashboardUrlByRole() ?>" class="lm-brand" aria-label="LoopMarket">
      <img src="<?= BASE_URL ?>/public/assets/img/logo.png" alt="LoopMarket Logo" class="lm-brand-logo">
      <span>LoopMarket</span>
    </a>

    <button class="lm-menu-toggle" type="button" onclick="document.querySelector('.lm-menu').classList.toggle('show')">
      Menu
    </button>

    <nav class="lm-menu">
      <?php if (isLoggedIn()) : ?>
        <?php if (currentUserRole() === 'admin') : ?>
          <a class="<?= navActive('/admin/dashboard.php') ?>" href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
          <a class="<?= navActive('/admin/users.php') ?>" href="<?= BASE_URL ?>/admin/users.php">Users</a>
          <a class="<?= navActive('/admin/products.php') ?>" href="<?= BASE_URL ?>/admin/products.php">Produk</a>
          <a class="<?= navActive('/admin/payments.php') ?>" href="<?= BASE_URL ?>/admin/payments.php">Pembayaran</a>
          <a class="<?= navActive('/admin/escrow.php') ?>" href="<?= BASE_URL ?>/admin/escrow.php">Rekber</a>
          <a class="<?= navActive('/admin/transactions.php') ?>" href="<?= BASE_URL ?>/admin/transactions.php">Transaksi</a>
        <?php elseif (currentUserRole() === 'seller') : ?>
          <a class="<?= navActive('/seller/dashboard.php') ?>" href="<?= BASE_URL ?>/seller/dashboard.php">Dashboard</a>
          <a class="<?= navActive('/seller/products.php') ?>" href="<?= BASE_URL ?>/seller/products.php">Produk</a>
          <a class="<?= navActive('/seller/product_create.php') ?>" href="<?= BASE_URL ?>/seller/product_create.php">Tambah Produk</a>
          <a class="<?= navActive('/seller/orders.php') ?>" href="<?= BASE_URL ?>/seller/orders.php">Pesanan</a>
          <a class="<?= navActive('/seller/negotiations.php') ?>" href="<?= BASE_URL ?>/seller/negotiations.php">Negosiasi</a>
        <?php elseif (currentUserRole() === 'buyer') : ?>
          <a class="<?= navActive('/buyer/dashboard.php') ?>" href="<?= BASE_URL ?>/buyer/dashboard.php">Dashboard</a>
          <a class="<?= navActive('/buyer/marketplace.php') ?>" href="<?= BASE_URL ?>/buyer/marketplace.php">Marketplace</a>
          <a class="<?= navActive('/buyer/transactions.php') ?>" href="<?= BASE_URL ?>/buyer/transactions.php">Transaksi</a>
          <a class="<?= navActive('/buyer/negotiations.php') ?>" href="<?= BASE_URL ?>/buyer/negotiations.php">Negosiasi</a>
        <?php endif; ?>

        <span class="lm-user">Halo, <?= htmlspecialchars(currentUserName()) ?></span>
        <a class="lm-logout" href="<?= BASE_URL ?>/auth/logout.php">Logout</a>
      <?php else : ?>
        <a class="<?= navActive('/index.php') ?>" href="<?= BASE_URL ?>/index.php">Home</a>
        <a class="<?= navActive('/auth/login.php') ?>" href="<?= BASE_URL ?>/auth/login.php">Login</a>
        <a class="lm-register <?= navActive('/auth/register.php') ?>" href="<?= BASE_URL ?>/auth/register.php">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
