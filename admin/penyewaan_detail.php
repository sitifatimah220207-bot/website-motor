<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

// Ambil ID penyewaan dari URL
$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Ambil detail penyewaan
$stmt = $pdo->prepare("SELECT p.*, u.nama as penyewa_nama, u.email as penyewa_email, u.no_tlpn as penyewa_tlpn, 
                        m.merk, m.tipe_cc, m.no_plat, m.photo as motor_photo 
                        FROM penyewaan p 
                        LEFT JOIN users u ON p.penyewa_id = u.id 
                        LEFT JOIN motor m ON p.motor_id = m.id 
                        WHERE p.id = ?");
$stmt->execute([$id]);
$penyewaan = $stmt->fetch();

// Jika data tidak ditemukan
if (!$penyewaan) {
    header("Location: penyewaan.php?error=notfound");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Penyewaan - MotorRental</title>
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
          <a class="nav-link" href="transaksi.php">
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
    <div class="card dashboard-card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h4 class="section-title mb-0">
                <i class="bi bi-calendar-check me-2"></i> Detail Penyewaan
            </h4>
            <a href="penyewaan.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Informasi Penyewaan</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <strong>ID Penyewaan:</strong> #<?= $penyewaan['id'] ?>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <strong>Tanggal Sewa:</strong> <?= date('d/m/Y', strtotime($penyewaan['tanggal_sewa'])) ?>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <strong>Tanggal Kembali:</strong> <?= date('d/m/Y', strtotime($penyewaan['tanggal_kembali'])) ?>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <strong>Durasi:</strong> <?= $penyewaan['durasi'] ?> jam
                                </div>
                                <div class="col-md-12 mb-2">
                                    <strong>Status:</strong> 
                                    <span class="badge bg-<?= 
                                        $penyewaan['status'] == 'Menunggu' ? 'warning' : 
                                        ($penyewaan['status'] == 'Disetujui' ? 'success' : 
                                        ($penyewaan['status'] == 'Ditolak' ? 'danger' : 'info')) 
                                    ?>">
                                        <?= $penyewaan['status'] ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Informasi Penyewa</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <strong>Nama:</strong> <?= htmlspecialchars($penyewaan['penyewa_nama']) ?>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <strong>Email:</strong> <?= htmlspecialchars($penyewaan['penyewa_email']) ?>
                                </div>
                                <div class="col-md-12 mb-2">
                                    <strong>No. Telepon:</strong> <?= htmlspecialchars($penyewaan['penyewa_tlpn']) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Informasi Motor</h5>
                        </div>
                        <div class="card-body text-center">
                            <?php if(!empty($penyewaan['motor_photo'])): ?>
                                <img src="../uploads/motor/<?= htmlspecialchars($penyewaan['motor_photo']) ?>" class="img-fluid rounded mb-3" style="max-height: 200px; object-fit: cover;">
                            <?php else: ?>
                                <div class="bg-light rounded d-flex align-items-center justify-content-center mb-3" style="height: 200px;">
                                    <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                                </div>
                            <?php endif; ?>
                            
                            <h5><?= htmlspecialchars($penyewaan['merk']) ?></h5>
                            <p class="mb-1"><?= htmlspecialchars($penyewaan['tipe_cc']) ?> cc</p>
                            <p class="mb-0"><strong>No. Plat:</strong> <?= htmlspecialchars($penyewaan['no_plat']) ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>