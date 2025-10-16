<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

 $nama = $_SESSION['user']['nama'];
include "../config/database.php";

// Hitung total user
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM users");
    $stmt->execute();
    $totalUser = $stmt->fetch()['total'];
} catch (PDOException $e) {
    $totalUser = 0;
}

// Hitung total motor
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM motor");
    $stmt->execute();
    $totalMotor = $stmt->fetch()['total'];
} catch (PDOException $e) {
    $totalMotor = 0;
}

// Hitung motor terdaftar (status_verifikasi = 'approved' atau 'verified')
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM motor WHERE status_verifikasi IN ('approved', 'verified')");
    $stmt->execute();
    $motorTerdaftar = $stmt->fetch()['total'];
} catch (PDOException $e) {
    $motorTerdaftar = 0;
}

// Hitung motor disewa - hitung dari tabel penyewaan dengan status disetujui atau selesai
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM penyewaan WHERE status IN ('disetujui', 'selesai')");
    $stmt->execute();
    $motorDisewa = $stmt->fetch()['total'];
} catch (PDOException $e) {
    $motorDisewa = 0;
}

// Cek apakah tabel transaksi ada
 $tableTransaksiExists = false;
try {
    $result = $pdo->query("SELECT 1 FROM transaksi LIMIT 1");
    $tableTransaksiExists = true;
} catch (Exception $e) {
    $tableTransaksiExists = false;
}

// Cek struktur tabel transaksi jika ada
 $transaksiColumns = [];
if ($tableTransaksiExists) {
    try {
        $stmt = $pdo->query("DESCRIBE transaksi");
        $transaksiColumns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        $tableTransaksiExists = false;
    }
}

// Cek struktur tabel penyewaan
 $penyewaanColumns = [];
try {
    $stmt = $pdo->query("DESCRIBE penyewaan");
    $penyewaanColumns = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $penyewaanColumns = [];
}

// Tentukan kolom untuk total bayar di tabel transaksi
 $totalBayarColumn = 'total_bayar';
if ($tableTransaksiExists) {
    if (in_array('total_biaya', $transaksiColumns)) {
        $totalBayarColumn = 'total_biaya';
    } elseif (in_array('jumlah_bayar', $transaksiColumns)) {
        $totalBayarColumn = 'jumlah_bayar';
    } elseif (in_array('total_pembayaran', $transaksiColumns)) {
        $totalBayarColumn = 'total_pembayaran';
    }
}

// Tentukan kolom untuk status di tabel transaksi
 $statusColumn = 'status';
if ($tableTransaksiExists) {
    if (in_array('status_transaksi', $transaksiColumns)) {
        $statusColumn = 'status_transaksi';
    } elseif (in_array('status_pembayaran', $transaksiColumns)) {
        $statusColumn = 'status_pembayaran';
    }
}

// Tentukan kolom untuk total biaya di tabel penyewaan
 $totalBiayaColumn = 'total_biaya';
if (in_array('total_bayar', $penyewaanColumns)) {
    $totalBiayaColumn = 'total_bayar';
} elseif (in_array('jumlah_bayar', $penyewaanColumns)) {
    $totalBiayaColumn = 'jumlah_bayar';
} elseif (in_array('total_pembayaran', $penyewaanColumns)) {
    $totalBiayaColumn = 'total_pembayaran';
}

// Hitung total pendapatan
 $totalPendapatan = 0;

// Prioritas 1: Coba dari tabel transaksi
if ($tableTransaksiExists) {
    try {
        // Coba berbagai kemungkinan status yang berhasil
        $possibleStatuses = [
            "'Berhasil'", "'Selesai'", "'Success'", "'Completed'", "'Lunas'", "'Paid'",
            "'Berhasil', 'Selesai', 'Success', 'Completed', 'Lunas', 'Paid'"
        ];
        
        foreach ($possibleStatuses as $statuses) {
            try {
                $stmt = $pdo->prepare("SELECT COALESCE(SUM($totalBayarColumn), 0) as total FROM transaksi WHERE $statusColumn IN ($statuses)");
                $stmt->execute();
                $result = $stmt->fetch();
                if ($result['total'] > 0) {
                    $totalPendapatan = $result['total'];
                    break;
                }
            } catch (PDOException $e) {
                // Lanjut ke alternatif berikutnya
            }
        }
        
        // Jika masih 0, coba tanpa filter status
        if ($totalPendapatan == 0) {
            try {
                $stmt = $pdo->prepare("SELECT COALESCE(SUM($totalBayarColumn), 0) as total FROM transaksi");
                $stmt->execute();
                $totalPendapatan = $stmt->fetch()['total'];
            } catch (PDOException $e) {
                $totalPendapatan = 0;
            }
        }
    } catch (PDOException $e) {
        $totalPendapatan = 0;
    }
}

