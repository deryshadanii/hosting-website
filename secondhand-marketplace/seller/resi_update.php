<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';

requireRole('seller');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: " . BASE_URL . "/seller/orders.php");
  exit;
}

$sellerId = currentUserId();

$transactionId = $_POST['transaction_id'] ?? '';
$courier = trim($_POST['courier'] ?? '');
$trackingNumber = trim($_POST['tracking_number'] ?? '');

$allowedCouriers = ['JNE', 'J&T', 'SiCepat', 'Anteraja'];

if ($transactionId === '' || $courier === '' || $trackingNumber === '') {
  header("Location: " . BASE_URL . "/seller/input_resi.php?transaction_id=" . urlencode($transactionId) . "&error=" . urlencode("Kurir dan nomor resi wajib diisi."));
  exit;
}

if (!in_array($courier, $allowedCouriers)) {
  header("Location: " . BASE_URL . "/seller/input_resi.php?transaction_id=" . urlencode($transactionId) . "&error=" . urlencode("Kurir tidak valid."));
  exit;
}

if (strlen($trackingNumber) < 5) {
  header("Location: " . BASE_URL . "/seller/input_resi.php?transaction_id=" . urlencode($transactionId) . "&error=" . urlencode("Nomor resi terlalu pendek."));
  exit;
}

try {
  $pdo->beginTransaction();

  $stmt = $pdo->prepare("
        SELECT *
        FROM transactions
        WHERE id = ?
          AND seller_id = ?
        LIMIT 1
    ");

  $stmt->execute([$transactionId, $sellerId]);
  $transaction = $stmt->fetch();

  if (!$transaction) {
    $pdo->rollBack();
    header("Location: " . BASE_URL . "/seller/orders.php?error=" . urlencode("Transaksi tidak ditemukan."));
    exit;
  }

  if ($transaction['status'] !== 'escrow') {
    $pdo->rollBack();
    header("Location: " . BASE_URL . "/seller/orders.php?error=" . urlencode("Resi hanya bisa diinput untuk transaksi yang sudah masuk rekber."));
    exit;
  }

  $update = $pdo->prepare("
        UPDATE transactions
        SET 
            courier = ?,
            tracking_number = ?,
            status = 'shipped',
            shipped_at = NOW()
        WHERE id = ?
          AND seller_id = ?
          AND status = 'escrow'
    ");

  $update->execute([
    $courier,
    $trackingNumber,
    $transactionId,
    $sellerId
  ]);

  if ($update->rowCount() < 1) {
    $pdo->rollBack();
    header("Location: " . BASE_URL . "/seller/orders.php?error=" . urlencode("Gagal memperbarui resi. Status transaksi mungkin sudah berubah."));
    exit;
  }

  $pdo->commit();

  header("Location: " . BASE_URL . "/seller/orders.php?success=" . urlencode("Nomor resi berhasil disimpan. Status transaksi berubah menjadi dikirim."));
  exit;
} catch (PDOException $e) {
  if ($pdo->inTransaction()) {
    $pdo->rollBack();
  }

  header("Location: " . BASE_URL . "/seller/input_resi.php?transaction_id=" . urlencode($transactionId) . "&error=" . urlencode("Gagal menyimpan resi: " . $e->getMessage()));
  exit;
}
