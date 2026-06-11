<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/upload.php';

requireRole('seller');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: " . BASE_URL . "/seller/product_create.php");
  exit;
}

$sellerId = currentUserId();

$name = trim($_POST['name'] ?? '');
$categoryId = $_POST['category_id'] ?? '';
$price = $_POST['price'] ?? '';
$conditionStatus = $_POST['condition_status'] ?? '';
$description = trim($_POST['description'] ?? '');

$allowedConditions = ['new', 'like_new', 'good', 'fair', 'damaged'];

if ($name === '' || $categoryId === '' || $price === '' || $conditionStatus === '' || $description === '') {
  header("Location: " . BASE_URL . "/seller/product_create.php?error=" . urlencode("Semua field wajib diisi."));
  exit;
}

if (!is_numeric($price) || $price <= 0) {
  header("Location: " . BASE_URL . "/seller/product_create.php?error=" . urlencode("Harga harus berupa angka lebih dari 0."));
  exit;
}

if (!in_array($conditionStatus, $allowedConditions)) {
  header("Location: " . BASE_URL . "/seller/product_create.php?error=" . urlencode("Kondisi barang tidak valid."));
  exit;
}

try {
  $checkCategory = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
  $checkCategory->execute([$categoryId]);

  if (!$checkCategory->fetch()) {
    header("Location: " . BASE_URL . "/seller/product_create.php?error=" . urlencode("Kategori tidak ditemukan."));
    exit;
  }

  $upload = uploadImage($_FILES['product_image'] ?? null, '../public/uploads/products');

  if (!$upload['success']) {
    header("Location: " . BASE_URL . "/seller/product_create.php?error=" . urlencode($upload['message']));
    exit;
  }

  $imagePath = 'public/uploads/products/' . $upload['file_name'];

  $pdo->beginTransaction();

  $stmt = $pdo->prepare("
        INSERT INTO products 
        (seller_id, category_id, name, price, description, condition_status, product_status)
        VALUES (?, ?, ?, ?, ?, ?, 'available')
    ");

  $stmt->execute([
    $sellerId,
    $categoryId,
    $name,
    $price,
    $description,
    $conditionStatus
  ]);

  $productId = $pdo->lastInsertId();

  $imageStmt = $pdo->prepare("
        INSERT INTO product_images (product_id, image_path)
        VALUES (?, ?)
    ");

  $imageStmt->execute([
    $productId,
    $imagePath
  ]);

  $pdo->commit();

  header("Location: " . BASE_URL . "/seller/products.php?success=" . urlencode("Produk berhasil ditambahkan."));
  exit;
} catch (PDOException $e) {
  if ($pdo->inTransaction()) {
    $pdo->rollBack();
  }

  header("Location: " . BASE_URL . "/seller/product_create.php?error=" . urlencode("Gagal menyimpan produk: " . $e->getMessage()));
  exit;
}
