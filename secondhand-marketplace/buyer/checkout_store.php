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
$negotiationId = $_POST['negotiation_id'] ?? null;
$buyerName = trim($_POST['buyer_name'] ?? '');
$buyerPhone = trim($_POST['buyer_phone'] ?? '');
$buyerAddress = trim($_POST['buyer_address'] ?? '');
$courier = $_POST['courier'] ?? '';

$couriers = [
  'JNE' => 15000,
  'J&T' => 14000,
  'SiCepat' => 13000,
  'Anteraja' => 12000
];

if ($productId === '' || $buyerName === '' || $buyerPhone === '' || $buyerAddress === '' || $courier === '') {
  header("Location: " . BASE_URL . "/buyer/checkout.php?product_id=" . urlencode($productId) . "&error=" . urlencode("Semua field wajib diisi."));
  exit;
}

if (!array_key_exists($courier, $couriers)) {
  header("Location: " . BASE_URL . "/buyer/checkout.php?product_id=" . urlencode($productId) . "&error=" . urlencode("Kurir tidak valid."));
  exit;
}

try {
  $pdo->beginTransaction();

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
    $pdo->rollBack();
    header("Location: " . BASE_URL . "/buyer/marketplace.php?error=" . urlencode("Produk sudah tidak tersedia."));
    exit;
  }

  if ($buyerId == $product['seller_id']) {
    $pdo->rollBack();
    header("Location: " . BASE_URL . "/buyer/product_detail.php?id=" . urlencode($productId) . "&error=" . urlencode("Kamu tidak bisa membeli produk sendiri."));
    exit;
  }

  $finalPrice = $product['price'];
  $validNegotiationId = null;

  if ($negotiationId !== null && $negotiationId !== '') {
    $negoStmt = $pdo->prepare("
            SELECT *
            FROM negotiations
            WHERE id = ?
              AND product_id = ?
              AND buyer_id = ?
              AND status = 'accepted'
            LIMIT 1
        ");

    $negoStmt->execute([
      $negotiationId,
      $productId,
      $buyerId
    ]);

    $negotiation = $negoStmt->fetch();

    if (!$negotiation) {
      $pdo->rollBack();
      header("Location: " . BASE_URL . "/buyer/negotiations.php?error=" . urlencode("Data nego tidak valid."));
      exit;
    }

    $finalPrice = $negotiation['offered_price'];
    $validNegotiationId = $negotiation['id'];
  }

  $shippingCost = $couriers[$courier];
  $totalAmount = $finalPrice + $shippingCost;

  $transactionCode = 'TRX-' . date('YmdHis') . '-' . rand(100, 999);

  $insert = $pdo->prepare("
        INSERT INTO transactions (
            transaction_code,
            product_id,
            buyer_id,
            seller_id,
            negotiation_id,
            final_price,
            shipping_cost,
            total_amount,
            buyer_name,
            buyer_phone,
            buyer_address,
            courier,
            status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending_payment')
    ");

  $insert->execute([
    $transactionCode,
    $productId,
    $buyerId,
    $product['seller_id'],
    $validNegotiationId,
    $finalPrice,
    $shippingCost,
    $totalAmount,
    $buyerName,
    $buyerPhone,
    $buyerAddress,
    $courier
  ]);

  $transactionId = $pdo->lastInsertId();

  $updateProduct = $pdo->prepare("
        UPDATE products
        SET product_status = 'reserved'
        WHERE id = ?
          AND product_status = 'available'
    ");

  $updateProduct->execute([$productId]);

  if ($updateProduct->rowCount() < 1) {
    $pdo->rollBack();
    header("Location: " . BASE_URL . "/buyer/marketplace.php?error=" . urlencode("Produk sudah tidak tersedia."));
    exit;
  }

  $pdo->commit();

  header("Location: " . BASE_URL . "/buyer/transaction_detail.php?id=" . $transactionId . "&success=" . urlencode("Transaksi berhasil dibuat. Silakan lanjutkan pembayaran."));
  exit;
} catch (PDOException $e) {
  if ($pdo->inTransaction()) {
    $pdo->rollBack();
  }

  header("Location: " . BASE_URL . "/buyer/checkout.php?product_id=" . urlencode($productId) . "&error=" . urlencode("Gagal membuat transaksi: " . $e->getMessage()));
  exit;
}