// Prioritas 2: Jika masih 0, coba dari tabel penyewaan
if ($totalPendapatan == 0 && !empty($penyewaanColumns)) {
    try {
        // Coba berbagai kemungkinan status yang berhasil
        $possibleStatuses = [
            "'disetujui', 'selesai'",
            "'Disetujui', 'Selesai'",
            "'disetujui'", "'selesai'", "'Disetujui'", "'Selesai'"
        ];
        
        foreach ($possibleStatuses as $statuses) {
            try {
                $stmt = $pdo->prepare("SELECT COALESCE(SUM($totalBiayaColumn), 0) as total FROM penyewaan WHERE status IN ($statuses)");
                $stmt->execute();
                $result = $stmt->fetch();
                if ($result['total'] > 0) {
                    $totalPendapatan = $result['total'];
                    break;
                }
            } catch (PDOException $e) {
                // Lanjut ke alternatif berikutnya
            }
        }
        
        // Jika masih 0, coba tanpa filter status
        if ($totalPendapatan == 0) {
            try {
                $stmt = $pdo->prepare("SELECT COALESCE(SUM($totalBiayaColumn), 0) as total FROM penyewaan");
                $stmt->execute();
                $totalPendapatan = $stmt->fetch()['total'];
            } catch (PDOException $e) {
                $totalPendapatan = 0;
            }
        }
    } catch (PDOException $e) {
        $totalPendapatan = 0;
    }
}

// Hitung total bagi hasil pemilik kendaraan (70%)
 $totalBagiPemilik = $totalPendapatan * 0.7;

// Hitung total bagi hasil admin (30%)
 $totalBagiAdmin = $totalPendapatan * 0.3;

// Ambil data untuk grafik rental harian (7 hari terakhir)
 $graphData = [];
 $labels = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $labels[] = date('d/m', strtotime($date));
    
    $count = 0;
    
    // Coba dari tabel transaksi
    if ($tableTransaksiExists) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM transaksi WHERE DATE(tanggal_transaksi) = ?");
            $stmt->execute([$date]);
            $count = $stmt->fetch()['total'];
        } catch (PDOException $e) {
            $count = 0;
        }
    }
    
    // Jika masih 0, coba dari tabel penyewaan
    if ($count == 0) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM penyewaan WHERE DATE(tanggal_sewa) = ?");
            $stmt->execute([$date]);
            $count = $stmt->fetch()['total'];
        } catch (PDOException $e) {
            $count = 0;
        }
    }
    
    $graphData[] = $count;
}

// Ambil data untuk grafik bagi hasil (7 hari terakhir)
 $bagiHasilData = [
    'pemilik' => [],
    'admin' => []
];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    
    // Hitung pendapatan harian
    $dailyIncome = 0;
    
    // Coba dari tabel transaksi
    if ($tableTransaksiExists) {
        try {
            $stmt = $pdo->prepare("SELECT COALESCE(SUM($totalBayarColumn), 0) as total FROM transaksi WHERE DATE(tanggal_transaksi) = ?");
            $stmt->execute([$date]);
            $dailyIncome = $stmt->fetch()['total'];
        } catch (PDOException $e) {
            $dailyIncome = 0;
        }
    }
    
    // Jika masih 0, coba dari tabel penyewaan
    if ($dailyIncome == 0) {
        try {
            $stmt = $pdo->prepare("SELECT COALESCE(SUM($totalBiayaColumn), 0) as total FROM penyewaan WHERE DATE(tanggal_sewa) = ?");
            $stmt->execute([$date]);
            $dailyIncome = $stmt->fetch()['total'];
        } catch (PDOException $e) {
            $dailyIncome = 0;
        }
    }
    
    $bagiHasilData['pemilik'][] = $dailyIncome * 0.7;
    $bagiHasilData['admin'][] = $dailyIncome * 0.3;
}

// Cek apakah tabel yang diperlukan sudah ada
 $tablesNeeded = ['tarif', 'penyewaan', 'transaksi'];
 $missingTables = [];

foreach ($tablesNeeded as $table) {
    try {
        $result = $pdo->query("SELECT 1 FROM $table LIMIT 1");
    } catch (Exception $e) {
        $missingTables[] = $table;
    }
}

