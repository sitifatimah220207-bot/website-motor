<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'penyewa') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

// Cek apakah ada ID penyewaan
if (!isset($_GET['id'])) {
    header("Location: riwayat_sewa.php");
    exit;
}

$id_penyewaan = $_GET['id'];

// Cek struktur tabel penyewaan
try {
    $stmt = $pdo->query("DESCRIBE penyewaan");
    $penyewaan_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Cari kolom yang kemungkinan menyimpan ID user
    $user_column = '';
    foreach ($penyewaan_columns as $column) {
        if (strpos($column, 'user') !== false || strpos($column, 'penyewa') !== false) {
            $user_column = $column;
            break;
        }
    }
    
    // Jika tidak ditemukan, gunakan default 'id_user'
    if (empty($user_column)) {
        $user_column = 'id_user';
    }
    
    // Ambil data penyewaan
    $stmt = $pdo->prepare("SELECT * FROM penyewaan WHERE id = ? AND $user_column = ?");
    $stmt->execute([$id_penyewaan, $_SESSION['user']['id']]);
    $penyewaan = $stmt->fetch();
    
    if (!$penyewaan) {
        header("Location: riwayat_sewa.php");
        exit;
    }
    
    // Ambil data motor
    $stmt = $pdo->prepare("SELECT * FROM motor WHERE id = ?");
    $stmt->execute([$penyewaan['id_motor']]);
    $motor = $stmt->fetch();
    
    // Cari kolom yang kemungkinan menyimpan nama motor
    $nama_motor_column = '';
    foreach (array_keys($motor) as $column) {
        if (strpos($column, 'nama') !== false || strpos($column, 'motor') !== false) {
            $nama_motor_column = $column;
            break;
        }
    }
    
    // Jika tidak ditemukan, gunakan default
    if (empty($nama_motor_column)) {
        $nama_motor_column = 'nama';
    }
    
    // Proses pembayaran
    if (isset($_POST['bayar'])) {
        $metode_pembayaran = $_POST['metode_pembayaran'];
        
        // Cek struktur tabel pembayaran
        try {
            $stmt = $pdo->query("DESCRIBE pembayaran");
            $pembayaran_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Cari kolom yang kemungkinan menyimpan ID penyewaan
            $penyewaan_column = '';
            foreach ($pembayaran_columns as $column) {
                if (strpos($column, 'penyewaan') !== false || strpos($column, 'booking') !== false) {
                    $penyewaan_column = $column;
                    break;
                }
            }
            
            // Jika tidak ditemukan, gunakan default 'id_penyewaan'
            if (empty($penyewaan_column)) {
                $penyewaan_column = 'id_penyewaan';
            }
            
            // Simpan data pembayaran
            $stmt = $pdo->prepare("INSERT INTO pembayaran ($penyewaan_column, jumlah, metode_pembayaran, status) VALUES (?, ?, ?, 'success')");
            $stmt->execute([$id_penyewaan, $penyewaan['total_biaya'], $metode_pembayaran]);
            
            // Update status penyewaan menjadi 'dibayar'
            $stmt = $pdo->prepare("UPDATE penyewaan SET status = 'dibayar' WHERE id = ?");
            $stmt->execute([$id_penyewaan]);
            
            header("Location: riwayat_sewa.php?success=payment");
            exit;
            
        } catch (PDOException $e) {
            $error_message = $e->getMessage();
        }
    }
    
} catch (PDOException $e) {
    $error_message = $e->getMessage();
    $penyewaan = null;
    $motor = null;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pembayaran - MotorRental</title>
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
          <a class="nav-link" href="motor.php">
            <i class="bi bi-motorcycle me-1"></i> Sewa Motor
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="riwayat_sewa.php">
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
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card dashboard-card">
                <div class="card-header bg-white">
                    <h4 class="section-title mb-0">
                        <i class="bi bi-credit-card me-2"></i> Pembayaran Sewa Motor
                    </h4>
                </div>
                <div class="card-body">
                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            <strong>Error:</strong> <?= htmlspecialchars($error_message) ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($penyewaan && $motor): ?>
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h5>Informasi Penyewaan</h5>
                                <table class="table table-sm">
                                    <tr>
                                        <td>ID Penyewaan</td>
                                        <td><?= $penyewaan['id'] ?></td>
                                    </tr>
                                    <tr>
                                        <td>Motor</td>
                                        <td><?= htmlspecialchars($motor[$nama_motor_column]) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Tanggal Sewa</td>
                                        <td><?= date('d/m/Y', strtotime($penyewaan['tanggal_sewa'])) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Lama Sewa</td>
                                        <td><?= $penyewaan['lama_sewa'] ?> hari</td>
                                    </tr>
                                    <tr>
                                        <td>Total Biaya</td>
                                        <td><strong>Rp <?= number_format($penyewaan['total_biaya'], 0, ',', '.') ?></strong></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h5>Metode Pembayaran</h5>
                                <form method="post" action="">
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="metode_pembayaran" id="transfer" value="transfer" checked>
                                            <label class="form-check-label" for="transfer">
                                                Transfer Bank
                                            </label>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="metode_pembayaran" id="cash" value="cash">
                                            <label class="form-check-label" for="cash">
                                                Cash (Bayar di Tempat)
                                            </label>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="metode_pembayaran" id="ewallet" value="ewallet">
                                            <label class="form-check-label" for="ewallet">
                                                E-Wallet
                                            </label>
                                        </div>
                                    </div>
                                    <div class="d-grid gap-2">
                                        <button type="submit" name="bayar" class="btn btn-primary">
                                            <i class="bi bi-credit-card me-1"></i> Proses Pembayaran
                                        </button>
                                        <a href="riwayat_sewa.php" class="btn btn-outline-secondary">Kembali</a>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                        <?php if ($_POST['metode_pembayaran'] == 'transfer'): ?>
                        <div class="alert alert-info">
                            <h5>Informasi Transfer</h5>
                            <p>Silakan transfer ke rekening berikut:</p>
                            <table class="table table-sm">
                                <tr>
                                    <td>Bank</td>
                                    <td>Bank Central Asia (BCA)</td>
                                </tr>
                                <tr>
                                    <td>No. Rekening</td>
                                    <td>1234567890</td>
                                </tr>
                                <tr>
                                    <td>Atas Nama</td>
                                    <td>PT. MotorRental Indonesia</td>
                                </tr>
                            </table>
                            <p>Setelah melakukan transfer, klik tombol "Proses Pembayaran" untuk konfirmasi.</p>
                        </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            Data penyewaan tidak ditemukan.
                        </div>
                        <div class="text-center">
                            <a href="riwayat_sewa.php" class="btn btn-primary">Kembali ke Riwayat</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>