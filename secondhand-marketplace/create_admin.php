<?php
require_once 'config/database.php';

$name = 'Administrator';
$email = 'admin@gmail.com';
$password = 'admin12345';
$phone = '081234567890';
$address = 'Alamat Admin';

try {
  $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
  $check->execute([$email]);

  if ($check->fetch()) {
    echo "Akun admin sudah ada.";
    exit;
  }

  $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

  $stmt = $pdo->prepare("
        INSERT INTO users (name, email, password, phone, address, role, status)
        VALUES (?, ?, ?, ?, ?, 'admin', 'active')
    ");

  $stmt->execute([
    $name,
    $email,
    $hashedPassword,
    $phone,
    $address
  ]);

  echo "Akun admin berhasil dibuat.<br>";
  echo "Email: " . htmlspecialchars($email) . "<br>";
  echo "Password: " . htmlspecialchars($password) . "<br>";
  echo "<strong>Hapus file create_admin.php setelah ini.</strong>";
} catch (PDOException $e) {
  echo "Gagal membuat admin: " . $e->getMessage();
}
