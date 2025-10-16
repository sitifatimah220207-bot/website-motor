<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

// Cek apakah tabel transaksi sudah ada
try {
    $result = $pdo->query("SELECT 1 FROM transaksi LIMIT 1");
    $tableExists = true;
} catch (Exception $e) {
    $tableExists = false;
}

// Ambil semua data transaksi jika tabel ada
if ($tableExists) {
    $stmt = $pdo->prepare("SELECT t.*, u.nama as penyewa_nama, m.merk, m.no_plat FROM transaksi t 
                        LEFT JOIN users u ON t.penyewa_id = u.id 
                        LEFT JOIN motor m ON t.motor_id = m.id 
                        ORDER BY t.tanggal_transaksi DESC");
    $stmt->execute();
    $transaksis = $stmt->fetchAll();
} else {
    $transaksis = [];
}

// Update status transaksi
if (isset($_POST['update_status']) && $tableExists) {
    $id = $_POST['id'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE transaksi SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    
    header("Location: transaksi.php?success=status");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Transaksi - MotorRental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container-fluid">
    <a class="navbar-brand d-flex align-items-center" href="admin.php">
        <i class="bi bi-motorcycle me-2"></i> MotorRental - Admin
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" 
      aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link" href="admin.php">
            <i class="bi bi-speedometer2 me-1"></i> Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="users.php">
            <i class="bi bi-people me-1"></i> Data User
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="motor.php">
            <i class="bi bi-motorcycle me-1"></i> Data Motor
          </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="pembayaran.php">
            <i class="bi bi-credit-card me-1"></i> Data Pembayaran
            </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="tarif.php">
            <i class="bi bi-cash me-1"></i> Tarif Rental
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="penyewaan.php">
            <i class="bi bi-calendar-check me-1"></i> Data Penyewaan
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="transaksi.php">
            <i class="bi bi-credit-card me-1"></i> Transaksi
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="laporan.php">
            <i class="bi bi-file-earmark-text me-1"></i> Laporan Penyewaan
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-danger" href="../auth/logout.php">
            <i class="bi bi-box-arrow-right me-1"></i> Logout
          </a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<div class="container py-4">
    <?php if (!$tableExists): ?>
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle me-2"></i>
        <strong>Tabel transaksi belum ada!</strong> Silakan buat tabel terlebih dahulu.
        <br><a href="create_tables.php" class="btn btn-sm btn-warning mt-2">
            <i class="bi bi-database-add me-1"></i> Buat Tabel Sekarang
        </a>
    </div>
    <?php endif; ?>
    
    <div class="card dashboard-card">
        <div class="card-header bg-white">
            <h4 class="section-title mb-0">
                <i class="bi bi-credit-card me-2"></i> Data Transaksi
            </h4>
        </div>
        <div class="card-body p-0">
            <?php if (isset($_GET['success']) && $_GET['success'] == 'status'): ?>
                <div class="alert alert-success m-3">
                    <i class="bi bi-check-circle me-2"></i>Status transaksi berhasil diperbarui!
                </div>
            <?php endif; ?>
            
            <?php if ($tableExists && count($transaksis) > 0): ?>
                <div class="table-container">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Tanggal</th>
                                <th>Penyewa</th>
                                <th>Motor</th>
                                <th>Total Bayar</th>
                                <th>Metode</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transaksis as $transaksi): ?>
                            <tr>
                                <td><?= $transaksi['id'] ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($transaksi['tanggal_transaksi'])) ?></td>
                                <td><?= htmlspecialchars($transaksi['penyewa_nama']) ?></td>
                                <td><?= htmlspecialchars($transaksi['merk']) ?> (<?= htmlspecialchars($transaksi['no_plat']) ?>)</td>
                                <td>Rp <?= number_format($transaksi['total_bayar'], 0, ',', '.') ?></td>
                                <td><?= htmlspecialchars($transaksi['metode_pembayaran']) ?></td>
                                <td>
                                    <form method="post" style="display: inline-block;">
                                        <input type="hidden" name="id" value="<?= $transaksi['id'] ?>">
                                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto; display: inline-block;">
                                            <option value="Pending" <?= $transaksi['status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                                            <option value="Berhasil" <?= $transaksi['status'] == 'Berhasil' ? 'selected' : '' ?>>Berhasil</option>
                                            <option value="Gagal" <?= $transaksi['status'] == 'Gagal' ? 'selected' : '' ?>>Gagal</option>
                                        </select>
                                        <input type="hidden" name="update_status" value="1">
                                    </form>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="transaksi_detail.php?id=<?= $transaksi['id'] ?>" class="btn btn-sm btn-info">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ($tableExists): ?>
                <div class="text-center py-5">
                    <i class="bi bi-credit-card text-muted" style="font-size: 4rem;"></i>
                    <h4 class="mt-3">Belum ada data transaksi</h4>
                    <p class="text-muted">Data transaksi akan muncul setelah penyewa melakukan pembayaran</p>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="bi bi-database-x text-muted" style="font-size: 4rem;"></i>
                    <h4 class="mt-3">Tabel transaksi belum dibuat</h4>
                    <p class="text-muted">Silakan buat tabel transaksi terlebih dahulu</p>
                    <a href="create_tables.php" class="btn btn-warning mt-2">
                        <i class="bi bi-database-add me-1"></i> Buat Tabel Sekarang
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>