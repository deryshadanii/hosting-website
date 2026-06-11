<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';

requireRole('buyer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: " . BASE_URL . "/buyer/marketplace.php");
  exit;
}

$buyerId = currentUserId();
$productId = $_POST['product_id'] ?? '';
$offeredPrice = $_POST['offered_price'] ?? '';

if ($productId === '' || $offeredPrice === '') {
  header("Location: " . BASE_URL . "/buyer/marketplace.php?error=" . urlencode("Data nego tidak lengkap."));
  exit;
}

if (!is_numeric($offeredPrice) || $offeredPrice <= 0) {
  header("Location: " . BASE_URL . "/buyer/negotiation_create.php?product_id=" . urlencode($productId) . "&error=" . urlencode("Harga tawaran harus berupa angka lebih dari 0."));
  exit;
}

try {
  $stmt = $pdo->prepare("
        SELECT * 
        FROM products 
        WHERE id = ? 
          AND product_status = 'available'
        LIMIT 1
    ");

  $stmt->execute([$productId]);
  $product = $stmt->fetch();

  if (!$product) {
    header("Location: " . BASE_URL . "/buyer/marketplace.php?error=" . urlencode("Produk tidak tersedia."));
    exit;
  }

  if ($buyerId == $product['seller_id']) {
    header("Location: " . BASE_URL . "/buyer/product_detail.php?id=" . urlencode($productId) . "&error=" . urlencode("Kamu tidak bisa menawar produk sendiri."));
    exit;
  }

  if ($offeredPrice >= $product['price']) {
    header("Location: " . BASE_URL . "/buyer/negotiation_create.php?product_id=" . urlencode($productId) . "&error=" . urlencode("Harga tawaran harus lebih rendah dari harga awal. Jika setuju dengan harga awal, gunakan tombol Beli Sekarang."));
    exit;
  }

  $checkPending = $pdo->prepare("
        SELECT id 
        FROM negotiations 
        WHERE product_id = ? 
          AND buyer_id = ? 
          AND status = 'pending'
        LIMIT 1
    ");

  $checkPending->execute([$productId, $buyerId]);

  if ($checkPending->fetch()) {
    header("Location: " . BASE_URL . "/buyer/product_detail.php?id=" . urlencode($productId) . "&error=" . urlencode("Kamu masih punya tawaran pending untuk produk ini."));
    exit;
  }

  $insert = $pdo->prepare("
        INSERT INTO negotiations 
        (product_id, buyer_id, seller_id, offered_price, status)
        VALUES (?, ?, ?, ?, 'pending')
    ");

  $insert->execute([
    $productId,
    $buyerId,
    $product['seller_id'],
    $offeredPrice
  ]);

  header("Location: " . BASE_URL . "/buyer/negotiations.php?success=" . urlencode("Tawaran nego berhasil dikirim ke penjual."));
  exit;
} catch (PDOException $e) {
  header("Location: " . BASE_URL . "/buyer/negotiation_create.php?product_id=" . urlencode($productId) . "&error=" . urlencode("Gagal mengirim tawaran: " . $e->getMessage()));
  exit;
}
