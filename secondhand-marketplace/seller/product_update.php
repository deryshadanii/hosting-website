<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/upload.php';

requireRole('seller');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: " . BASE_URL . "/seller/products.php");
  exit;
}

$sellerId = currentUserId();

$productId = $_POST['id'] ?? '';
$name = trim($_POST['name'] ?? '');
$categoryId = $_POST['category_id'] ?? '';
$price = $_POST['price'] ?? '';
$conditionStatus = $_POST['condition_status'] ?? '';
$productStatus = $_POST['product_status'] ?? '';
$description = trim($_POST['description'] ?? '');

$allowedConditions = ['new', 'like_new', 'good', 'fair', 'damaged'];
$allowedStatuses = ['available', 'inactive'];

if ($productId === '' || $name === '' || $categoryId === '' || $price === '' || $conditionStatus === '' || $productStatus === '' || $description === '') {
  header("Location: " . BASE_URL . "/seller/product_edit.php?id=" . urlencode($productId) . "&error=" . urlencode("Semua field wajib diisi."));
  exit;
}

if (!is_numeric($price) || $price <= 0) {
  header("Location: " . BASE_URL . "/seller/product_edit.php?id=" . urlencode($productId) . "&error=" . urlencode("Harga harus berupa angka lebih dari 0."));
  exit;
}

if (!in_array($conditionStatus, $allowedConditions)) {
  header("Location: " . BASE_URL . "/seller/product_edit.php?id=" . urlencode($productId) . "&error=" . urlencode("Kondisi barang tidak valid."));
  exit;
}

if (!in_array($productStatus, $allowedStatuses)) {
  header("Location: " . BASE_URL . "/seller/product_edit.php?id=" . urlencode($productId) . "&error=" . urlencode("Status produk tidak valid."));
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
    header("Location: " . BASE_URL . "/seller/products.php?error=" . urlencode("Produk yang sedang transaksi atau sudah terjual tidak bisa diedit."));
    exit;
  }

  $checkCategory = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
  $checkCategory->execute([$categoryId]);

  if (!$checkCategory->fetch()) {
    header("Location: " . BASE_URL . "/seller/product_edit.php?id=" . urlencode($productId) . "&error=" . urlencode("Kategori tidak ditemukan."));
    exit;
  }

  $pdo->beginTransaction();

  $stmt = $pdo->prepare("
        UPDATE products
        SET 
            category_id = ?,
            name = ?,
            price = ?,
            description = ?,
            condition_status = ?,
            product_status = ?
        WHERE id = ? AND seller_id = ?
    ");

  $stmt->execute([
    $categoryId,
    $name,
    $price,
    $description,
    $conditionStatus,
    $productStatus,
    $productId,
    $sellerId
  ]);

  if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE) {
    $upload = uploadImage($_FILES['product_image'], '../public/uploads/products');

    if (!$upload['success']) {
      $pdo->rollBack();
      header("Location: " . BASE_URL . "/seller/product_edit.php?id=" . urlencode($productId) . "&error=" . urlencode($upload['message']));
      exit;
    }

    $oldImagesStmt = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ?");
    $oldImagesStmt->execute([$productId]);
    $oldImages = $oldImagesStmt->fetchAll();

    foreach ($oldImages as $oldImage) {
      $oldPath = '../' . $oldImage['image_path'];

      if (file_exists($oldPath)) {
        unlink($oldPath);
      }
    }

    $deleteImages = $pdo->prepare("DELETE FROM product_images WHERE product_id = ?");
    $deleteImages->execute([$productId]);

    $newImagePath = 'public/uploads/products/' . $upload['file_name'];

    $insertImage = $pdo->prepare("
            INSERT INTO product_images (product_id, image_path)
            VALUES (?, ?)
        ");

    $insertImage->execute([
      $productId,
      $newImagePath
    ]);
  }

  $pdo->commit();

  header("Location: " . BASE_URL . "/seller/products.php?success=" . urlencode("Produk berhasil diperbarui."));
  exit;
} catch (PDOException $e) {
  if ($pdo->inTransaction()) {
    $pdo->rollBack();
  }

  header("Location: " . BASE_URL . "/seller/product_edit.php?id=" . urlencode($productId) . "&error=" . urlencode("Gagal memperbarui produk: " . $e->getMessage()));
  exit;
}
