<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'penyewa') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

$nama = $_SESSION['user']['nama'];
$id_user = $_SESSION['user']['id'];

// Fungsi untuk memperbaiki struktur tabel penyewaan
function fixPenyewaanTable($pdo) {
    try {
        // Cek apakah tabel penyewaan ada
        $stmt = $pdo->query("SHOW TABLES LIKE 'penyewaan'");
        if ($stmt->rowCount() == 0) {
            // Buat tabel penyewaan jika belum ada
            $pdo->exec("CREATE TABLE penyewaan (
                id INT(11) PRIMARY KEY AUTO_INCREMENT,
                user_id INT(11) NOT NULL,
                motor_id INT(11) NOT NULL,
                tanggal_sewa DATE NOT NULL,
                lama_sewa INT(11) NOT NULL,
                total_biaya INT(11) NOT NULL,
                status ENUM('menunggu', 'disetujui', 'ditolak', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id),
                FOREIGN KEY (motor_id) REFERENCES motor(id)
            )");
            return "Tabel penyewaan berhasil dibuat";
        }
        
        // Cek struktur tabel penyewaan
        $stmt = $pdo->query("DESCRIBE penyewaan");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $changes = [];
        
        // Periksa dan tambahkan kolom yang diperlukan
        if (!in_array('user_id', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan ADD COLUMN user_id INT(11) NOT NULL");
            $changes[] = "Menambahkan kolom user_id";
        }
        
        if (!in_array('motor_id', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan ADD COLUMN motor_id INT(11) NOT NULL");
            $changes[] = "Menambahkan kolom motor_id";
        }
        
        if (!in_array('tanggal_sewa', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan ADD COLUMN tanggal_sewa DATE NOT NULL");
            $changes[] = "Menambahkan kolom tanggal_sewa";
        }
        
        if (!in_array('lama_sewa', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan ADD COLUMN lama_sewa INT(11) NOT NULL");
            $changes[] = "Menambahkan kolom lama_sewa";
        }
        
        if (!in_array('total_biaya', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan ADD COLUMN total_biaya INT(11) NOT NULL");
            $changes[] = "Menambahkan kolom total_biaya";
        }
        
        // Periksa dan perbaiki kolom status
        if (!in_array('status', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan ADD COLUMN status ENUM('menunggu', 'disetujui', 'ditolak', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu'");
            $changes[] = "Menambahkan kolom status";
        } else {
            // Periksa apakah kolom status sudah memiliki enum yang benar
            $stmt = $pdo->query("SHOW COLUMNS FROM penyewaan LIKE 'status'");
            $columnInfo = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($columnInfo && strpos($columnInfo['Type'], "'menunggu'") === false) {
                $pdo->exec("ALTER TABLE penyewaan MODIFY COLUMN status ENUM('menunggu', 'disetujui', 'ditolak', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu'");
                $changes[] = "Memperbaiki kolom status";
            }
        }
        
        // Periksa dan tambahkan kolom created_at jika belum ada
        if (!in_array('created_at', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
            $changes[] = "Menambahkan kolom created_at";
        }
        
        // Hapus kolom yang tidak diperlukan jika ada
        if (in_array('id_user', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan DROP COLUMN id_user");
            $changes[] = "Menghapus kolom id_user (duplikat)";
        }
        
        if (in_array('id_motor', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan DROP COLUMN id_motor");
            $changes[] = "Menghapus kolom id_motor (duplikat)";
        }
        
        if (in_array('tgl_sewa', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan DROP COLUMN tgl_sewa");
            $changes[] = "Menghapus kolom tgl_sewa (duplikat)";
        }
        
        if (in_array('tgl_transaksi', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan DROP COLUMN tgl_transaksi");
            $changes[] = "Menghapus kolom tgl_transaksi (duplikat)";
        }
        
        if (in_array('tanggal', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan DROP COLUMN tanggal");
            $changes[] = "Menghapus kolom tanggal (duplikat)";
        }
        
        if (in_array('lama', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan DROP COLUMN lama");
            $changes[] = "Menghapus kolom lama (duplikat)";
        }
        
        if (in_array('durasi', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan DROP COLUMN durasi");
            $changes[] = "Menghapus kolom durasi (duplikat)";
        }
        
        if (in_array('jumlah_hari', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan DROP COLUMN jumlah_hari");
            $changes[] = "Menghapus kolom jumlah_hari (duplikat)";
        }
        
        if (in_array('biaya', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan DROP COLUMN biaya");
            $changes[] = "Menghapus kolom biaya (duplikat)";
        }
        
        if (in_array('total', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan DROP COLUMN total");
            $changes[] = "Menghapus kolom total (duplikat)";
        }
        
        if (in_array('harga', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan DROP COLUMN harga");
            $changes[] = "Menghapus kolom harga (duplikat)";
        }
        
        if (in_array('status_sewa', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan DROP COLUMN status_sewa");
            $changes[] = "Menghapus kolom status_sewa (duplikat)";
        }
        
        if (in_array('status_transaksi', $columns)) {
            $pdo->exec("ALTER TABLE penyewaan DROP COLUMN status_transaksi");
            $changes[] = "Menghapus kolom status_transaksi (duplikat)";
        }
        
        if (empty($changes)) {
            return "Struktur tabel sudah benar";
        } else {
            return "Perbaikan berhasil: " . implode(", ", $changes);
        }
    } catch (PDOException $e) {
        return "Error: " . $e->getMessage();
    }
}

// Fungsi untuk mengecek dan memperbaiki tabel motor
function fixMotorTable($pdo) {
    try {
        // Cek apakah tabel motor ada
        $stmt = $pdo->query("SHOW TABLES LIKE 'motor'");
        if ($stmt->rowCount() == 0) {
            return "Tabel motor tidak ditemukan";
        }
        
        // Cek struktur tabel motor
        $stmt = $pdo->query("DESCRIBE motor");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $changes = [];
        
        // Periksa dan tambahkan kolom yang diperlukan
        if (!in_array('status', $columns)) {
            $pdo->exec("ALTER TABLE motor ADD COLUMN status ENUM('Tersedia', 'Disewa', 'Perawatan') NOT NULL DEFAULT 'Tersedia'");
            $changes[] = "Menambahkan kolom status di tabel motor";
        } else {
            // Periksa apakah kolom status sudah memiliki enum yang benar
            $stmt = $pdo->query("SHOW COLUMNS FROM motor LIKE 'status'");
            $columnInfo = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($columnInfo && strpos($columnInfo['Type'], "'Tersedia'") === false) {
                $pdo->exec("ALTER TABLE motor MODIFY COLUMN status ENUM('Tersedia', 'Disewa', 'Perawatan') NOT NULL DEFAULT 'Tersedia'");
                $changes[] = "Memperbaiki kolom status di tabel motor";
            }
        }
        
        if (empty($changes)) {
            return "Struktur tabel motor sudah benar";
        } else {
            return "Perbaikan tabel motor: " . implode(", ", $changes);
        }
    } catch (PDOException $e) {
        return "Error: " . $e->getMessage();
    }
}

// Proses perbaikan tabel jika diminta
$fix_result = "";
if (isset($_POST['fix_table'])) {
    $fix_result = fixPenyewaanTable($pdo);
    $motor_result = fixMotorTable($pdo);
    // Refresh halaman untuk menerapkan perubahan
    header("Location: " . $_SERVER['PHP_SELF'] . "?fixed=1&result=" . urlencode($fix_result . " | " . $motor_result));
    exit;
}

try {
    // Cek struktur tabel penyewaan
    $stmt = $pdo->query("DESCRIBE penyewaan");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Cari kolom untuk ID user
    $user_column = null;
    $possible_user_columns = ['user_id', 'id_user', 'penyewa_id', 'id_penyewa', 'id_customer'];
    
    foreach ($possible_user_columns as $col) {
        if (in_array($col, $columns)) {
            $user_column = $col;
            break;
        }
    }
    
    // Cari kolom untuk ID motor
    $motor_column = null;
    $possible_motor_columns = ['motor_id', 'id_motor', 'motor', 'id_mobil'];
    
    foreach ($possible_motor_columns as $col) {
        if (in_array($col, $columns)) {
            $motor_column = $col;
            break;
        }
    }
    
    // Cari kolom untuk tanggal sewa
    $tanggal_column = null;
    $possible_tanggal_columns = ['tanggal_sewa', 'tanggal', 'tgl_sewa', 'tgl_transaksi'];
    
    foreach ($possible_tanggal_columns as $col) {
        if (in_array($col, $columns)) {
            $tanggal_column = $col;
            break;
        }
    }
    
    // Cari kolom untuk lama sewa
    $lama_column = null;
    $possible_lama_columns = ['lama_sewa', 'lama', 'durasi', 'jumlah_hari'];
    
    foreach ($possible_lama_columns as $col) {
        if (in_array($col, $columns)) {
            $lama_column = $col;
            break;
        }
    }
    
    // Cari kolom untuk total biaya
    $biaya_column = null;
    $possible_biaya_columns = ['total_biaya', 'biaya', 'total', 'harga'];
    
    foreach ($possible_biaya_columns as $col) {
        if (in_array($col, $columns)) {
            $biaya_column = $col;
            break;
        }
    }
    
    // Cari kolom untuk status
    $status_column = null;
    $possible_status_columns = ['status', 'status_sewa', 'status_transaksi'];
    
    foreach ($possible_status_columns as $col) {
        if (in_array($col, $columns)) {
            $status_column = $col;
            break;
        }
    }
    
    // Jika kolom penting tidak ditemukan, tampilkan error
    if (!$user_column || !$motor_column || !$status_column) {
        $error_details = "Struktur tabel penyewaan:\n";
        $error_details .= "- Kolom yang tersedia: " . implode(', ', $columns) . "\n";
        $error_details .= "- Kolom untuk ID user: " . ($user_column ?: 'Tidak ditemukan') . "\n";
        $error_details .= "- Kolom untuk ID motor: " . ($motor_column ?: 'Tidak ditemukan') . "\n";
        $error_details .= "- Kolom untuk tanggal: " . ($tanggal_column ?: 'Tidak ditemukan') . "\n";
        $error_details .= "- Kolom untuk lama sewa: " . ($lama_column ?: 'Tidak ditemukan') . "\n";
        $error_details .= "- Kolom untuk biaya: " . ($biaya_column ?: 'Tidak ditemukan') . "\n";
        $error_details .= "- Kolom untuk status: " . ($status_column ?: 'Tidak ditemukan');
        
        throw new PDOException($error_details);
    }
    
    // Hitung motor tersedia
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM motor WHERE status = 'Tersedia'");
    $stmt->execute();
    $motor_tersedia = $stmt->fetch()['total'];
    
    // Hitung sewa aktif
    $status_condition = $status_column ? "AND $status_column = 'disetujui'" : "";
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM penyewaan WHERE $user_column = ? $status_condition");
    $stmt->execute([$id_user]);
    $sewa_aktif = $stmt->fetch()['total'];
    
    // Ambil riwayat penyewaan terbaru
    $tanggal_order = $tanggal_column ? "ORDER BY p.$tanggal_column DESC" : "";
    $stmt = $pdo->prepare("
        SELECT p.*, m.merk, m.tipe_cc, m.no_plat, m.photo 
        FROM penyewaan p 
        JOIN motor m ON p.$motor_column = m.id 
        WHERE p.$user_column = ? 
        $tanggal_order 
        LIMIT 5
    ");
    $stmt->execute([$id_user]);
    $riwayat = $stmt->fetchAll();
    
    // Ambil data motor untuk ditampilkan di dashboard
    $stmt = $pdo->prepare("SELECT * FROM motor WHERE status = 'Tersedia' ORDER BY id DESC LIMIT 6");
    $stmt->execute();
    $motors = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error_message = $e->getMessage();
    $motor_tersedia = 0;
    $sewa_aktif = 0;
    $riwayat = [];
    $motors = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Penyewa - MotorRental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .motor-card {
            transition: transform 0.3s;
            height: 100%;
        }
        .motor-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .stat-card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .error-details {
            background-color: #f8f9fa;
            border-radius: 5px;
            padding: 15px;
            margin-top: 10px;
            font-family: monospace;
            white-space: pre-line;
        }
        .fix-button {
            margin-top: 15px;
        }
        .alert-fixed {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1050;
            max-width: 400px;
        }
    </style>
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
          <a class="nav-link active" href="penyewa.php">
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
            <i class="bi bi-cart-plus me-1"></i> Sewa Motor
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
    <div class="card dashboard-card p-4">
        <h1 class="welcome-text mb-1">Halo, <?= htmlspecialchars($nama) ?> 👋</h1>
        <p class="text-muted">Selamat datang di dashboard penyewa MotorRental</p>
        
        <?php if (isset($_GET['fixed'])): ?>
            <div class="alert alert-success alert-dismissible fade show alert-fixed" role="alert">
                <i class="bi bi-check-circle me-2"></i>
                <strong>Perbaikan Berhasil!</strong> 
                <div><?= htmlspecialchars(urldecode($_GET['result'])) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <strong>Error Database:</strong> Kolom yang diperlukan tidak ditemukan di tabel penyewaan
                <div class="error-details"><?= htmlspecialchars($error_message) ?></div>
                
                <div class="fix-button">
                    <h5><i class="bi bi-tools me-2"></i>Solusi:</h5>
                    <ol>
                        <li>Klik tombol "Perbaiki Tabel Otomatis" di bawah ini untuk memperbaiki struktur tabel</li>
                        <li>Sistem akan otomatis membuat/memperbaiki tabel penyewaan dan tabel motor</li>
                        <li>Setelah perbaikan, halaman akan otomatis di-refresh</li>
                        <li>Jika masih gagal, periksa struktur tabel di database Anda secara manual</li>
                    </ol>
                    
                    <form method="post" class="mt-3">
                        <button type="submit" name="fix_table" class="btn btn-warning">
                            <i class="bi bi-wrench me-1"></i> Perbaiki Tabel Otomatis
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="row mt-4">
            <div class="col-md-6 mb-3">
                <div class="stat-card card bg-primary text-white">
                    <div class="card-body d-flex align-items-center">
                        <div class="stat-icon me-3">
                            <i class="bi bi-motorcycle fs-1"></i>
                        </div>
                        <div>
                            <h5 class="card-title">Motor Tersedia</h5>
                            <h3 class="mb-0"><?= $motor_tersedia ?></h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="stat-card card bg-success text-white">
                    <div class="card-body d-flex align-items-center">
                        <div class="stat-icon me-3">
                            <i class="bi bi-calendar-check fs-1"></i>
                        </div>
                        <div>
                            <h5 class="card-title">Sewa Aktif</h5>
                            <h3 class="mb-0"><?= $sewa_aktif ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Motor Tersedia -->
        <div class="mt-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="section-title mb-0">
                    <i class="bi bi-motorcycle me-2"></i> Motor Tersedia
                </h4>
                <a href="motor.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            
            <?php if (!empty($motors)): ?>
                <div class="row">
                    <?php foreach ($motors as $motor): ?>
                        <div class="col-md-4 mb-4">
                            <div class="card motor-card">
                                <?php if(!empty($motor['photo'])): ?>
                                    <img src="../uploads/motor/<?= htmlspecialchars($motor['photo']) ?>" class="card-img-top" alt="Foto Motor" style="height: 200px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                                        <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="card-body">
                                    <h5 class="card-title"><?= htmlspecialchars($motor['merk']) ?></h5>
                                    <p class="card-text">
                                        <strong>CC:</strong> <?= htmlspecialchars($motor['tipe_cc']) ?> cc<br>
                                        <strong>No. Plat:</strong> <?= htmlspecialchars($motor['no_plat']) ?>
                                    </p>
                                    <a href="detail_motor.php?id=<?= $motor['id'] ?>" class="btn btn-primary w-100">
                                        <i class="bi bi-eye me-1"></i> Lihat Detail
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>Belum ada motor tersedia untuk disewa.
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Riwayat Penyewaan Terbaru -->
        <div class="mt-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="section-title mb-0">
                    <i class="bi bi-clock-history me-2"></i> Riwayat Penyewaan Terbaru
                </h4>
                <a href="riwayat_sewa.php" class="btn btn-sm btn-outline-primary">Lihat Semua Riwayat</a>
            </div>
            
            <?php if (!empty($riwayat)): ?>
                <div class="table-container">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Motor</th>
                                <th>Tanggal Sewa</th>
                                <th>Lama Sewa</th>
                                <th>Total Biaya</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($riwayat as $r): ?>
                            <tr>
                                <td><?= $r['id'] ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if(!empty($r['photo'])): ?>
                                            <img src="../uploads/motor/<?= htmlspecialchars($r['photo']) ?>" width="50" height="40" class="rounded me-2" style="object-fit: cover;">
                                        <?php endif; ?>
                                        <div>
                                            <strong><?= htmlspecialchars($r['merk']) ?></strong>
                                            <div class="small text-muted"><?= htmlspecialchars($r['no_plat']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= isset($r[$tanggal_column]) ? date('d/m/Y', strtotime($r[$tanggal_column])) : '-' ?></td>
                                <td><?= isset($r[$lama_column]) ? $r[$lama_column] . ' hari' : '-' ?></td>
                                <td><?= isset($r[$biaya_column]) ? 'Rp ' . number_format($r[$biaya_column], 0, ',', '.') : '-' ?></td>
                                <td>
                                    <?php if (isset($r[$status_column])): ?>
                                        <span class="badge bg-<?= 
                                            $r[$status_column] == 'disetujui' ? 'success' : 
                                            ($r[$status_column] == 'ditolak' ? 'danger' : 
                                            ($r[$status_column] == 'selesai' ? 'primary' : 
                                            ($r[$status_column] == 'dibatalkan' ? 'secondary' : 'warning'))) 
                                        ?>">
                                            <?= ucfirst($r[$status_column]) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>Belum ada riwayat penyewaan.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>