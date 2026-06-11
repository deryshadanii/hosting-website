<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';

requireRole('seller');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: " . BASE_URL . "/seller/negotiations.php");
  exit;
}

$sellerId = currentUserId();
$negotiationId = $_POST['id'] ?? '';
$action = $_POST['action'] ?? '';
$sellerNote = trim($_POST['seller_note'] ?? '');

$allowedActions = ['accepted', 'rejected'];

if ($negotiationId === '' || !in_array($action, $allowedActions)) {
  header("Location: " . BASE_URL . "/seller/negotiations.php?error=" . urlencode("Data aksi tidak valid."));
  exit;
}

try {
  $stmt = $pdo->prepare("
        SELECT 
            n.*,
            p.product_status
        FROM negotiations n
        LEFT JOIN products p ON n.product_id = p.id
        WHERE n.id = ?
          AND n.seller_id = ?
        LIMIT 1
    ");

  $stmt->execute([$negotiationId, $sellerId]);
  $negotiation = $stmt->fetch();

  if (!$negotiation) {
    header("Location: " . BASE_URL . "/seller/negotiations.php?error=" . urlencode("Data nego tidak ditemukan."));
    exit;
  }

  if ($negotiation['status'] !== 'pending') {
    header("Location: " . BASE_URL . "/seller/negotiations.php?error=" . urlencode("Tawaran ini sudah diproses sebelumnya."));
    exit;
  }

  if ($negotiation['product_status'] !== 'available') {
    header("Location: " . BASE_URL . "/seller/negotiations.php?error=" . urlencode("Produk sudah tidak tersedia."));
    exit;
  }

  $pdo->beginTransaction();

  $update = $pdo->prepare("
        UPDATE negotiations
        SET 
            status = ?,
            seller_note = ?
        WHERE id = ?
          AND seller_id = ?
    ");

  $update->execute([
    $action,
    $sellerNote,
    $negotiationId,
    $sellerId
  ]);

  if ($action === 'accepted') {
    $rejectOthers = $pdo->prepare("
            UPDATE negotiations
            SET 
                status = 'rejected',
                seller_note = 'Ditolak otomatis karena penjual menerima tawaran lain.'
            WHERE product_id = ?
              AND id != ?
              AND status = 'pending'
        ");

    $rejectOthers->execute([
      $negotiation['product_id'],
      $negotiationId
    ]);
  }

  $pdo->commit();

  $message = $action === 'accepted'
    ? "Tawaran berhasil diterima."
    : "Tawaran berhasil ditolak.";

  header("Location: " . BASE_URL . "/seller/negotiations.php?success=" . urlencode($message));
  exit;
} catch (PDOException $e) {
  if ($pdo->inTransaction()) {
    $pdo->rollBack();
  }

  header("Location: " . BASE_URL . "/seller/negotiations.php?error=" . urlencode("Gagal memproses nego: " . $e->getMessage()));
  exit;
}
