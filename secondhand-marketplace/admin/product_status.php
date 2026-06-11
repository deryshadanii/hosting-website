<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: " . BASE_URL . "/admin/products.php");
  exit;
}

$productId = $_POST['id'] ?? '';
$status = $_POST['status'] ?? '';

$allowedStatuses = ['available', 'inactive'];

if ($productId === '' || !in_array($status, $allowedStatuses)) {
  header("Location: " . BASE_URL . "/admin/products.php?error=" . urlencode("Data status produk tidak valid."));
  exit;
}

try {
  $stmt = $pdo->prepare("
        SELECT *
        FROM products
        WHERE id = ?
        LIMIT 1
    ");

  $stmt->execute([$productId]);
  $product = $stmt->fetch();

  if (!$product) {
    header("Location: " . BASE_URL . "/admin/products.php?error=" . urlencode("Produk tidak ditemukan."));
    exit;
  }

  if (in_array($product['product_status'], ['reserved', 'sold'])) {
    header("Location: " . BASE_URL . "/admin/products.php?error=" . urlencode("Produk yang sedang transaksi atau sudah terjual tidak bisa diubah statusnya."));
    exit;
  }

  $update = $pdo->prepare("
        UPDATE products
        SET product_status = ?
        WHERE id = ?
    ");

  $update->execute([$status, $productId]);

  $message = $status === 'available'
    ? 'Produk berhasil diaktifkan.'
    : 'Produk berhasil dinonaktifkan.';

  header("Location: " . BASE_URL . "/admin/products.php?success=" . urlencode($message));
  exit;
} catch (PDOException $e) {
  header("Location: " . BASE_URL . "/admin/products.php?error=" . urlencode("Gagal mengubah status produk: " . $e->getMessage()));
  exit;
}
