<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: " . BASE_URL . "/auth/register.php");
  exit;
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';
$phone = trim($_POST['phone'] ?? '');
$address = trim($_POST['address'] ?? '');
$role = $_POST['role'] ?? '';

if ($name === '' || $email === '' || $password === '' || $confirmPassword === '' || $role === '') {
  header("Location: " . BASE_URL . "/auth/register.php?error=" . urlencode("Semua field wajib diisi."));
  exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  header("Location: " . BASE_URL . "/auth/register.php?error=" . urlencode("Format email tidak valid."));
  exit;
}

if (strlen($password) < 6) {
  header("Location: " . BASE_URL . "/auth/register.php?error=" . urlencode("Password minimal 6 karakter."));
  exit;
}

if ($password !== $confirmPassword) {
  header("Location: " . BASE_URL . "/auth/register.php?error=" . urlencode("Konfirmasi password tidak sesuai."));
  exit;
}

$allowedRoles = ['buyer', 'seller'];

if (!in_array($role, $allowedRoles)) {
  header("Location: " . BASE_URL . "/auth/register.php?error=" . urlencode("Role tidak valid."));
  exit;
}

try {
  $checkEmail = $pdo->prepare("SELECT id FROM users WHERE email = ?");
  $checkEmail->execute([$email]);
  $existingUser = $checkEmail->fetch();

  if ($existingUser) {
    header("Location: " . BASE_URL . "/auth/register.php?error=" . urlencode("Email sudah terdaftar."));
    exit;
  }

  $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

  $stmt = $pdo->prepare("
        INSERT INTO users (name, email, password, phone, address, role)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

  $stmt->execute([
    $name,
    $email,
    $hashedPassword,
    $phone,
    $address,
    $role
  ]);

  header("Location: " . BASE_URL . "/auth/login.php?success=" . urlencode("Register berhasil. Silakan login."));
  exit;
} catch (PDOException $e) {
  header("Location: " . BASE_URL . "/auth/register.php?error=" . urlencode("Terjadi kesalahan: " . $e->getMessage()));
  exit;
}
