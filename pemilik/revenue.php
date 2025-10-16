<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'pemilik') {
    header("Location: ../auth/login.php");
    exit;
}

$nama = $_SESSION['user']['nama'];
$pemilik_id = $_SESSION['user']['id'];

include "../config/database.php";

// Ambil data laporan bagi hasil dengan pengecekan tabel yang lebih aman
$totalPendapatan = 0;
$revenues = [];
$tableNames = ['transaksi', 'sewa', 'penyewaan', 'rental'];
$foundTable = false;
$currentTable = '';

foreach ($tableNames as $tableName) {
    try {
        $stmtCheck = $pdo->query("SHOW TABLES LIKE '$tableName'");
        if ($stmtCheck->fetch()) {
            // Ambil data laporan bagi hasil
            $stmtRevenue = $pdo->prepare("
                SELECT t.*, m.merk, m.no_plat, u.nama AS nama_penyewa 
                FROM $tableName t
                JOIN motor m ON t.motor_id = m.id
                JOIN user u ON t.user_id = u.id
                WHERE m.pemilik_id = ? AND t.status = 'Selesai'
                ORDER BY t.tanggal_selesai DESC
            ");
            $stmtRevenue->execute([$pemilik_id]);
            $revenues = $stmtRevenue->fetchAll();
            
            // Hitung total pendapatan
            foreach ($revenues as $rev) {
                $totalPendapatan += $rev['total_bayar'];
            }
            $foundTable = true;
            $currentTable = $tableName;
            break; // Keluar dari loop jika tabel ditemukan
        }
    } catch (PDOException $e) {
        // Lanjut ke tabel berikutnya jika ada error
        continue;
    }
}

// Filter berdasarkan periode
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$filteredRevenues = [];

if ($foundTable) {
    foreach ($revenues as $rev) {
        $tanggalSelesai = new DateTime($rev['tanggal_selesai']);
        $today = new DateTime();
        
        if ($filter == 'today') {
            if ($tanggalSelesai->format('Y-m-d') == $today->format('Y-m-d')) {
                $filteredRevenues[] = $rev;
            }
        } elseif ($filter == 'week') {
            $weekStart = clone $today;
            $weekStart->modify('monday this week');
            $weekEnd = clone $today;
            $weekEnd->modify('sunday this week');
            
            if ($tanggalSelesai >= $weekStart && $tanggalSelesai <= $weekEnd) {
                $filteredRevenues[] = $rev;
            }
        } elseif ($filter == 'month') {
            if ($tanggalSelesai->format('Y-m') == $today->format('Y-m')) {
                $filteredRevenues[] = $rev;
            }
        } else {
            $filteredRevenues[] = $rev;
        }
    }
    
    // Hitung total pendapatan berdasarkan filter
    $filteredTotal = 0;
    foreach ($filteredRevenues as $rev) {
        $filteredTotal += $rev['total_bayar'];
    }
} else {
    $filteredTotal = 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Bagi Hasil - MotorRental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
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
          <a class="nav-link" href="pemilik.php">
            <i class="bi bi-speedometer2 me-1"></i> Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="motor_add.php">
            <i class="bi bi-plus-circle me-1"></i> Tambah Motor
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="revenue.php">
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
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="dashboard-card card p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h1 class="welcome-text mb-1">Laporan Bagi Hasil</h1>
                        <p class="text-muted mb-0">Pemilik: <?= htmlspecialchars($nama) ?></p>
                    </div>
                    <div>
                        <a href="pemilik.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-2"></i> Kembali ke Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter dan Ringkasan -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card dashboard-card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Filter Periode</h5>
                </div>
                <div class="card-body">
                    <div class="btn-group w-100" role="group">
                        <a href="?filter=all" class="btn <?= $filter == 'all' ? 'btn-primary' : 'btn-outline-primary' ?>">
                            Semua Periode
                        </a>
                        <a href="?filter=today" class="btn <?= $filter == 'today' ? 'btn-primary' : 'btn-outline-primary' ?>">
                            Hari Ini
                        </a>
                        <a href="?filter=week" class="btn <?= $filter == 'week' ? 'btn-primary' : 'btn-outline-primary' ?>">
                            Minggu Ini
                        </a>
                        <a href="?filter=month" class="btn <?= $filter == 'month' ? 'btn-primary' : 'btn-outline-primary' ?>">
                            Bulan Ini
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card dashboard-card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Ringkasan Pendapatan</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-6">
                            <div class="text-center">
                                <h3 class="text-primary">Rp <?= number_format($filteredTotal, 0, ',', '.') ?></h3>
                                <p class="text-muted mb-0">Total Pendapatan</p>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="text-center">
                                <h3 class="text-success">Rp <?= number_format($filteredTotal * 0.7, 0, ',', '.') ?></h3>
                                <p class="text-muted mb-0">Bagi Hasil (70%)</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Laporan Bagi Hasil -->
    <div class="card dashboard-card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h4 class="section-title mb-0">
                <i class="bi bi-cash-stack me-2"></i> Detail Transaksi
            </h4>
            <div>
                <?php if ($foundTable): ?>
                    <span class="badge bg-info">Tabel: <?= $currentTable ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <?php if ($foundTable && count($filteredRevenues) > 0): ?>
                <div class="table-container">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal Selesai</th>
                                <th>Motor</th>
                                <th>Penyewa</th>
                                <th>Lama Sewa</th>
                                <th>Total Bayar</th>
                                <th>Bagi Hasil (70%)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($filteredRevenues as $rev): 
                                $bagiHasil = $rev['total_bayar'] * 0.7;
                                // Hitung lama sewa
                                $tanggalMulai = new DateTime($rev['tanggal_mulai']);
                                $tanggalSelesai = new DateTime($rev['tanggal_selesai']);
                                $lamaSewa = $tanggalMulai->diff($tanggalSelesai)->days + 1;
                            ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($rev['tanggal_selesai'])) ?></td>
                                <td><?= htmlspecialchars($rev['merk']) ?> - <?= htmlspecialchars($rev['no_plat']) ?></td>
                                <td><?= htmlspecialchars($rev['nama_penyewa']) ?></td>
                                <td><?= $lamaSewa ?> hari</td>
                                <td>Rp <?= number_format($rev['total_bayar'], 0, ',', '.') ?></td>
                                <td><strong>Rp <?= number_format($bagiHasil, 0, ',', '.') ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ($foundTable): ?>
                <div class="text-center py-5">
                    <i class="bi bi-cash-stack text-muted" style="font-size: 4rem;"></i>
                    <h4 class="mt-3">Tidak ada transaksi</h4>
                    <p class="text-muted">Tidak ada transaksi yang selesai pada periode ini</p>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="bi bi-exclamation-triangle text-warning" style="font-size: 4rem;"></i>
                    <h4 class="mt-3">Tabel transaksi tidak ditemukan</h4>
                    <p class="text-muted">Pastikan tabel transaksi sudah ada di database</p>
                    <div class="alert alert-warning mt-3">
                        <strong>Kemungkinan nama tabel:</strong> transaksi, sewa, penyewaan, atau rental
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>