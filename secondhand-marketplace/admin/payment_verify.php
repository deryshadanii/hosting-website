<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: " . BASE_URL . "/admin/payments.php");
  exit;
}

$adminId = currentUserId();
$paymentId = $_POST['payment_id'] ?? '';
$action = $_POST['action'] ?? '';
$adminNote = trim($_POST['admin_note'] ?? '');

$allowedActions = ['verified', 'rejected'];

if ($paymentId === '' || !in_array($action, $allowedActions)) {
  header("Location: " . BASE_URL . "/admin/payments.php?error=" . urlencode("Data verifikasi tidak valid."));
  exit;
}

try {
  $pdo->beginTransaction();

  $stmt = $pdo->prepare("
        SELECT 
            pay.*,
            t.total_amount,
            t.status AS transaction_status
        FROM payments pay
        LEFT JOIN transactions t ON pay.transaction_id = t.id
        WHERE pay.id = ?
        LIMIT 1
    ");

  $stmt->execute([$paymentId]);
  $payment = $stmt->fetch();

  if (!$payment) {
    $pdo->rollBack();
    header("Location: " . BASE_URL . "/admin/payments.php?error=" . urlencode("Data pembayaran tidak ditemukan."));
    exit;
  }

  if ($payment['status'] !== 'pending') {
    $pdo->rollBack();
    header("Location: " . BASE_URL . "/admin/payment_detail.php?id=" . urlencode($paymentId) . "&error=" . urlencode("Pembayaran ini sudah diproses."));
    exit;
  }

  if ($payment['transaction_status'] !== 'waiting_verification') {
    $pdo->rollBack();
    header("Location: " . BASE_URL . "/admin/payment_detail.php?id=" . urlencode($paymentId) . "&error=" . urlencode("Status transaksi tidak valid untuk verifikasi pembayaran."));
    exit;
  }

  if ($action === 'verified') {
    if ((float) $payment['amount'] != (float) $payment['total_amount']) {
      $pdo->rollBack();
      header("Location: " . BASE_URL . "/admin/payment_detail.php?id=" . urlencode($paymentId) . "&error=" . urlencode("Nominal transfer tidak sesuai total transaksi."));
      exit;
    }

    $updatePayment = $pdo->prepare("
            UPDATE payments
            SET 
                status = 'verified',
                admin_note = ?,
                verified_by = ?,
                verified_at = NOW()
            WHERE id = ?
        ");

    $updatePayment->execute([
      $adminNote,
      $adminId,
      $paymentId
    ]);

    $updateTransaction = $pdo->prepare("
            UPDATE transactions
            SET status = 'escrow'
            WHERE id = ?
        ");

    $updateTransaction->execute([
      $payment['transaction_id']
    ]);

    $insertEscrow = $pdo->prepare("
            INSERT INTO escrow_logs (
                transaction_id,
                amount,
                status,
                note,
                handled_by
            ) VALUES (?, ?, 'held', ?, ?)
        ");

    $insertEscrow->execute([
      $payment['transaction_id'],
      $payment['total_amount'],
      $adminNote !== '' ? $adminNote : 'Pembayaran valid. Dana ditahan di rekber.',
      $adminId
    ]);

    $pdo->commit();

    header("Location: " . BASE_URL . "/admin/payments.php?success=" . urlencode("Pembayaran berhasil diverifikasi. Dana masuk status rekber."));
    exit;
  }

  if ($action === 'rejected') {
    if ($adminNote === '') {
      $pdo->rollBack();
      header("Location: " . BASE_URL . "/admin/payment_detail.php?id=" . urlencode($paymentId) . "&error=" . urlencode("Alasan penolakan wajib diisi."));
      exit;
    }

    $updatePayment = $pdo->prepare("
            UPDATE payments
            SET 
                status = 'rejected',
                admin_note = ?,
                verified_by = ?,
                verified_at = NOW()
            WHERE id = ?
        ");

    $updatePayment->execute([
      $adminNote,
      $adminId,
      $paymentId
    ]);

    $updateTransaction = $pdo->prepare("
            UPDATE transactions
            SET status = 'payment_rejected'
            WHERE id = ?
        ");

    $updateTransaction->execute([
      $payment['transaction_id']
    ]);

    $pdo->commit();

    header("Location: " . BASE_URL . "/admin/payments.php?success=" . urlencode("Pembayaran berhasil ditolak."));
    exit;
  }
} catch (PDOException $e) {
  if ($pdo->inTransaction()) {
    $pdo->rollBack();
  }

  header("Location: " . BASE_URL . "/admin/payments.php?error=" . urlencode("Gagal memproses pembayaran: " . $e->getMessage()));
  exit;
}
