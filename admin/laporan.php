<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

// Cek apakah tabel penyewaan sudah ada
try {
    $result = $pdo->query("SELECT 1 FROM penyewaan LIMIT 1");
    $tableExists = true;
} catch (Exception $e) {
    $tableExists = false;
}

// Filter berdasarkan tanggal
 $tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
 $tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');

// Ambil data laporan jika tabel ada
if ($tableExists) {
    // Cek struktur tabel penyewaan untuk mengetahui kolom yang tersedia
    try {
        $stmt = $pdo->query("DESCRIBE penyewaan");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Tentukan kolom untuk durasi/lama sewa
        $durasiColumn = 'lama_sewa'; // default
        if (in_array('durasi', $columns)) {
            $durasiColumn = 'durasi';
        } elseif (in_array('lama_penyewaan', $columns)) {
            $durasiColumn = 'lama_penyewaan';
        }
        
        // Tentukan satuan waktu
        $satuan = 'hari';
        if ($durasiColumn === 'durasi') {
            $satuan = 'jam';
        }
        
        // Ambil data dengan kolom yang sesuai
        $stmt = $pdo->prepare("SELECT p.*, u.nama as penyewa_nama, m.merk, m.no_plat FROM penyewaan p 
                                LEFT JOIN users u ON p.penyewa_id = u.id 
                                LEFT JOIN motor m ON p.motor_id = m.id 
                                WHERE DATE(p.tanggal_sewa) BETWEEN ? AND ?
                                ORDER BY p.tanggal_sewa DESC");
        $stmt->execute([$tanggal_awal, $tanggal_akhir]);
        $laporans = $stmt->fetchAll();
        
        // Hitung statistik
        $stmt = $pdo->prepare("SELECT 
                                COUNT(*) as total_penyewaan,
                                SUM(CASE WHEN p.status = 'Disetujui' THEN 1 ELSE 0 END) as disetujui,
                                SUM(CASE WHEN p.status = 'Selesai' THEN 1 ELSE 0 END) as selesai,
                                SUM(CASE WHEN p.status = 'Ditolak' THEN 1 ELSE 0 END) as ditolak
                                FROM penyewaan p 
                                WHERE DATE(p.tanggal_sewa) BETWEEN ? AND ?");
        $stmt->execute([$tanggal_awal, $tanggal_akhir]);
        $stats = $stmt->fetch();
        
    } catch (PDOException $e) {
        // Jika gagal mendapatkan struktur tabel, gunakan default
        $durasiColumn = 'lama_sewa';
        $satuan = 'hari';
        
        $stmt = $pdo->prepare("SELECT p.*, u.nama as penyewa_nama, m.merk, m.no_plat FROM penyewaan p 
                                LEFT JOIN users u ON p.penyewa_id = u.id 
                                LEFT JOIN motor m ON p.motor_id = m.id 
                                WHERE DATE(p.tanggal_sewa) BETWEEN ? AND ?
                                ORDER BY p.tanggal_sewa DESC");
        $stmt->execute([$tanggal_awal, $tanggal_akhir]);
        $laporans = $stmt->fetchAll();
        
        $stmt = $pdo->prepare("SELECT 
                                COUNT(*) as total_penyewaan,
                                SUM(CASE WHEN p.status = 'Disetujui' THEN 1 ELSE 0 END) as disetujui,
                                SUM(CASE WHEN p.status = 'Selesai' THEN 1 ELSE 0 END) as selesai,
                                SUM(CASE WHEN p.status = 'Ditolak' THEN 1 ELSE 0 END) as ditolak
                                FROM penyewaan p 
                                WHERE DATE(p.tanggal_sewa) BETWEEN ? AND ?");
        $stmt->execute([$tanggal_awal, $tanggal_akhir]);
        $stats = $stmt->fetch();
    }
} else {
    $laporans = [];
    $stats = [
        'total_penyewaan' => 0,
        'disetujui' => 0,
        'selesai' => 0,
        'ditolak' => 0
    ];
    $durasiColumn = 'lama_sewa';
    $satuan = 'hari';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penyewaan - MotorRental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
          <a class="nav-link" href="transaksi.php">
            <i class="bi bi-credit-card me-1"></i> Transaksi
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="laporan.php">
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
        <strong>Tabel penyewaan belum ada!</strong> Silakan buat tabel terlebih dahulu.
        <br><a href="create_tables.php" class="btn btn-sm btn-warning mt-2">
            <i class="bi bi-database-add me-1"></i> Buat Tabel Sekarang
        </a>
    </div>
    <?php endif; ?>
    
    <div class="card dashboard-card">
        <div class="card-header bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <h4 class="section-title mb-0">
                    <i class="bi bi-file-earmark-text me-2"></i> Laporan Penyewaan
                </h4>
                <button type="button" class="btn btn-success" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Cetak Laporan
                </button>
            </div>
        </div>
        <div class="card-body">
            <!-- Filter Tanggal -->
            <form method="get" class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label">Tanggal Awal</label>
                    <input type="date" class="form-control" name="tanggal_awal" value="<?= $tanggal_awal ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tanggal Akhir</label>
                    <input type="date" class="form-control" name="tanggal_akhir" value="<?= $tanggal_akhir ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                </div>
            </form>
            
            <!-- Statistik -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body text-center">
                            <h5>Total Penyewaan</h5>
                            <h3><?= $stats['total_penyewaan'] ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body text-center">
                            <h5>Disetujui</h5>
                            <h3><?= $stats['disetujui'] ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body text-center">
                            <h5>Selesai</h5>
                            <h3><?= $stats['selesai'] ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-danger text-white">
                        <div class="card-body text-center">
                            <h5>Ditolak</h5>
                            <h3><?= $stats['ditolak'] ?></h3>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Grafik -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Grafik Penyewaan Berdasarkan Status</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="statusChart" height="100"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tabel Laporan -->
            <?php if ($tableExists && count($laporans) > 0): ?>
                <div class="table-container">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Tanggal Sewa</th>
                                <th>Penyewa</th>
                                <th>Motor</th>
                                <th>Lama Sewa</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($laporans as $laporan): ?>
                            <tr>
                                <td><?= $laporan['id'] ?></td>
                                <td><?= date('d/m/Y', strtotime($laporan['tanggal_sewa'])) ?></td>
                                <td><?= htmlspecialchars($laporan['penyewa_nama']) ?></td>
                                <td><?= htmlspecialchars($laporan['merk']) ?> (<?= htmlspecialchars($laporan['no_plat']) ?>)</td>
                                <td>
                                    <?php 
                                    // Gunakan null coalescing operator untuk menghindari error
                                    $lamaSewa = $laporan[$durasiColumn] ?? 0;
                                    echo $lamaSewa . ' ' . $satuan;
                                    ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?= 
                                        $laporan['status'] == 'Disetujui' ? 'success' : 
                                        ($laporan['status'] == 'Selesai' ? 'info' : 
                                        ($laporan['status'] == 'Ditolak' ? 'danger' : 'warning')) 
                                    ?>">
                                        <?= $laporan['status'] ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ($tableExists): ?>
                <div class="text-center py-5">
                    <i class="bi bi-file-earmark-x text-muted" style="font-size: 4rem;"></i>
                    <h4 class="mt-3">Tidak ada data penyewaan</h4>
                    <p class="text-muted">Tidak ada data penyewaan pada periode yang dipilih</p>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="bi bi-database-x text-muted" style="font-size: 4rem;"></i>
                    <h4 class="mt-3">Tabel penyewaan belum dibuat</h4>
                    <p class="text-muted">Silakan buat tabel penyewaan terlebih dahulu</p>
                    <a href="create_tables.php" class="btn btn-warning mt-2">
                        <i class="bi bi-database-add me-1"></i> Buat Tabel Sekarang
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    // Grafik Status Penyewaan
    const ctx = document.getElementById('statusChart').getContext('2d');
    const statusChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Disetujui', 'Selesai', 'Ditolak'],
            datasets: [{
                label: 'Jumlah Penyewaan',
                data: [<?= $stats['disetujui'] ?>, <?= $stats['selesai'] ?>, <?= $stats['ditolak'] ?>],
                backgroundColor: [
                    'rgba(40, 167, 69, 0.7)',
                    'rgba(23, 162, 184, 0.7)',
                    'rgba(220, 53, 69, 0.7)'
                ],
                borderColor: [
                    'rgba(40, 167, 69, 1)',
                    'rgba(23, 162, 184, 1)',
                    'rgba(220, 53, 69, 1)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>