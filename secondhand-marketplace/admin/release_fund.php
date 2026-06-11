<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: " . BASE_URL . "/admin/escrow.php");
  exit;
}

$adminId = currentUserId();
$escrowId = $_POST['escrow_id'] ?? '';
$note = trim($_POST['note'] ?? '');

if ($escrowId === '') {
  header("Location: " . BASE_URL . "/admin/escrow.php?error=" . urlencode("ID rekber tidak ditemukan."));
  exit;
}

try {
  $pdo->beginTransaction();

  $stmt = $pdo->prepare("
        SELECT 
            e.*,
            t.id AS transaction_id,
            t.product_id,
            t.status AS transaction_status,
            t.total_amount
        FROM escrow_logs e
        LEFT JOIN transactions t ON e.transaction_id = t.id
        WHERE e.id = ?
        LIMIT 1
    ");

  $stmt->execute([$escrowId]);
  $escrow = $stmt->fetch();

  if (!$escrow) {
    $pdo->rollBack();
    header("Location: " . BASE_URL . "/admin/escrow.php?error=" . urlencode("Data rekber tidak ditemukan."));
    exit;
  }

  if ($escrow['status'] !== 'held') {
    $pdo->rollBack();
    header("Location: " . BASE_URL . "/admin/escrow.php?error=" . urlencode("Dana rekber ini sudah pernah diproses."));
    exit;
  }

  if ($escrow['transaction_status'] !== 'delivered') {
    $pdo->rollBack();
    header("Location: " . BASE_URL . "/admin/escrow.php?error=" . urlencode("Dana hanya bisa dicairkan setelah barang diterima pembeli."));
    exit;
  }

  if ((float) $escrow['amount'] != (float) $escrow['total_amount']) {
    $pdo->rollBack();
    header("Location: " . BASE_URL . "/admin/escrow.php?error=" . urlencode("Nominal rekber tidak sesuai dengan total transaksi."));
    exit;
  }

  $releaseNote = $note !== ''
    ? $note
    : 'Dana dicairkan ke penjual karena barang sudah diterima pembeli.';

  $updateEscrow = $pdo->prepare("
    UPDATE escrow_logs
    SET 
        status = 'released',
        note = ?,
        handled_by = ?,
        released_at = NOW()
    WHERE id = ?
      AND status = 'held'
");

  $updateEscrow->execute([
    $releaseNote,
    $adminId,
    $escrowId
  ]);

  if ($updateEscrow->rowCount() < 1) {
    $pdo->rollBack();
    header("Location: " . BASE_URL . "/admin/escrow.php?error=" . urlencode("Gagal memperbarui status rekber."));
    exit;
  }

  $updateTransaction = $pdo->prepare("
        UPDATE transactions
        SET 
            status = 'completed',
            completed_at = NOW()
        WHERE id = ?
          AND status = 'delivered'
    ");

  $updateTransaction->execute([
    $escrow['transaction_id']
  ]);

  if ($updateTransaction->rowCount() < 1) {
    $pdo->rollBack();
    header("Location: " . BASE_URL . "/admin/escrow.php?error=" . urlencode("Gagal memperbarui status transaksi."));
    exit;
  }

  $updateProduct = $pdo->prepare("
        UPDATE products
        SET product_status = 'sold'
        WHERE id = ?
    ");

  $updateProduct->execute([
    $escrow['product_id']
  ]);

  $insertActivity = $pdo->prepare("
        INSERT INTO activity_logs (
            user_id,
            action,
            description
        ) VALUES (?, ?, ?)
    ");

  $insertActivity->execute([
    $adminId,
    'release_fund',
    'Admin mencairkan dana rekber untuk transaksi ID ' . $escrow['transaction_id']
  ]);

  $pdo->commit();

  header("Location: " . BASE_URL . "/admin/escrow.php?success=" . urlencode("Dana berhasil dicairkan. Transaksi selesai dan produk menjadi terjual."));
  exit;
} catch (PDOException $e) {
  if ($pdo->inTransaction()) {
    $pdo->rollBack();
  }

  header("Location: " . BASE_URL . "/admin/escrow.php?error=" . urlencode("Gagal mencairkan dana: " . $e->getMessage()));
  exit;
}
