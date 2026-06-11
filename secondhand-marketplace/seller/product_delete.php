<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';

requireRole('seller');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: " . BASE_URL . "/seller/products.php");
  exit;
}

$sellerId = currentUserId();
$productId = $_POST['id'] ?? '';

if ($productId === '') {
  header("Location: " . BASE_URL . "/seller/products.php?error=" . urlencode("ID produk tidak ditemukan."));
  exit;
}

try {
  $checkProduct = $pdo->prepare("
        SELECT * FROM products 
        WHERE id = ? AND seller_id = ?
        LIMIT 1
    ");
  $checkProduct->execute([$productId, $sellerId]);
  $product = $checkProduct->fetch();

  if (!$product) {
    header("Location: " . BASE_URL . "/seller/products.php?error=" . urlencode("Produk tidak ditemukan atau bukan milik kamu."));
    exit;
  }

  if (in_array($product['product_status'], ['reserved', 'sold'])) {
    header("Location: " . BASE_URL . "/seller/products.php?error=" . urlencode("Produk yang sedang transaksi atau sudah terjual tidak bisa dinonaktifkan."));
    exit;
  }

  $stmt = $pdo->prepare("
        UPDATE products 
        SET product_status = 'inactive'
        WHERE id = ? AND seller_id = ?
    ");

  $stmt->execute([$productId, $sellerId]);

  header("Location: " . BASE_URL . "/seller/products.php?success=" . urlencode("Produk berhasil dinonaktifkan."));
  exit;
} catch (PDOException $e) {
  header("Location: " . BASE_URL . "/seller/products.php?error=" . urlencode("Gagal menonaktifkan produk: " . $e->getMessage()));
  exit;
}
