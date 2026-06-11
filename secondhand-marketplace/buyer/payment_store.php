<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/upload.php';

requireRole('buyer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: " . BASE_URL . "/buyer/transactions.php");
  exit;
}

$buyerId = currentUserId();

$transactionId = $_POST['transaction_id'] ?? '';
$paymentMethod = trim($_POST['payment_method'] ?? '');
$senderBank = trim($_POST['sender_bank'] ?? '');
$senderName = trim($_POST['sender_name'] ?? '');
$amount = $_POST['amount'] ?? '';

if ($transactionId === '' || $paymentMethod === '' || $senderName === '' || $amount === '') {
  header("Location: " . BASE_URL . "/buyer/payment_upload.php?transaction_id=" . urlencode($transactionId) . "&error=" . urlencode("Semua field wajib diisi."));
  exit;
}

if (!is_numeric($amount) || $amount <= 0) {
  header("Location: " . BASE_URL . "/buyer/payment_upload.php?transaction_id=" . urlencode($transactionId) . "&error=" . urlencode("Jumlah transfer tidak valid."));
  exit;
}

try {
  $stmt = $pdo->prepare("
        SELECT *
        FROM transactions
        WHERE id = ?
          AND buyer_id = ?
        LIMIT 1
    ");
  $stmt->execute([$transactionId, $buyerId]);
  $transaction = $stmt->fetch();

  if (!$transaction) {
    header("Location: " . BASE_URL . "/buyer/transactions.php?error=" . urlencode("Transaksi tidak ditemukan."));
    exit;
  }

  if (!in_array($transaction['status'], ['pending_payment', 'payment_rejected'])) {
    header("Location: " . BASE_URL . "/buyer/transaction_detail.php?id=" . urlencode($transactionId) . "&error=" . urlencode("Transaksi ini tidak bisa upload pembayaran."));
    exit;
  }

  if ((float) $amount != (float) $transaction['total_amount']) {
    header("Location: " . BASE_URL . "/buyer/payment_upload.php?transaction_id=" . urlencode($transactionId) . "&error=" . urlencode("Jumlah transfer harus sama dengan total pembayaran."));
    exit;
  }

  $checkPending = $pdo->prepare("
        SELECT id 
        FROM payments 
        WHERE transaction_id = ?
          AND status = 'pending'
        LIMIT 1
    ");
  $checkPending->execute([$transactionId]);

  if ($checkPending->fetch()) {
    header("Location: " . BASE_URL . "/buyer/transaction_detail.php?id=" . urlencode($transactionId) . "&error=" . urlencode("Masih ada pembayaran yang menunggu verifikasi."));
    exit;
  }

  $checkVerified = $pdo->prepare("
        SELECT id 
        FROM payments 
        WHERE transaction_id = ?
          AND status = 'verified'
        LIMIT 1
    ");
  $checkVerified->execute([$transactionId]);

  if ($checkVerified->fetch()) {
    header("Location: " . BASE_URL . "/buyer/transaction_detail.php?id=" . urlencode($transactionId) . "&error=" . urlencode("Pembayaran transaksi ini sudah diverifikasi."));
    exit;
  }

  $upload = uploadImage($_FILES['proof_image'] ?? null, '../public/uploads/payments');

  if (!$upload['success']) {
    header("Location: " . BASE_URL . "/buyer/payment_upload.php?transaction_id=" . urlencode($transactionId) . "&error=" . urlencode($upload['message']));
    exit;
  }

  $proofPath = 'public/uploads/payments/' . $upload['file_name'];

  $pdo->beginTransaction();

  $insert = $pdo->prepare("
        INSERT INTO payments (
            transaction_id,
            payment_method,
            sender_bank,
            sender_name,
            amount,
            proof_image,
            status
        ) VALUES (?, ?, ?, ?, ?, ?, 'pending')
    ");

  $insert->execute([
    $transactionId,
    $paymentMethod,
    $senderBank,
    $senderName,
    $amount,
    $proofPath
  ]);

  $updateTransaction = $pdo->prepare("
        UPDATE transactions
        SET status = 'waiting_verification'
        WHERE id = ?
          AND buyer_id = ?
    ");

  $updateTransaction->execute([$transactionId, $buyerId]);

  $pdo->commit();

  header("Location: " . BASE_URL . "/buyer/transaction_detail.php?id=" . $transactionId . "&success=" . urlencode("Bukti pembayaran berhasil diupload. Menunggu verifikasi admin."));
  exit;
} catch (PDOException $e) {
  if ($pdo->inTransaction()) {
    $pdo->rollBack();
  }

  header("Location: " . BASE_URL . "/buyer/payment_upload.php?transaction_id=" . urlencode($transactionId) . "&error=" . urlencode("Gagal upload pembayaran: " . $e->getMessage()));
  exit;
}
