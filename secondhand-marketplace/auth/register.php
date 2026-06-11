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
  <title>Register - LoopMarket</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body class="auth-page">
  <div class="auth-shell">
    <div class="auth-brand">
      <div>
        <img src="<?= BASE_URL ?>/public/assets/img/logo.png" alt="Logo LoopMarket">
        <h1>Buat akun LoopMarket.</h1>
        <p>Daftar sebagai pembeli atau penjual dan mulai gunakan marketplace barang bekas yang aman.</p>
      </div>
      <p>Gunakan barang kembali, kurangi limbah, dan tambah nilai barang bekas.</p>
    </div>

    <div class="auth-card">
      <h1>Register</h1>
      <p>Lengkapi data akun baru kamu.</p>

      <?php if ($error) : ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <?php if ($success) : ?>
        <div class="alert-success"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>

      <form action="<?= BASE_URL ?>/auth/process_register.php" method="POST">
        <div class="form-group">
          <label>Nama Lengkap</label>
          <input type="text" name="name" required>
        </div>

        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" required>
        </div>

        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" required>
        </div>

        <div class="form-group">
          <label>Konfirmasi Password</label>
          <input type="password" name="confirm_password" required>
        </div>

        <div class="form-group">
          <label>No. HP</label>
          <input type="text" name="phone">
        </div>

        <div class="form-group">
          <label>Alamat</label>
          <textarea name="address" rows="4"></textarea>
        </div>

        <div class="form-group">
          <label>Daftar Sebagai</label>
          <select name="role" required>
            <option value="">Pilih Role</option>
            <option value="buyer">Pembeli</option>
            <option value="seller">Penjual</option>
          </select>
        </div>

        <button type="submit" class="full-btn">Register</button>
      </form>

      <div class="auth-links">
        <span>Sudah punya akun? <a href="<?= BASE_URL ?>/auth/login.php">Login di sini</a></span>
        <a href="<?= BASE_URL ?>/index.php">Kembali ke Beranda</a>
      </div>
    </div>
  </div>
</body>

</html>
