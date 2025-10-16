<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'penyewa') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

$nama = $_SESSION['user']['nama'];
$id_user = $_SESSION['user']['id'];

// Ambil ID transaksi dari URL
$transaksi_id = $_GET['id'] ?? 0;

// Ambil data transaksi
try {
    $stmt = $pdo->prepare("
        SELECT t.*, p.motor_id, p.tanggal_sewa, p.tanggal_kembali, p.keterangan,
               m.merk, m.tipe_cc, m.no_plat, m.photo
        FROM transaksi t
        JOIN penyewaan p ON t.penyewaan_id = p.id
        JOIN motor m ON p.motor_id = m.id
        WHERE t.id = ? AND t.penyewa_id = ?
    ");
    $stmt->execute([$transaksi_id, $id_user]);
    $transaksi = $stmt->fetch();
    
    if (!$transaksi) {
        header("Location: riwayat_sewa.php");
        exit;
    }
} catch (PDOException $e) {
    $error_message = "Error: " . $e->getMessage();
    $transaksi = null;
}

// Proses upload bukti pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $transaksi) {
    $errors = [];
    
    // Validasi bukti pembayaran
    if (isset($_FILES['bukti_pembayaran']) && $_FILES['bukti_pembayaran']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (in_array($_FILES['bukti_pembayaran']['type'], $allowed_types)) {
            if ($_FILES['bukti_pembayaran']['size'] <= $max_size) {
                // Buat nama file unik
                $file_ext = pathinfo($_FILES['bukti_pembayaran']['name'], PATHINFO_EXTENSION);
                $new_filename = 'bukti_' . $transaksi_id . '_' . time() . '.' . $file_ext;
                $upload_path = '../uploads/bukti/' . $new_filename;
                
                // Buat folder jika belum ada
                if (!is_dir('../uploads/bukti/')) {
                    mkdir('../uploads/bukti/', 0777, true);
                }
                
                // Upload file
                if (move_uploaded_file($_FILES['bukti_pembayaran']['tmp_name'], $upload_path)) {
                    // Update database
                    $stmt = $pdo->prepare("
                        UPDATE transaksi 
                        SET bukti_pembayaran = ?, status = 'Menunggu Verifikasi' 
                        WHERE id = ?
                    ");
                    $stmt->execute([$new_filename, $transaksi_id]);
                    
                    $success_message = "Bukti pembayaran berhasil diupload. Silakan tunggu verifikasi admin.";
                    
                    // Refresh data
                    header("Location: transaksi.php?id=" . $transaksi_id . "&success=1");
                    exit;
                } else {
                    $errors[] = "Gagal mengupload bukti pembayaran";
                }
            } else {
                $errors[] = "Ukuran bukti pembayaran maksimal 2MB";
            }
        } else {
            $errors[] = "Format bukti pembayaran harus JPG atau PNG";
        }
    } else {
        $errors[] = "Silakan pilih bukti pembayaran";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Transaksi - MotorRental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/transaksi.css">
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
    <?php if ($transaksi): ?>
        <div class="row">
            <div class="col-lg-8">
                <div class="card dashboard-card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-receipt me-2"></i> Detail Transaksi
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($success_message)): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="bi bi-check-circle me-2"></i>
                                <?= $success_message ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?= $error ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>ID Transaksi:</strong> #<?= str_pad($transaksi['id'], 6, '0', STR_PAD_LEFT) ?></p>
                                <p class="mb-1"><strong>Tanggal Transaksi:</strong> <?= date('d/m/Y H:i', strtotime($transaksi['tanggal_transaksi'])) ?></p>
                                <p class="mb-1"><strong>Status:</strong> 
                                    <span class="badge bg-<?= 
                                        $transaksi['status'] == 'Berhasil' ? 'success' : 
                                        ($transaksi['status'] == 'Menunggu Verifikasi' ? 'warning' : 
                                        ($transaksi['status'] == 'Ditolak' ? 'danger' : 'secondary')) 
                                    ?>">
                                        <?= $transaksi['status'] ?>
                                    </span>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Metode Pembayaran:</strong> <?= htmlspecialchars($transaksi['metode_pembayaran']) ?></p>
                                <p class="mb-1"><strong>Total Bayar:</strong> Rp <?= number_format($transaksi['total_bayar'], 0, ',', '.') ?></p>
                                <?php if (!empty($transaksi['tanggal_verifikasi'])): ?>
                                    <p class="mb-1"><strong>Tanggal Verifikasi:</strong> <?= date('d/m/Y H:i', strtotime($transaksi['tanggal_verifikasi'])) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <h6 class="mb-3">Informasi Sewa</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Motor:</strong> <?= htmlspecialchars($transaksi['merk']) ?> (<?= htmlspecialchars($transaksi['tipe_cc']) ?> cc)</p>
                                <p class="mb-1"><strong>No. Plat:</strong> <?= htmlspecialchars($transaksi['no_plat']) ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Tanggal Sewa:</strong> <?= date('d/m/Y', strtotime($transaksi['tanggal_sewa'])) ?></p>
                                <p class="mb-1"><strong>Tanggal Kembali:</strong> <?= date('d/m/Y', strtotime($transaksi['tanggal_kembali'])) ?></p>
                            </div>
                        </div>
                        
                        <?php if (!empty($transaksi['keterangan'])): ?>
                            <p class="mb-1"><strong>Keterangan:</strong> <?= htmlspecialchars($transaksi['keterangan']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if ($transaksi['status'] == 'Menunggu Pembayaran'): ?>
                    <div class="card dashboard-card">
                        <div class="card-header bg-warning text-white">
                            <h5 class="mb-0">
                                <i class="bi bi-credit-card me-2"></i> Upload Bukti Pembayaran
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="upload-area mb-3">
                                <i class="bi bi-cloud-upload upload-icon"></i>
                                <h5>Upload Bukti Pembayaran</h5>
                                <p class="text-muted">Seret dan drop file bukti pembayaran di sini atau klik untuk browse</p>
                                <p class="text-muted small">Format: JPG/PNG, Maksimal: 2MB</p>
                            </div>
                            
                            <form method="post" enctype="multipart/form-data">
                                <div class="mb-3">
                                    <input type="file" class="form-control" id="bukti_pembayaran" name="bukti_pembayaran" accept="image/jpeg, image/jpg, image/png" required>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-warning">
                                        <i class="bi bi-upload me-1"></i> Upload Bukti Pembayaran
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($transaksi['bukti_pembayaran'])): ?>
                    <div class="card dashboard-card">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0">
                                <i class="bi bi-file-earmark-image me-2"></i> Bukti Pembayaran
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="text-center">
                                <img src="../uploads/bukti/<?= htmlspecialchars($transaksi['bukti_pembayaran']) ?>" alt="Bukti Pembayaran" class="img-fluid mb-3" style="max-height: 300px;">
                                <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                                    <a href="../uploads/bukti/<?= htmlspecialchars($transaksi['bukti_pembayaran']) ?>" target="_blank" class="btn btn-outline-primary">
                                        <i class="bi bi-zoom-in me-1"></i> Lihat Ukuran Penuh
                                    </a>
                                    <a href="../uploads/bukti/<?= htmlspecialchars($transaksi['bukti_pembayaran']) ?>" download class="btn btn-outline-success">
                                        <i class="bi bi-download me-1"></i> Download
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="col-lg-4">
                <div class="card dashboard-card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <i class="bi bi-motorcycle me-2"></i> Motor yang Disewa
                        </h5>
                    </div>
                    <div class="card-body text-center">
                        <?php if(!empty($transaksi['photo'])): ?>
                            <img src="../uploads/motor/<?= htmlspecialchars($transaksi['photo']) ?>" alt="<?= htmlspecialchars($transaksi['merk']) ?>" class="motor-img mb-3">
                        <?php else: ?>
                            <div class="bg-light rounded d-flex align-items-center justify-content-center motor-img mb-3">
                                <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                            </div>
                        <?php endif; ?>
                        
                        <h5><?= htmlspecialchars($transaksi['merk']) ?></h5>
                        <p class="text-muted mb-0"><?= htmlspecialchars($transaksi['tipe_cc']) ?> cc - <?= htmlspecialchars($transaksi['no_plat']) ?></p>
                    </div>
                </div>
                
                <div class="card dashboard-card mt-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <i class="bi bi-info-circle me-2"></i> Informasi Penting
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-start mb-3">
                            <i class="bi bi-clock-history text-primary me-2 mt-1"></i>
                            <div>
                                <h6 class="mb-1">Jam Operasional</h6>
                                <p class="text-muted mb-0">Senin - Sabtu: 08:00 - 17:00<br>Minggu: Tutup</p>
                            </div>
                        </div>
                        
                        <div class="d-flex align-items-start mb-3">
                            <i class="bi bi-telephone text-primary me-2 mt-1"></i>
                            <div>
                                <h6 class="mb-1">Kontak</h6>
                                <p class="text-muted mb-0">+62 812-3456-7890<br>info@motorrental.com</p>
                            </div>
                        </div>
                        
                        <div class="d-flex align-items-start">
                            <i class="bi bi-geo-alt text-primary me-2 mt-1"></i>
                            <div>
                                <h6 class="mb-1">Lokasi</h6>
                                <p class="text-muted mb-0">Jl. Motor No. 123, Jakarta</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-2"></i>
            Transaksi tidak ditemukan.
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>