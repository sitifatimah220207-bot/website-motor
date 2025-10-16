<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'pemilik') {
    header("Location: ../auth/login.php");
    exit;
}

$nama = $_SESSION['user']['nama'];
$pemilik_id = $_SESSION['user']['id'];

include "../config/database.php";

// Ambil semua motor milik pemilik ini
$stmt = $pdo->prepare("SELECT * FROM motor WHERE pemilik_id = ?");
$stmt->execute([$pemilik_id]);
$motors = $stmt->fetchAll();

// Hitung statistik motor
$totalMotor = count($motors);
$tersedia = 0;
$disewa = 0;
$pending = 0;

foreach ($motors as $m) {
    // Menggunakan status_verifikasi bukan status
    $status = $m['status_verifikasi'] ?: 'pending';
    if ($status == 'approved') {  // Sesuaikan dengan nilai di database
        $tersedia++;
    } elseif ($status == 'disewa') {
        $disewa++;
    } else {
        $pending++;
    }
}

// Ambil data laporan bagi hasil untuk menampilkan total pendapatan di dashboard
$totalPendapatan = 0;
$tableNames = ['transaksi', 'sewa', 'penyewaan', 'rental'];
$foundTable = false;

foreach ($tableNames as $tableName) {
    try {
        $stmtCheck = $pdo->query("SHOW TABLES LIKE '$tableName'");
        if ($stmtCheck->fetch()) {
            $stmtRevenue = $pdo->prepare("
                SELECT total_bayar 
                FROM $tableName 
                WHERE motor_id IN (SELECT id FROM motor WHERE pemilik_id = ?) 
                AND status = 'Selesai'
            ");
            $stmtRevenue->execute([$pemilik_id]);
            $revenues = $stmtRevenue->fetchAll();
            
            foreach ($revenues as $rev) {
                $totalPendapatan += $rev['total_bayar'];
            }
            $foundTable = true;
            break;
        }
    } catch (PDOException $e) {
        continue;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Pemilik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* Custom style untuk status badge */
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .status-approved {
            background-color: #d4edda;
            color: #155724;
        }
        .status-disewa {
            background-color: #f8d7da;
            color: #721c24;
        }
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
    </style>
</head>
<body>
<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 sticky-top">
  <div class="container-fluid">
    <a class="navbar-brand d-flex align-items-center" href="pemilik.php">
        <i class="bi bi-motorcycle me-2"></i> MotorRental - Pemilik
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" 
      aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'pemilik.php' ? 'active' : '' ?>" href="pemilik.php">
            <i class="bi bi-speedometer2 me-1"></i> Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="motor_add.php">
            <i class="bi bi-plus-circle me-1"></i> Tambah Motor
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'revenue.php' ? 'active' : '' ?>" href="revenue.php">
            <i class="bi bi-cash-stack me-1"></i> Laporan Bagi Hasil
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="profil.php">
            <i class="bi bi-person-circle me-1"></i> Profil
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

<!-- Konten utama -->
<div class="container py-4">
    <!-- Header Dashboard -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="dashboard-card card p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h1 class="welcome-text mb-1">Halo, Pemilik <?= htmlspecialchars($nama) ?> 👋</h1>
                        <p class="text-muted mb-0">Kelola armada motor yang Anda sewakan</p>
                    </div>
                    <div>
                        <a href="motor_add.php" class="btn btn-primary btn-lg">
                            <i class="bi bi-plus-circle me-2"></i> Tambah Motor Baru
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistik -->
    <div class="row mb-4">
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stat-card card bg-primary text-white">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon me-3">
                        <i class="bi bi-motorcycle"></i>
                    </div>
                    <div>
                        <h6 class="card-title">Total Motor</h6>
                        <h3 class="mb-0"><?= $totalMotor ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stat-card card bg-success text-white">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon me-3">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <div>
                        <h6 class="card-title">Tersedia</h6>
                        <h3 class="mb-0"><?= $tersedia ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stat-card card bg-danger text-white">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon me-3">
                        <i class="bi bi-x-circle"></i>
                    </div>
                    <div>
                        <h6 class="card-title">Disewa</h6>
                        <h3 class="mb-0"><?= $disewa ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stat-card card bg-info text-white">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon me-3">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div>
                        <h6 class="card-title">Total Pendapatan</h6>
                        <h3 class="mb-0">Rp <?= number_format($totalPendapatan, 0, ',', '.') ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Daftar Motor -->
    <div class="card dashboard-card">
        <div class="card-header bg-white">
            <h4 class="section-title mb-0">
                <i class="bi bi-list-ul me-2"></i> Daftar Motor Anda
            </h4>
        </div>
        <div class="card-body p-0">
            <?php if (count($motors) > 0): ?>
                <div class="table-container">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Foto</th>
                                <th>Merk</th>
                                <th>CC</th>
                                <th>No. Plat</th>
                                <th>Status</th>
                                <th>Dokumen</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($motors as $m): ?>
                            <tr>
                                <td>
                                    <?php if(!empty($m['photo'])): ?>
                                        <img src="../uploads/motor/<?= htmlspecialchars($m['photo']) ?>" width="80" height="60" class="rounded" style="object-fit: cover;">
                                    <?php else: ?>
                                        <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width: 80px; height: 60px;">
                                            <i class="bi bi-image text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= htmlspecialchars($m['merk']) ?></strong></td>
                                <td><?= htmlspecialchars($m['tipe_cc']) ?> cc</td>
                                <td><?= htmlspecialchars($m['no_plat']) ?></td>
                                <td>
                                    <span class="status-badge <?= 
                                        $m['status_verifikasi'] == 'approved' ? 'status-approved' : 
                                        ($m['status_verifikasi'] == 'disewa' ? 'status-disewa' : 'status-pending') 
                                    ?>">
                                        <?= htmlspecialchars(ucfirst($m['status_verifikasi'] ?: 'pending')) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if(!empty($m['dokumen_kepemilikan'])): ?>
                                        <a href="../uploads/dokumen/<?= htmlspecialchars($m['dokumen_kepemilikan']) ?>" 
                                           target="_blank" class="btn btn-sm btn-outline-info">
                                            <i class="bi bi-file-earmark-text me-1"></i> Lihat
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">Belum ada</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="motor_edit.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-warning">
                                            <i class="bi bi-pencil me-1"></i> Edit
                                        </a>
                                        <a href="motor_delete.php?id=<?= $m['id'] ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Yakin hapus motor ini?')">
                                            <i class="bi bi-trash me-1"></i> Hapus
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="bi bi-motorcycle text-muted" style="font-size: 4rem;"></i>
                    <h4 class="mt-3">Belum ada motor</h4>
                    <p class="text-muted">Tambahkan motor pertama Anda untuk memulai bisnis rental</p>
                    <a href="motor_add.php" class="btn btn-primary mt-2">
                        <i class="bi bi-plus-circle me-2"></i> Tambah Motor
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>