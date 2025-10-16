<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'penyewa') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

$id_penyewaan = isset($_GET['id_penyewaan']) ? $_GET['id_penyewaan'] : '';

if (empty($id_penyewaan)) {
    header("Location: riwayat_sewa.php");
    exit;
}

// Cari kolom user di tabel penyewaan
$stmt = $pdo->query("DESCRIBE penyewaan");
$penyewaan_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

$user_column = '';
foreach ($penyewaan_columns as $column) {
    if (strpos($column, 'user') !== false || strpos($column, 'penyewa') !== false) {
        $user_column = $column;
        break;
    }
}

if (empty($user_column)) {
    $user_column = 'id_user';
}

// Ambil data penyewaan
$stmt = $pdo->prepare("INSERT INTO transaksi (penyewaan_id, penyewa_id, motor_id, total_bayar, metode_pembayaran, status) 
                       VALUES (?, ?, ?, ?, ?, ?)");
$stmt->execute([$penyewaan_id, $penyewa_id, $motor_id, $total_bayar, $metode, $status]);


if (!$penyewaan) {
    header("Location: riwayat_sewa.php");
    exit;
}

// Ambil data motor
$stmt = $pdo->prepare("SELECT * FROM motor WHERE id = ?");
$stmt->execute([$penyewaan['id_motor']]);
$motor = $stmt->fetch();

// Cari kolom nama motor
$stmt = $pdo->query("DESCRIBE motor");
$motor_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

$nama_motor_column = '';
foreach ($motor_columns as $column) {
    if (strpos($column, 'nama') !== false || strpos($column, 'motor') !== false) {
        $nama_motor_column = $column;
        break;
    }
}

if (empty($nama_motor_column)) {
    $nama_motor_column = 'nama_motor';
}

// Proses pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bayar'])) {
    $bukti_pembayaran = $_FILES['bukti_pembayaran'];
    
    if ($bukti_pembayaran['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (in_array($bukti_pembayaran['type'], $allowed_types) && $bukti_pembayaran['size'] <= $max_size) {
            $filename = time() . '_' . $bukti_pembayaran['name'];
            $destination = "../uploads/bukti_pembayaran/" . $filename;
            
            if (move_uploaded_file($bukti_pembayaran['tmp_name'], $destination)) {
                try {
                    // Update status penyewaan dan simpan bukti pembayaran
                    $stmt = $pdo->prepare("UPDATE penyewaan SET bukti_pembayaran = ?, status = 'menunggu_konfirmasi' WHERE id = ?");
                    $stmt->execute([$filename, $id_penyewaan]);
                    
                    $_SESSION['success'] = "Pembayaran berhasil dikirim. Tunggu konfirmasi dari admin.";
                    header("Location: riwayat_sewa.php");
                    exit;
                } catch (PDOException $e) {
                    $_SESSION['error'] = "Error: " . $e->getMessage();
                }
            } else {
                $_SESSION['error'] = "Gagal mengupload bukti pembayaran.";
            }
        } else {
            $_SESSION['error'] = "File tidak valid atau ukuran terlalu besar.";
        }
    } else {
        $_SESSION['error'] = "Harap upload bukti pembayaran.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-2"></i> <?= $_SESSION['error'] ?>
            <?php unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h4><i class="bi bi-credit-card me-2"></i>Pembayaran Sewa Motor</h4>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h5>Detail Penyewaan</h5>
                    <table class="table table-borderless">
                        <tr>
                            <td>Motor</td>
                            <td>: <?= htmlspecialchars($motor[$nama_motor_column] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td>Tanggal Sewa</td>
                            <td>: <?= date('d/m/Y', strtotime($penyewaan['tanggal_sewa'])) ?></td>
                        </tr>
                        <tr>
                            <td>Lama Sewa</td>
                            <td>: <?= $penyewaan['lama_sewa'] ?> hari</td>
                        </tr>
                        <tr>
                            <td>Tanggal Kembali</td>
                            <td>: <?= date('d/m/Y', strtotime($penyewaan['tanggal_kembali'])) ?></td>
                        </tr>
                        <tr>
                            <td>Metode Pembayaran</td>
                            <td>: <?= ucfirst($penyewaan['metode_pembayaran']) ?></td>
                        </tr>
                        <tr>
                            <td>Total Biaya</td>
                            <td>: <strong>Rp <?= number_format($penyewaan['total_biaya'], 0, ',', '.') ?></strong></td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h5>Informasi Pembayaran</h5>
                    <?php if ($penyewaan['metode_pembayaran'] == 'transfer'): ?>
                        <div class="alert alert-info">
                            <h6>Rekening Tujuan</h6>
                            <p>Bank: BCA<br>
                            No. Rekening: 1234567890<br>
                            Atas Nama: PT. Motor Rental</p>
                            <p class="mb-0">Silakan transfer sesuai total biaya dan upload bukti transfer di bawah.</p>
                        </div>
                    <?php elseif ($penyewaan['metode_pembayaran'] == 'ewallet'): ?>
                        <div class="alert alert-info">
                            <h6>E-Wallet</h6>
                            <p>OVO/Gopay/DANA: 081234567890<br>
                            Atas Nama: PT. Motor Rental</p>
                            <p class="mb-0">Silakan transfer sesuai total biaya dan upload bukti pembayaran di bawah.</p>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <h6>Pembayaran Cash</h6>
                            <p>Silakan datang ke kantor kami untuk melakukan pembayaran cash.</p>
                            <p class="mb-0">Alamat: Jl. Contoh No. 123, Jakarta</p>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($penyewaan['metode_pembayaran'] != 'cash'): ?>
                    <form method="post" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="bukti_pembayaran" class="form-label">Upload Bukti Pembayaran</label>
                            <input type="file" class="form-control" id="bukti_pembayaran" name="bukti_pembayaran" accept="image/*" required>
                            <div class="form-text">Format: JPG, JPEG, PNG. Maksimal: 2MB</div>
                        </div>
                        <button type="submit" name="bayar" class="btn btn-primary">Kirim Bukti Pembayaran</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>