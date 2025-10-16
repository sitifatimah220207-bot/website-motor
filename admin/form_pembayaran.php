<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

// Fungsi untuk mendeteksi nama kolom
function detectColumnName($pdo, $table, $possibleNames) {
    try {
        $stmt = $pdo->query("DESCRIBE $table");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($possibleNames as $name) {
            if (in_array($name, $columns)) {
                return $name;
            }
        }
        
        return null;
    } catch (PDOException $e) {
        return null;
    }
}

// Deteksi nama kolom di tabel transaksi yang menghubungkan ke penyewaan
 $transaksi_to_penyewaan = detectColumnName($pdo, 'transaksi', ['id_penyewaan', 'penyewaan_id', 'sewa_id', 'penyewa_id']);
if (!$transaksi_to_penyewaan) $transaksi_to_penyewaan = 'penyewaan_id'; // Default

// Deteksi nama kolom di tabel penyewaan
 $user_column = detectColumnName($pdo, 'penyewaan', ['id_user', 'user_id', 'customer_id', 'pelanggan_id', 'id_customer']);
if (!$user_column) $user_column = 'user_id'; // Default

 $motor_column = detectColumnName($pdo, 'penyewaan', ['id_motor', 'motor_id', 'kendaraan_id']);
if (!$motor_column) $motor_column = 'motor_id'; // Default

// Deteksi nama kolom di tabel motor
 $merk_column = detectColumnName($pdo, 'motor', ['merk', 'merek', 'nama_motor']);
if (!$merk_column) $merk_column = 'merk'; // Default

 $cc_column = detectColumnName($pdo, 'motor', ['cc', 'tipe_cc', 'kapasitas', 'engine_cc']);
if (!$cc_column) $cc_column = 'cc'; // Default

