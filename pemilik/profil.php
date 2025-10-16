<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'pemilik') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

$nama = $_SESSION['user']['nama'];
$email = $_SESSION['user']['email'];
$no_tlpn = $_SESSION['user']['no_tlpn'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_baru = $_POST['nama'];
    $email_baru = $_POST['email'];
    $no_tlpn_baru = $_POST['no_tlpn'];
    
    $stmt = $pdo->prepare("UPDATE users SET nama = ?, email = ?, no_tlpn = ? WHERE id = ?");
    $stmt->execute([$nama_baru, $email_baru, $no_tlpn_baru, $_SESSION['user']['id']]);
    
    // Update session
    $_SESSION['user']['nama'] = $nama_baru;
    $_SESSION['user']['email'] = $email_baru;
    $_SESSION['user']['no_tlpn'] = $no_tlpn_baru;
    
    header("Location: profil.php?success=1");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Profil Pemilik - MotorRental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<!-- Navbar sama seperti dashboard -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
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
          <a class="nav-link" href="revenue.php">
            <i class="bi bi-cash-stack me-1"></i> Laporan Bagi Hasil
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="profil.php">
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

<div class="container py-4">
    <div class="row">
        <div class="col-lg-4 mb-4">
            <div class="card shadow text-center">
                <div class="card-body">
                    <div class="mb-3">
                        <i class="bi bi-person-circle" style="font-size: 5rem; color: #6c757d;"></i>
                    </div>
                    <h4><?= htmlspecialchars($nama) ?></h4>
                    <p class="text-muted">Pemilik Motor</p>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-info text-white">
                    <h4 class="mb-0"><i class="bi bi-person-gear me-2"></i>Informasi Profil</h4>
                </div>
                <div class="card-body p-4">
                    <?php if(isset($_GET['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle me-2"></i> Profil berhasil diperbarui!
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="post">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" name="nama" value="<?= htmlspecialchars($nama) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($email) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">No. Telepon</label>
                                <input type="text" class="form-control" name="no_tlpn" value="<?= htmlspecialchars($no_tlpn) ?>" required>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end mt-4">
                            <button type="submit" class="btn btn-info">
                                <i class="bi bi-check-circle me-1"></i> Update Profil
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>