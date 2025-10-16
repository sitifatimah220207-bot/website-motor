<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'penyewa') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

$id_user = $_SESSION['user']['id'];

// Proses ubah password
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $errors = [];
    
    $password_lama = $_POST['password_lama'] ?? '';
    $password_baru = $_POST['password_baru'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';
    
    // Validasi input
    if (empty($password_lama)) {
        $errors[] = "Password lama tidak boleh kosong";
    }
    
    if (empty($password_baru)) {
        $errors[] = "Password baru tidak boleh kosong";
    } elseif (strlen($password_baru) < 6) {
        $errors[] = "Password baru minimal 6 karakter";
    }
    
    if (empty($konfirmasi_password)) {
        $errors[] = "Konfirmasi password tidak boleh kosong";
    } elseif ($password_baru != $konfirmasi_password) {
        $errors[] = "Password baru dan konfirmasi password tidak cocok";
    }
    
    // Cek password lama
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$id_user]);
            $user = $stmt->fetch();
            
            if (password_verify($password_lama, $user['password'])) {
                // Update password
                $hashed_password = password_hash($password_baru, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ?, password_updated_at = NOW() WHERE id = ?");
                $stmt->execute([$hashed_password, $id_user]);
                
                $success_message = "Password berhasil diubah";
            } else {
                $errors[] = "Password lama salah";
            }
        } catch (PDOException $e) {
            $errors[] = "Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Ubah Password - MotorRental</title>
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
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card dashboard-card">
                <div class="card-header bg-white">
                    <h4 class="mb-0">
                        <i class="bi bi-key me-2"></i> Ubah Password
                    </h4>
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
                    
                    <form method="post">
                        <div class="mb-3">
                            <label for="password_lama" class="form-label">Password Lama</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="password_lama" name="password_lama" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePasswordLama">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password_baru" class="form-label">Password Baru</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="password_baru" name="password_baru" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePasswordBaru">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="form-text">Password minimal 6 karakter</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="konfirmasi_password" class="form-label">Konfirmasi Password Baru</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="konfirmasi_password" name="konfirmasi_password" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePasswordKonfirmasi">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="profil.php" class="btn btn-outline-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle me-1"></i> Simpan Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Toggle visibility password
    document.getElementById('togglePasswordLama').addEventListener('click', function() {
        const passwordInput = document.getElementById('password_lama');
        const icon = this.querySelector('i');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            passwordInput.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    });
    
    document.getElementById('togglePasswordBaru').addEventListener('click', function() {
        const passwordInput = document.getElementById('password_baru');
        const icon = this.querySelector('i');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            passwordInput.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    });
    
    document.getElementById('togglePasswordKonfirmasi').addEventListener('click', function() {
        const passwordInput = document.getElementById('konfirmasi_password');
        const icon = this.querySelector('i');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            passwordInput.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>