<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: " . BASE_URL . "/auth/login.php");
  exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
  header("Location: " . BASE_URL . "/auth/login.php?error=" . urlencode("Email dan password wajib diisi."));
  exit;
}

try {
  $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
  $stmt->execute([$email]);
  $user = $stmt->fetch();

  if (!$user) {
    header("Location: " . BASE_URL . "/auth/login.php?error=" . urlencode("Email atau password salah."));
    exit;
  }

  if ($user['status'] !== 'active') {
    header("Location: " . BASE_URL . "/auth/login.php?error=" . urlencode("Akun tidak aktif."));
    exit;
  }

  if (!password_verify($password, $user['password'])) {
    header("Location: " . BASE_URL . "/auth/login.php?error=" . urlencode("Email atau password salah."));
    exit;
  }

  session_regenerate_id(true);

  $_SESSION['user_id'] = $user['id'];
  $_SESSION['user_name'] = $user['name'];
  $_SESSION['user_email'] = $user['email'];
  $_SESSION['user_role'] = $user['role'];

  redirectByRole($user['role']);
} catch (PDOException $e) {
  header("Location: " . BASE_URL . "/auth/login.php?error=" . urlencode("Terjadi kesalahan: " . $e->getMessage()));
  exit;
}
