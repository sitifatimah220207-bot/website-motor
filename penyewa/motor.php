<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'penyewa') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

// Cek struktur tabel motor
try {
    $stmt = $pdo->query("DESCRIBE motor");
    $motor_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Cari kolom yang kemungkinan menyimpan nama motor
    $nama_motor_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'nama') !== false || strpos($column, 'motor') !== false) {
            $nama_motor_column = $column;
            break;
        }
    }
    
    // Jika tidak ditemukan, gunakan kolom merk dan tipe_cc sebagai nama motor
    if (empty($nama_motor_column)) {
        $nama_motor_column = 'merk'; // Default ke merk
    }
    
    // Cari kolom merek/merk
    $merek_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'merek') !== false || strpos($column, 'merk') !== false) {
            $merek_column = $column;
            break;
        }
    }
    
    // Jika tidak ditemukan, gunakan default 'merk'
    if (empty($merek_column)) {
        $merek_column = 'merk';
    }
    
    // Cari kolom tahun
    $tahun_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'tahun') !== false) {
            $tahun_column = $column;
            break;
        }
    }
    
    // Cari kolom plat nomor
    $plat_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'plat') !== false) {
            $plat_column = $column;
            break;
        }
    }
    
    // Jika tidak ditemukan, gunakan default 'no_plat'
    if (empty($plat_column)) {
        $plat_column = 'no_plat';
    }
    
    // Cari kolom harga sewa
    $harga_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'tarif_per_hari') !== false) {
            $harga_column = $column;
            break;
        }
    }
    
    // Jika tidak ditemukan, cari kolom lain yang mungkin berisi harga
    if (empty($harga_column)) {
        foreach ($motor_columns as $column) {
            if (strpos($column, 'tarif') !== false || strpos($column, 'harga') !== false || strpos($column, 'biaya') !== false) {
                $harga_column = $column;
                break;
            }
        }
    }
    
    // Jika masih tidak ditemukan, gunakan default 'tarif_per_hari'
    if (empty($harga_column)) {
        $harga_column = 'tarif_per_hari';
    }
    
    // Cari kolom foto
    $foto_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'photo') !== false || strpos($column, 'foto') !== false || strpos($column, 'gambar') !== false || strpos($column, 'image') !== false) {
            $foto_column = $column;
            break;
        }
    }
    
    // Jika tidak ditemukan, gunakan default 'photo' karena kita tahu kolom ini ada
    if (empty($foto_column)) {
        $foto_column = 'photo';
    }
    
    // Cari kolom status verifikasi
    $verification_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'verifikasi') !== false || strpos($column, 'verified') !== false || strpos($column, 'approve') !== false) {
            $verification_column = $column;
            break;
        }
    }
    
    // Cari kolom status
    $status_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'status') !== false) {
            $status_column = $column;
            break;
        }
    }
    
    // Jika tidak ditemukan, gunakan default 'status'
    if (empty($status_column)) {
        $status_column = 'status';
    }
    
    // Ambil data motor dengan status Tersedia
    $stmt = $pdo->prepare("SELECT * FROM motor WHERE status = 'Tersedia' ORDER BY id DESC");
    $stmt->execute();
    $motors = $stmt->fetchAll();
    
} catch (PDOException $e) {
    // Jika ada error, tampilkan pesan error
    $error_message = $e->getMessage();
    $motors = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Motor - MotorRental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/motor.css">
    <link rel="stylesheet" href="../assets/css/detail_motor.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container-fluid">
    <a class="navbar-brand d-flex align-items-center" href="penyewa.php">
        <i class="bi bi-motorcycle me-2"></i> MotorRental - Penyewa
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" 
      aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link" href="penyewa.php">
            <i class="bi bi-speedometer2 me-1"></i> Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="motor.php">
            <i class="bi bi-motorcycle me-1"></i> Data Motor
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="sewa_motor.php">
            <i class="bi bi-calendar-plus me-1"></i> Sewa Motor
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="riwayat_sewa.php">
            <i class="bi bi-clock-history me-1"></i> Riwayat Sewa
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="profil.php">
            <i class="bi bi-person me-1"></i> Profil Saya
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
    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <strong>Error Database:</strong> <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>
    
    <div class="card dashboard-card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h4 class="section-title mb-0">
                <i class="bi bi-motorcycle me-2"></i> Data Motor
            </h4>
            <div>
                <a href="penyewa.php" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-speedometer2 me-1"></i> Dashboard
                </a>
            </div>
        </div>
        <div class="card-body">
            <?php if (!empty($motors)): ?>
                <div class="row">
                    <?php foreach ($motors as $motor): ?>
                        <div class="col-md-3 mb-4">
                            <div class="card motor-card h-100">
                                <?php 
                                // Menggunakan path uploads/motor dan kolom photo
                                if (!empty($motor[$foto_column])): 
                                ?>
                                    <img src="../uploads/motor/<?= $motor[$foto_column] ?>" class="card-img-top motor-img" alt="<?= htmlspecialchars($motor['merk'] . ' ' . $motor['tipe_cc'] . 'cc') ?>">
                                <?php else: ?>
                                    <img src="../uploads/no-image.png" class="card-img-top motor-img" alt="No Image">
                                <?php endif; ?>
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title"><?= htmlspecialchars($motor['merk'] . ' ' . $motor['tipe_cc'] . 'cc') ?></h5>
                                    <p class="card-text">
                                        <small class="text-muted">Merek: <?= htmlspecialchars($motor['merk']) ?></small><br>
                                        <small class="text-muted">Tipe: <?= htmlspecialchars($motor['tipe_cc']) ?>cc</small><br>
                                        <small class="text-muted">Plat: <?= htmlspecialchars($motor['no_plat']) ?></small>
                                    </p>
                                    <div class="mt-auto">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span class="price-tag">Rp <?= number_format($motor[$harga_column] ?? 75000, 0, ',', '.') ?>/hari</span>
                                            <?php 
                                            if (!empty($status_column) && isset($motor[$status_column])) {
                                                if ($motor[$status_column] == 'Tersedia') {
                                                    echo '<span class="badge bg-success">Tersedia</span>';
                                                } else {
                                                    echo '<span class="badge bg-secondary">' . htmlspecialchars($motor[$status_column]) . '</span>';
                                                }
                                            } else {
                                                echo '<span class="badge bg-success">Tersedia</span>';
                                            }
                                            ?>
                                        </div>
                                        <a href="detail_motor.php?id=<?= $motor['id'] ?>" class="btn btn-sm btn-outline-primary w-100">
                                            <i class="bi bi-eye me-1"></i> Lihat Detail
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center py-4">
                    <i class="bi bi-info-circle fs-1"></i>
                    <p class="mt-2 mb-0">Tidak ada motor yang tersedia saat ini.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>