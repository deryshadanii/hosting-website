<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: " . BASE_URL . "/admin/users.php");
  exit;
}

$userId = $_POST['id'] ?? '';
$status = $_POST['status'] ?? '';

$allowedStatuses = ['active', 'inactive'];

if ($userId === '' || !in_array($status, $allowedStatuses)) {
  header("Location: " . BASE_URL . "/admin/users.php?error=" . urlencode("Data status user tidak valid."));
  exit;
}

if ($userId == currentUserId()) {
  header("Location: " . BASE_URL . "/admin/users.php?error=" . urlencode("Admin tidak bisa menonaktifkan akun yang sedang digunakan."));
  exit;
}

try {
  $stmt = $pdo->prepare("
        SELECT *
        FROM users
        WHERE id = ?
        LIMIT 1
    ");

  $stmt->execute([$userId]);
  $user = $stmt->fetch();

  if (!$user) {
    header("Location: " . BASE_URL . "/admin/users.php?error=" . urlencode("User tidak ditemukan."));
    exit;
  }

  $update = $pdo->prepare("
        UPDATE users
        SET status = ?
        WHERE id = ?
    ");

  $update->execute([$status, $userId]);

  $message = $status === 'active'
    ? 'User berhasil diaktifkan.'
    : 'User berhasil dinonaktifkan.';

  header("Location: " . BASE_URL . "/admin/users.php?success=" . urlencode($message));
  exit;
} catch (PDOException $e) {
  header("Location: " . BASE_URL . "/admin/users.php?error=" . urlencode("Gagal mengubah status user: " . $e->getMessage()));
  exit;
}