// Cek dan buat tabel jika belum ada
try {
    // Cek tabel transaksi
    $pdo->exec("CREATE TABLE IF NOT EXISTS transaksi (
        id INT(11) PRIMARY KEY AUTO_INCREMENT,
        $transaksi_to_penyewaan INT(11) NOT NULL,
        tanggal_transaksi DATETIME NOT NULL,
        total_bayar DECIMAL(10,2) NOT NULL,
        metode_pembayaran VARCHAR(50) NOT NULL,
        status VARCHAR(20) NOT NULL,
        bagi_hasil_pemilik DECIMAL(10,2) NOT NULL,
        bagi_hasil_admin DECIMAL(10,2) NOT NULL,
        bukti_pembayaran VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY ($transaksi_to_penyewaan) REFERENCES penyewaan(id) ON DELETE CASCADE
    )");
    
    // Cek tabel metode_pembayaran
    $pdo->exec("CREATE TABLE IF NOT EXISTS metode_pembayaran (
        id INT(11) PRIMARY KEY AUTO_INCREMENT,
        nama_metode VARCHAR(50) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Insert default metode pembayaran jika belum ada
    $stmt = $pdo->query("SELECT COUNT(*) FROM metode_pembayaran");
    $count = $stmt->fetchColumn();
    
    if ($count == 0) {
        $pdo->exec("INSERT INTO metode_pembayaran (nama_metode) VALUES 
            ('Transfer Bank'), ('Cash'), ('OVO'), ('GoPay'), ('DANA')");
    }
} catch (PDOException $e) {
    // Abaikan error jika tabel sudah ada
}

// Ambil data penyewaan yang belum memiliki pembayaran
try {
    $query = "
        SELECT p.id, u.nama as nama_user, m.$merk_column as merk, m.$cc_column as tipe_cc, p.tanggal_sewa, p.tanggal_kembali, p.total_biaya
        FROM penyewaan p
        JOIN users u ON p.$user_column = u.id
        JOIN motor m ON p.$motor_column = m.id
        LEFT JOIN transaksi t ON p.id = t.$transaksi_to_penyewaan
        WHERE t.id IS NULL
        ORDER BY p.tanggal_sewa DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $penyewaans = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = "Error: " . $e->getMessage();
    $penyewaans = [];
}

// Ambil metode pembayaran yang sudah ada
try {
    $stmt = $pdo->query("SELECT * FROM metode_pembayaran ORDER BY nama_metode");
    $metode_pembayarans = $stmt->fetchAll();
} catch (PDOException $e) {
    $metode_pembayarans = [];
}

// Proses form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_penyewaan = $_POST['id_penyewaan'] ?? '';
    $metode_pembayaran = $_POST['metode_pembayaran'] ?? '';
    $metode_baru = $_POST['metode_baru'] ?? '';
    $total_bayar = $_POST['total_bayar'] ?? 0;
    $status = $_POST['status'] ?? 'Berhasil';
    
    // Validasi input
    if (empty($id_penyewaan) || empty($metode_pembayaran) || empty($total_bayar)) {
        $error_message = "Semua field harus diisi!";
    } else {
        // Jika ada metode pembayaran baru
        if ($metode_pembayaran == 'baru' && !empty($metode_baru)) {
            try {
                // Simpan metode pembayaran baru
                $stmt = $pdo->prepare("INSERT INTO metode_pembayaran (nama_metode) VALUES (?)");
                $stmt->execute([$metode_baru]);
                $metode_pembayaran = $metode_baru;
            } catch (PDOException $e) {
                $error_message = "Gagal menambah metode pembayaran: " . $e->getMessage();
            }
        }
        
        // Hitung bagi hasil (50:50)
        $bagi_hasil_pemilik = $total_bayar * 0.5;
        $bagi_hasil_admin = $total_bayar * 0.5;
        
        try {
            // Simpan transaksi
            $stmt = $pdo->prepare("
                INSERT INTO transaksi 
                ($transaksi_to_penyewaan, tanggal_transaksi, total_bayar, metode_pembayaran, status, bagi_hasil_pemilik, bagi_hasil_admin) 
                VALUES (?, NOW(), ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $id_penyewaan, 
                $total_bayar, 
                $metode_pembayaran, 
                $status, 
                $bagi_hasil_pemilik, 
                $bagi_hasil_admin
            ]);
            
            $_SESSION['success'] = "Pembayaran berhasil ditambahkan!";
            header("Location: pembayaran.php");
            exit;
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Pembayaran - MotorRental Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .dashboard-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        .card-header {
            border-bottom: 1px solid rgba(0, 0, 0, 0.125);
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container-fluid">
    <a class="navbar-brand d-flex align-items-center" href="admin.php">
        <i class="bi bi-motorcycle me-2"></i> MotorRental - Admin
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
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
          <a class="nav-link active" href="pembayaran.php">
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
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card dashboard-card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-plus-circle me-2"></i> Tambah Pembayaran Baru
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            <?= $error_message ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle me-2"></i>
                            <?= $_SESSION['success'] ?>
                            <?php unset($_SESSION['success']); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (empty($penyewaans)): ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            Tidak ada data penyewaan yang belum dibayar. 
                            <a href="penyewaan.php" class="alert-link">Lihat data penyewaan</a>
                        </div>
                    <?php else: ?>
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">Pilih Penyewaan</label>
                            <select class="form-select" name="id_penyewaan" required>
                                <option value="">-- Pilih Penyewaan --</option>
                                <?php foreach ($penyewaans as $p): ?>
                                <option value="<?= $p['id'] ?>">
                                    <?= htmlspecialchars($p['nama_user']) ?> - 
                                    <?= htmlspecialchars($p['merk']) ?> <?= $p['tipe_cc'] ?>cc 
                                    (<?= date('d/m/Y', strtotime($p['tanggal_sewa'])) ?> - <?= date('d/m/Y', strtotime($p['tanggal_kembali'])) ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Metode Pembayaran</label>
                            <select class="form-select" name="metode_pembayaran" id="metode_pembayaran" required>
                                <option value="">-- Pilih Metode --</option>
                                <?php foreach ($metode_pembayarans as $m): ?>
                                <option value="<?= htmlspecialchars($m['nama_metode']) ?>">
                                    <?= htmlspecialchars($m['nama_metode']) ?>
                                </option>
                                <?php endforeach; ?>
                                <option value="baru">+ Tambah Metode Baru</option>
                            </select>
                        </div>
                        
                        <div class="mb-3" id="metode_baru_container" style="display: none;">
                            <label class="form-label">Nama Metode Baru</label>
                            <input type="text" class="form-control" name="metode_baru" id="metode_baru" placeholder="Contoh: OVO, GoPay, DANA">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Total Bayar</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control" name="total_bayar" required min="0" step="0.01">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Status Pembayaran</label>
                            <select class="form-select" name="status" required>
                                <option value="Berhasil">Berhasil</option>
                                <option value="Menunggu Pembayaran">Menunggu Pembayaran</option>
                                <option value="Gagal">Gagal</option>
                            </select>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i> Simpan Pembayaran
                            </button>
                            <a href="pembayaran.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle me-1"></i> Batal
                            </a>
                        </div>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('metode_pembayaran').addEventListener('change', function() {
    const metodeBaruContainer = document.getElementById('metode_baru_container');
    const metodeBaruInput = document.getElementById('metode_baru');
    
    if (this.value === 'baru') {
        metodeBaruContainer.style.display = 'block';
        metodeBaruInput.required = true;
    } else {
        metodeBaruContainer.style.display = 'none';
        metodeBaruInput.required = false;
        metodeBaruInput.value = '';
    }
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>