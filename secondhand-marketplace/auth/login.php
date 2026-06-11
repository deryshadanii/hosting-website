<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';

if (isLoggedIn()) {
  redirectByRole(currentUserRole());
}

$error = $_GET['error'] ?? '';
$success = $_GET['success'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - LoopMarket</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body class="auth-page">
  <div class="auth-shell">
    <div class="auth-brand">
      <div>
        <img src="<?= BASE_URL ?>/public/assets/img/logo.png" alt="Logo LoopMarket">
        <h1>Selamat datang kembali.</h1>
        <p>Masuk untuk melanjutkan transaksi, negosiasi, dan pengelolaan marketplace.</p>
      </div>
      <p>LoopMarket adalah marketplace barang bekas dengan fitur nego dan rekber.</p>
    </div>

    <div class="auth-card">
      <h1>Login</h1>
      <p>Masuk ke akun LoopMarket kamu.</p>

      <?php if ($error) : ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <?php if ($success) : ?>
        <div class="alert-success"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>

      <form action="<?= BASE_URL ?>/auth/process_login.php" method="POST">
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" placeholder="nama@email.com" required>
        </div>

        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" placeholder="Masukkan password" required>
        </div>

        <button type="submit" class="full-btn">Login</button>
      </form>

      <div class="auth-links">
        <span>Belum punya akun? <a href="<?= BASE_URL ?>/auth/register.php">Register di sini</a></span>
        <a href="<?= BASE_URL ?>/index.php">Kembali ke Beranda</a>
      </div>
    </div>
  </div>
</body>

</html>
