<?php
require_once '../config/database.php';
require_once '../helpers/auth.php';
require_once '../helpers/format.php';

requireRole('admin');

$keyword = trim($_GET['keyword'] ?? '');
$role = $_GET['role'] ?? '';

$sql = "
    SELECT *
    FROM users
    WHERE 1=1
";

$params = [];

if ($keyword !== '') {
  $sql .= " AND (name LIKE ? OR email LIKE ? OR phone LIKE ?)";
  $params[] = "%{$keyword}%";
  $params[] = "%{$keyword}%";
  $params[] = "%{$keyword}%";
}

if ($role !== '') {
  $sql .= " AND role = ?";
  $params[] = $role;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola User</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>

<body>
  <?php include '../partials/header.php'; ?>

<div class="container">
    <h1>Kelola User</h1>
    <p>Admin dapat memantau akun pembeli, penjual, dan admin.</p>

    <?php if ($success) : ?>
      <div class="alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error) : ?>
      <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <p>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/dashboard.php">Kembali ke Dashboard</a>
    </p>

    <div class="search-box">
      <form method="GET" action="">
        <input
          type="text"
          name="keyword"
          placeholder="Cari nama, email, atau no HP..."
          value="<?= htmlspecialchars($keyword) ?>">

        <select name="role">
          <option value="">Semua Role</option>
          <option value="buyer" <?= $role === 'buyer' ? 'selected' : '' ?>>Pembeli</option>
          <option value="seller" <?= $role === 'seller' ? 'selected' : '' ?>>Penjual</option>
          <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
        </select>

        <button type="submit">Filter</button>
        <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/users.php">Reset</a>
      </form>
    </div>

    <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Nama</th>
          <th>Email</th>
          <th>No. HP</th>
          <th>Alamat</th>
          <th>Role</th>
          <th>Status</th>
          <th>Tanggal Daftar</th>
          <th>Aksi</th>
        </tr>
      </thead>

      <tbody>
        <?php if (count($users) > 0) : ?>
          <?php foreach ($users as $user) : ?>
            <tr>
              <td><?= htmlspecialchars($user['name']) ?></td>
              <td><?= htmlspecialchars($user['email']) ?></td>
              <td><?= $user['phone'] ? htmlspecialchars($user['phone']) : '-' ?></td>
              <td><?= $user['address'] ? nl2br(htmlspecialchars($user['address'])) : '-' ?></td>
              <td><span class="badge"><?= statusLabel($user['role']) ?></span></td>
              <td><span class="badge"><?= statusLabel($user['status']) ?></span></td>
              <td><?= formatTanggal($user['created_at']) ?></td>
              <td>
                <?php if ($user['id'] == currentUserId()) : ?>
                  <span class="badge">Akun sedang dipakai</span>
                <?php else : ?>
                  <?php if ($user['status'] === 'active') : ?>
                    <form action="<?= BASE_URL ?>/admin/user_status.php" method="POST" onsubmit="return confirm('Nonaktifkan user ini?')">
                      <input type="hidden" name="id" value="<?= $user['id'] ?>">
                      <input type="hidden" name="status" value="inactive">
                      <button type="submit" class="btn-danger">Nonaktifkan</button>
                    </form>
                  <?php else : ?>
                    <form action="<?= BASE_URL ?>/admin/user_status.php" method="POST" onsubmit="return confirm('Aktifkan kembali user ini?')">
                      <input type="hidden" name="id" value="<?= $user['id'] ?>">
                      <input type="hidden" name="status" value="active">
                      <button type="submit">Aktifkan</button>
                    </form>
                  <?php endif; ?>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else : ?>
          <tr>
            <td colspan="8">Data user tidak ditemukan.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
  <?php include '../partials/footer.php'; ?>
</body>

</html>