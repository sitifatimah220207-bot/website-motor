<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'pemilik') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $merk = $_POST['merk'];
    $tipe_cc = $_POST['tipe_cc'];
    $no_plat = $_POST['no_plat'];
    $pemilik_id = $_SESSION['user']['id'];
    
    // Handle upload foto
    $photo = '';
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $photo = time() . '_' . $_FILES['photo']['name'];
        move_uploaded_file($_FILES['photo']['tmp_name'], "../uploads/motor/" . $photo);
    }
    
    // Handle upload dokumen
    $dokumen = '';
    if (isset($_FILES['dokumen']) && $_FILES['dokumen']['error'] == 0) {
        $dokumen = time() . '_' . $_FILES['dokumen']['name'];
        move_uploaded_file($_FILES['dokumen']['tmp_name'], "../uploads/dokumen/" . $dokumen);
    }
    
    // Simpan ke database
    $stmt = $pdo->prepare("INSERT INTO motor (merk, tipe_cc, no_plat, photo, dokumen_kepemilikan, pemilik_id) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$merk, $tipe_cc, $no_plat, $photo, $dokumen, $pemilik_id]);
    
    header("Location: pemilik.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Motor - MotorRental</title>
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
          <a class="nav-link active" href="motor_add.php">
            <i class="bi bi-plus-circle me-1"></i> Tambah Motor
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="revenue.php">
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

<div class="container py-4">
    <div class="card shadow-lg">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Tambah Motor Baru</h4>
        </div>
        <div class="card-body p-4">
            <form method="post" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Merk Motor</label>
                        <input type="text" class="form-control" name="merk" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">CC</label>
                        <select class="form-select" name="tipe_cc" required>
                            <option value="">Pilih CC</option>
                            <option value="100">100 cc</option>
                            <option value="125">125 cc</option>
                            <option value="150">150 cc</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">No. Plat</label>
                        <input type="text" class="form-control" name="no_plat" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Foto Motor</label>
                        <input type="file" class="form-control" name="photo" accept="image/*">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Dokumen Kepemilikan</label>
                        <input type="file" class="form-control" name="dokumen" accept="image/*,.pdf">
                    </div>
                </div>
                <div class="d-flex justify-content-between mt-4">
                    <a href="pemilik.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i> Simpan Motor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>