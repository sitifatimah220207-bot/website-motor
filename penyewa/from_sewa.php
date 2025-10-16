<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'penyewa') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

$id_motor = $_GET['id'];

// Ambil data motor
$stmt = $pdo->prepare("SELECT * FROM motor WHERE id = ?");
$stmt->execute([$id_motor]);
$motor = $stmt->fetch();

if (!$motor) {
    header("Location: motor.php");
    exit;
}

// Cek apakah motor tersedia
if ($motor['status_verifikasi'] != 'approved' && $motor['status_verifikasi'] != 'verified') {
    $_SESSION['error'] = "Motor tidak tersedia untuk disewa!";
    header("Location: detail_motor.php?id=$id_motor");
    exit;
}

// Tentukan status motor untuk tampilan
$motor_status = 'Tersedia';
$motor_status_class = 'success';
$motor_available = true;

if (!empty($motor['status_verifikasi'])) {
    if ($motor['status_verifikasi'] == 'approved' || $motor['status_verifikasi'] == 'verified') {
        $motor_status = 'Tersedia';
        $motor_status_class = 'success';
        $motor_available = true;
    } elseif ($motor['status_verifikasi'] == 'disewa') {
        $motor_status = 'Disewa';
        $motor_status_class = 'warning';
        $motor_available = false;
    } elseif ($motor['status_verifikasi'] == 'rejected') {
        $motor_status = 'Ditolak';
        $motor_status_class = 'danger';
        $motor_available = false;
    } else {
        $motor_status = 'Pending';
        $motor_status_class = 'secondary';
        $motor_available = false;
    }
}

// Jika ada kolom status, gunakan nilai dari kolom status
if (!empty($motor['status'])) {
    if ($motor['status'] == 'Tersedia') {
        $motor_status = 'Tersedia';
        $motor_status_class = 'success';
        $motor_available = true;
    } elseif ($motor['status'] == 'Disewa') {
        $motor_status = 'Disewa';
        $motor_status_class = 'warning';
        $motor_available = false;
    } else {
        $motor_status = $motor['status'];
        $motor_status_class = 'secondary';
        $motor_available = false;
    }
}

// Path untuk gambar motor
$image_dir = '../uploads/motor/';
$foto_value = !empty($motor['photo']) ? trim($motor['photo']) : '';
$image_path = $image_dir . $foto_value;

// URL untuk ditampilkan di HTML
if (!empty($foto_value) && is_dir($image_dir) && file_exists($image_path)) {
    $image_url = $image_path;
} else {
    // Cek apakah file no-image.png ada
    $default_image = '../uploads/no-image.png';
    if (file_exists($default_image)) {
        $image_url = $default_image;
    } else {
        // Fallback ke placeholder online
        $image_url = 'https://via.placeholder.com/600x400?text=No+Image';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Sewa Motor - MotorRental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container-fluid">
    <a class="navbar-brand d-flex align-items-center" href="penyewa.php">
        <i class="bi bi-motorcycle me-2"></i> MotorRental - Penyewa
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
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
          <a class="nav-link" href="motor.php">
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
    <h2 class="mb-4">Form Sewa Motor</h2>
    
    <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= $_SESSION['error'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['error']); endif; ?>
    
    <div class="row">
        <div class="col-md-5 mb-4">
            <div class="card">
                <img src="<?= htmlspecialchars($image_url) ?>" class="card-img-top" alt="Motor">
                <div class="card-body">
                    <h5 class="card-title"><?= htmlspecialchars($motor['merk']) ?> <?= isset($motor['cc']) ? htmlspecialchars($motor['cc']) . 'cc' : '' ?></h5>
                    <p class="card-text">
                        <small class="text-muted">Plat: <?= htmlspecialchars($motor['no_plat']) ?></small><br>
                        <span class="badge bg-<?= $motor_status_class ?>"><?= $motor_status ?></span>
                    </p>
                    <p class="card-text">Rp <?= number_format($motor['tarif_per_hari'], 0, ',', '.') ?>/hari</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-7">
            <div class="card">
                <div class="card-body">
                    <form action="proses_sewa.php" method="post">
                        <input type="hidden" name="id_motor" value="<?= $motor['id'] ?>">
                        
                        <div class="mb-3">
                            <label for="tanggal_mulai" class="form-label">Tanggal Mulai Sewa</label>
                            <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai" required min="<?= date('Y-m-d') ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="tanggal_selesai" class="form-label">Tanggal Selesai Sewa</label>
                            <input type="date" class="form-control" id="tanggal_selesai" name="tanggal_selesai" required min="<?= date('Y-m-d') ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="metode_pembayaran" class="form-label">Metode Pembayaran</label>
                            <select class="form-select" id="metode_pembayaran" name="metode_pembayaran" required>
                                <option value="">Pilih Metode Pembayaran</option>
                                <option value="Transfer Bank">Transfer Bank</option>
                                <option value="E-Wallet">E-Wallet</option>
                                <option value="COD">Bayar di Tempat (COD)</option>
                            </select>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-credit-card me-2"></i> Sewa & Bayar
                            </button>
                            <a href="detail_motor.php?id=<?= $motor['id'] ?>" class="btn btn-outline-secondary">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Set minimum date for tanggal_selesai based on tanggal_mulai
    document.getElementById('tanggal_mulai').addEventListener('change', function() {
        document.getElementById('tanggal_selesai').min = this.value;
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>