// Cek kolom harga_sewa di tabel motor
try {
    $stmt = $pdo->prepare("DESCRIBE motor");
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('harga_sewa', $columns)) {
        $missingTables[] = 'motor (kolom harga_sewa tidak ada)';
    }
} catch (PDOException $e) {
    $missingTables[] = 'motor';
}

// Debug info - hapus setelah selesai debugging
 $debugInfo = "";
if ($totalPendapatan == 0) {
    $debugInfo = "<div class='alert alert-info'>";
    $debugInfo .= "<strong>Debug Info:</strong><br>";
    $debugInfo .= "Tabel transaksi ada: " . ($tableTransaksiExists ? "Ya" : "Tidak") . "<br>";
    $debugInfo .= "Kolom transaksi: " . implode(", ", $transaksiColumns) . "<br>";
    $debugInfo .= "Kolom penyewaan: " . implode(", ", $penyewaanColumns) . "<br>";
    $debugInfo .= "Total Bayar Column: $totalBayarColumn<br>";
    $debugInfo .= "Total Biaya Column: $totalBiayaColumn<br>";
    $debugInfo .= "</div>";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin - MotorRental</title>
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
          <a class="nav-link active" href="admin.php">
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
    <?php if (!empty($missingTables)): ?>
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle me-2"></i>
        <strong>Tabel database belum lengkap!</strong> Beberapa fitur mungkin tidak berfungsi dengan benar.
        <br>Tabel yang belum ada: <?= implode(', ', $missingTables) ?>
        <br><a href="create_tables.php" class="btn btn-sm btn-warning mt-2">
            <i class="bi bi-database-add me-1"></i> Buat Tabel Sekarang
        </a>
    </div>
    <?php endif; ?>
    
    <?= $debugInfo ?>
    
    <div class="card dashboard-card p-4">
        <h1 class="welcome-text mb-1">Halo, Admin <?= htmlspecialchars($nama) ?> 👋</h1>
        <p class="text-muted">Selamat datang di dashboard admin MotorRental</p>
        
        <!-- Statistik Cards -->
        <div class="row mt-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card card bg-primary text-white">
                    <div class="card-body d-flex align-items-center">
                        <div class="stat-icon me-3">
                            <i class="bi bi-people"></i>
                        </div>
                        <div>
                            <h6 class="card-title">Total User</h6>
                            <h3 class="mb-0"><?= $totalUser ?></h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card card bg-success text-white">
                    <div class="card-body d-flex align-items-center">
                        <div class="stat-icon me-3">
                            <i class="bi bi-motorcycle"></i>
                        </div>
                        <div>
                            <h6 class="card-title">Motor Terdaftar</h6>
                            <h3 class="mb-0"><?= $motorTerdaftar ?></h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card card bg-warning text-white">
                    <div class="card-body d-flex align-items-center">
                        <div class="stat-icon me-3">
                            <i class="bi bi-check-circle"></i>
                        </div>
                        <div>
                            <h6 class="card-title">Motor Disewa</h6>
                            <h3 class="mb-0"><?= $motorDisewa ?></h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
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
        
        <!-- Bagian Laporan Pendapatan -->
        <div class="row mt-4">
            <div class="col-12 mb-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-graph-up-arrow me-2"></i>Laporan Pendapatan</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <div class="card border-primary">
                                    <div class="card-body text-center">
                                        <h5 class="card-title text-primary">Total Pendapatan</h5>
                                        <h2 class="text-primary">Rp <?= number_format($totalPendapatan, 0, ',', '.') ?></h2>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="card border-success">
                                    <div class="card-body text-center">
                                        <h5 class="card-title text-success">Bagi Hasil Pemilik Kendaraan</h5>
                                        <h2 class="text-success">Rp <?= number_format($totalBagiPemilik, 0, ',', '.') ?></h2>
                                        <small class="text-muted"><?= round(($totalPendapatan > 0 ? ($totalBagiPemilik / $totalPendapatan) * 100 : 0), 1) ?>%</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="card border-info">
                                    <div class="card-body text-center">
                                        <h5 class="card-title text-info">Bagi Hasil Admin</h5>
                                        <h2 class="text-info">Rp <?= number_format($totalBagiAdmin, 0, ',', '.') ?></h2>
                                        <small class="text-muted"><?= round(($totalPendapatan > 0 ? ($totalBagiAdmin / $totalPendapatan) * 100 : 0), 1) ?>%</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <canvas id="bagiHasilPieChart" height="200"></canvas>
                            </div>
                            <div class="col-md-6">
                                <canvas id="bagiHasilBarChart" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Grafik -->
        <div class="row mt-4">
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Grafik Penyewaan 7 Hari Terakhir</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="rentalChart" height="100"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 mb-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Aksi Cepat</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="users.php" class="btn btn-outline-primary">
                                <i class="bi bi-people me-2"></i> Kelola Data User
                            </a>
                            <a href="motor.php" class="btn btn-outline-success">
                                <i class="bi bi-motorcycle me-2"></i> Kelola Data Motor
                            </a>
                            <a href="tarif.php" class="btn btn-outline-warning">
                                <i class="bi bi-cash me-2"></i> Kelola Tarif Rental
                            </a>
                            <a href="penyewaan.php" class="btn btn-outline-info">
                                <i class="bi bi-calendar-check me-2"></i> Kelola Data Penyewaan
                            </a>
                            <a href="transaksi.php" class="btn btn-outline-danger">
                                <i class="bi bi-credit-card me-2"></i> Kelola Transaksi
                            </a>
                            <a href="laporan.php" class="btn btn-outline-secondary">
                                <i class="bi bi-file-earmark-text me-2"></i> Lihat Laporan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Informasi Sistem -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Informasi Sistem</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <p class="mb-1"><i class="bi bi-server me-2"></i> Server: Apache/2.4.58</p>
                                <p class="mb-1"><i class="bi bi-code-slash me-2"></i> PHP: 8.2.12</p>
                                <p class="mb-0"><i class="bi bi-database me-2"></i> Database: MySQL</p>
                            </div>
                            <div class="col-md-4">
                                <p class="mb-1"><i class="bi bi-file-earmark-code me-2"></i> Framework: Bootstrap 5.3.3</p>
                                <p class="mb-1"><i class="bi bi-palette me-2"></i> Icons: Bootstrap Icons</p>
                                <p class="mb-0"><i class="bi bi-graph-up me-2"></i> Charts: Chart.js</p>
                            </div>
                            <div class="col-md-4">
                                <p class="mb-1"><i class="bi bi-person-circle me-2"></i> Login: <?= $_SESSION['user']['nama'] ?></p>
                                <p class="mb-1"><i class="bi bi-shield-check me-2"></i> Role: <?= ucfirst($_SESSION['user']['role']) ?></p>
                                <p class="mb-0"><i class="bi bi-clock me-2"></i> Last Login: <?= date('d/m/Y H:i') ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Grafik Penyewaan
    const ctx = document.getElementById('rentalChart').getContext('2d');
    const rentalChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($labels) ?>,
            datasets: [{
                label: 'Jumlah Penyewaan',
                data: <?= json_encode($graphData) ?>,
                backgroundColor: 'rgba(67, 97, 238, 0.2)',
                borderColor: 'rgba(67, 97, 238, 1)',
                borderWidth: 2,
                tension: 0.3,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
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
    
    // Grafik Pie Bagi Hasil
    const pieCtx = document.getElementById('bagiHasilPieChart').getContext('2d');
    const bagiHasilPieChart = new Chart(pieCtx, {
        type: 'pie',
        data: {
            labels: ['Pemilik Kendaraan', 'Admin'],
            datasets: [{
                data: [<?= $totalBagiPemilik ?>, <?= $totalBagiAdmin ?>],
                backgroundColor: [
                    'rgba(40, 167, 69, 0.7)',
                    'rgba(23, 162, 184, 0.7)'
                ],
                borderColor: [
                    'rgba(40, 167, 69, 1)',
                    'rgba(23, 162, 184, 1)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            if (label) {
                                label += ': ';
                            }
                            label += 'Rp ' + new Intl.NumberFormat('id-ID').format(context.raw);
                            return label;
                        }
                    }
                }
            }
        }
    });
    
    // Grafik Bar Bagi Hasil (7 hari terakhir)
    const barCtx = document.getElementById('bagiHasilBarChart').getContext('2d');
    const bagiHasilBarChart = new Chart(barCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($labels) ?>,
            datasets: [
                {
                    label: 'Pemilik Kendaraan',
                    data: <?= json_encode($bagiHasilData['pemilik']) ?>,
                    backgroundColor: 'rgba(40, 167, 69, 0.7)',
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Admin',
                    data: <?= json_encode($bagiHasilData['admin']) ?>,
                    backgroundColor: 'rgba(23, 162, 184, 0.7)',
                    borderColor: 'rgba(23, 162, 184, 1)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) {
                                label += ': ';
                            }
                            label += 'Rp ' + new Intl.NumberFormat('id-ID').format(context.raw);
                            return label;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                        }
                    }
                }
            }
        }
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>