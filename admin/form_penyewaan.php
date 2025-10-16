<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

// Cek dan tambahkan kolom durasi jika belum ada
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM penyewaan LIKE 'durasi'");
    if ($stmt->rowCount() == 0) {
        // Kolom durasi belum ada, tambahkan
        $pdo->exec("ALTER TABLE penyewaan ADD COLUMN durasi INT NOT NULL DEFAULT 0");
        $_SESSION['success'] = "Kolom durasi berhasil ditambahkan ke tabel penyewaan!";
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Gagal menambahkan kolom durasi: " . $e->getMessage();
}

// Ambil data untuk form
 $edit = false;
 $penyewaan = [];

// Cek apakah ini mode edit
if (isset($_GET['id'])) {
    $edit = true;
    try {
        $stmt = $pdo->prepare("SELECT * FROM penyewaan WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $penyewaan = $stmt->fetch();
        
        if (!$penyewaan) {
            $_SESSION['error'] = "Data penyewaan tidak ditemukan!";
            header("Location: penyewaan.php");
            exit;
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header("Location: penyewaan.php");
        exit;
    }
}

// Ambil data user untuk dropdown
try {
    $stmt = $pdo->query("SELECT id, nama FROM users WHERE role = 'penyewa' ORDER BY nama");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $users = [];
}

// Ambil data motor untuk dropdown
try {
    $stmt = $pdo->query("SELECT * FROM motor ORDER BY merk");
    $motors = $stmt->fetchAll();
} catch (PDOException $e) {
    $motors = [];
    $error_message = "Error mengambil data motor: " . $e->getMessage();
}

// Proses form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Gunakan penyewa_id sesuai dengan foreign key constraint
        $penyewa_id = $_POST['id_user'];
        $motor_id = $_POST['id_motor'];
        $tanggal_sewa = $_POST['tanggal_sewa'];
        $tanggal_kembali = $_POST['tanggal_kembali'];
        $durasi = $_POST['durasi']; // Tambahkan durasi dalam jam
        $status = $_POST['status'];
        
        // Hitung lama sewa
        $datetime1 = new DateTime($tanggal_sewa);
        $datetime2 = new DateTime($tanggal_kembali);
        $interval = $datetime1->diff($datetime2);
        $lama_sewa = $interval->days;
        
        // Ambil harga motor
        $stmt = $pdo->prepare("SELECT harga_sewa FROM motor WHERE id = ?");
        $stmt->execute([$motor_id]);
        $motor = $stmt->fetch();
        $harga_per_hari = $motor['harga_sewa'];
        
        // Hitung harga per jam (asumsi 1 hari = 24 jam)
        $harga_per_jam = $harga_per_hari / 24;
        
        // Hitung total biaya berdasarkan durasi jam
        $total_biaya = $durasi * $harga_per_jam;
        
        if ($edit) {
            // Update data - gunakan penyewa_id
            $stmt = $pdo->prepare("
                UPDATE penyewaan 
                SET penyewa_id = ?, motor_id = ?, tanggal_sewa = ?, tanggal_kembali = ?, 
                    lama_sewa = ?, durasi = ?, total_biaya = ?, status = ? 
                WHERE id = ?
            ");
            $stmt->execute([$penyewa_id, $motor_id, $tanggal_sewa, $tanggal_kembali, $lama_sewa, $durasi, $total_biaya, $status, $_GET['id']]);
            $_SESSION['success'] = "Data penyewaan berhasil diperbarui!";
        } else {
            // Insert data baru - gunakan penyewa_id
            $stmt = $pdo->prepare("
                INSERT INTO penyewaan (penyewa_id, motor_id, tanggal_sewa, tanggal_kembali, lama_sewa, durasi, total_biaya, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$penyewa_id, $motor_id, $tanggal_sewa, $tanggal_kembali, $lama_sewa, $durasi, $total_biaya, $status]);
            $_SESSION['success'] = "Data penyewaan berhasil ditambahkan!";
        }
        
        header("Location: penyewaan.php");
        exit;
    } catch (PDOException $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $edit ? 'Edit' : 'Tambah' ?> Penyewaan - MotorRental Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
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
          <a class="nav-link active" href="penyewaan.php">
            <i class="bi bi-calendar-check me-1"></i> Data Penyewaan
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="pembayaran.php">
            <i class="bi bi-credit-card me-1"></i> Data Pembayaran
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="laporan.php">
            <i class="bi bi-file-earmark-text me-1"></i> Laporan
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
    <div class="card dashboard-card">
        <div class="card-header bg-white">
            <h4 class="section-title mb-0">
                <i class="bi bi-<?= $edit ? 'pencil' : 'plus-circle' ?> me-2"></i> 
                <?= $edit ? 'Edit' : 'Tambah' ?> Penyewaan
            </h4>
        </div>
        <div class="card-body">
            <?php if (isset($error_message)): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?= htmlspecialchars($error_message) ?>
            </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle me-2"></i>
                <?= htmlspecialchars($_SESSION['success']) ?>
                <?php unset($_SESSION['success']); ?>
            </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?= htmlspecialchars($_SESSION['error']) ?>
                <?php unset($_SESSION['error']); ?>
            </div>
            <?php endif; ?>
            
            <?php if (empty($motors)): ?>
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle me-2"></i>
                Tidak ada data motor tersedia. Silakan tambahkan data motor terlebih dahulu.
                <a href="motor.php" class="btn btn-sm btn-warning ms-2">Tambah Motor</a>
            </div>
            <?php endif; ?>
            
            <form method="post" action="" id="formPenyewaan">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="id_user" class="form-label">Penyewa</label>
                        <select class="form-select" id="id_user" name="id_user" required>
                            <option value="">-- Pilih Penyewa --</option>
                            <?php foreach ($users as $user): ?>
                            <option value="<?= $user['id'] ?>" <?= $edit && $penyewaan['penyewa_id'] == $user['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($user['nama']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="id_motor" class="form-label">Motor</label>
                        <select class="form-select" id="id_motor" name="id_motor" required>
                            <option value="">-- Pilih Motor --</option>
                            <?php if (!empty($motors)): ?>
                                <?php foreach ($motors as $motor): ?>
                                <option value="<?= $motor['id'] ?>" 
                                        data-tarif="<?= $motor['harga_sewa'] ?? 0 ?>"
                                        <?= $edit && $penyewaan['motor_id'] == $motor['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($motor['merk']) ?> (<?= htmlspecialchars($motor['tipe_cc'] ?? '') ?>cc) - <?= htmlspecialchars($motor['no_plat']) ?>
                                </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="" disabled>Tidak ada motor tersedia</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="tanggal_sewa" class="form-label">Tanggal Sewa</label>
                        <input type="date" class="form-control" id="tanggal_sewa" name="tanggal_sewa" 
                               value="<?= $edit ? $penyewaan['tanggal_sewa'] : '' ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="tanggal_kembali" class="form-label">Tanggal Kembali</label>
                        <input type="date" class="form-control" id="tanggal_kembali" name="tanggal_kembali" 
                               value="<?= $edit ? $penyewaan['tanggal_kembali'] : '' ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="durasi" class="form-label">Durasi Sewa (jam)</label>
                        <input type="number" class="form-control" id="durasi" name="durasi" min="1" step="1" required
                               value="<?= $edit ? ($penyewaan['durasi'] ?? '') : '' ?>">
                        <div class="form-text">Masukkan durasi sewa dalam jam (contoh: 24 untuk 1 hari)</div>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="lama_sewa" class="form-label">Lama Sewa (hari)</label>
                        <input type="number" class="form-control" id="lama_sewa" name="lama_sewa" readonly
                               value="<?= $edit ? $penyewaan['lama_sewa'] : '' ?>">
                    </div>
                    
                    <div class="col-md-12 mb-3">
                        <label for="total_biaya" class="form-label">Total Biaya</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" class="form-control" id="total_biaya" name="total_biaya" readonly
                                   value="<?= $edit ? number_format($penyewaan['total_biaya'], 0, ',', '.') : '' ?>">
                        </div>
                    </div>
                    
                    <div class="col-md-12 mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="">-- Pilih Status --</option>
                            <option value="pending" <?= $edit && $penyewaan['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="disetujui" <?= $edit && $penyewaan['status'] == 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                            <option value="ditolak" <?= $edit && $penyewaan['status'] == 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                            <option value="selesai" <?= $edit && $penyewaan['status'] == 'selesai' ? 'selected' : '' ?>>Selesai</option>
                        </select>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between">
                    <a href="penyewaan.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-primary" <?= empty($motors) ? 'disabled' : '' ?>>
                        <i class="bi bi-save me-1"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Set minimum date untuk tanggal sewa dan kembali
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('tanggal_sewa').setAttribute('min', today);
    document.getElementById('tanggal_kembali').setAttribute('min', today);
    
    // Simpan data motor dalam objek JavaScript
    const motorsData = <?= json_encode($motors) ?>;
    
    // Fungsi untuk menghitung lama sewa dan total biaya
    function hitungBiaya() {
        // Ambil nilai dari form
        const motorSelect = document.getElementById('id_motor');
        const motorId = motorSelect.value;
        const tanggalSewa = document.getElementById('tanggal_sewa').value;
        const tanggalKembali = document.getElementById('tanggal_kembali').value;
        const durasi = document.getElementById('durasi').value;
        
        // Reset nilai jika ada yang kosong
        if (!motorId || !tanggalSewa || !tanggalKembali || !durasi) {
            document.getElementById('lama_sewa').value = '';
            document.getElementById('total_biaya').value = '';
            return;
        }
        
        // Validasi tanggal
        const dateSewa = new Date(tanggalSewa);
        const dateKembali = new Date(tanggalKembali);
        
        // Pastikan tanggal kembali tidak lebih awal dari tanggal sewa
        if (dateKembali < dateSewa) {
            alert('Tanggal kembali tidak boleh lebih awal dari tanggal sewa!');
            document.getElementById('tanggal_kembali').value = '';
            document.getElementById('lama_sewa').value = '';
            document.getElementById('total_biaya').value = '';
            return;
        }
        
        // Hitung selisih hari (termasuk hari terakhir)
        const diffTime = Math.abs(dateKembali - dateSewa);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1; // +1 karena hari pertama juga dihitung
        
        // Update lama sewa dalam hari
        document.getElementById('lama_sewa').value = diffDays;
        
        // Ambil tarif motor dari data motors
        let tarifPerHari = 0;
        for (const motor of motorsData) {
            if (motor.id == motorId) {
                tarifPerHari = parseInt(motor.harga_sewa) || 0;
                break;
            }
        }
        
        // Hitung harga per jam
        const tarifPerJam = tarifPerHari / 24;
        
        // Hitung total biaya berdasarkan durasi jam
        const totalBiaya = durasi * tarifPerJam;
        
        // Update form
        document.getElementById('total_biaya').value = totalBiaya.toLocaleString('id-ID');
    }
    
    // Fungsi untuk menghitung durasi otomatis berdasarkan tanggal
    function hitungDurasiOtomatis() {
        const tanggalSewa = document.getElementById('tanggal_sewa').value;
        const tanggalKembali = document.getElementById('tanggal_kembali').value;
        
        if (!tanggalSewa || !tanggalKembali) {
            return;
        }
        
        // Validasi tanggal
        const dateSewa = new Date(tanggalSewa);
        const dateKembali = new Date(tanggalKembali);
        
        if (dateKembali < dateSewa) {
            return;
        }
        
        // Hitung selisih jam
        const diffTime = Math.abs(dateKembali - dateSewa);
        const diffHours = Math.ceil(diffTime / (1000 * 60 * 60));
        
        // Update durasi
        document.getElementById('durasi').value = diffHours;
        
        // Hitung total biaya
        hitungBiaya();
    }
    
    // Tambahkan event listener untuk setiap perubahan
    const motorSelect = document.getElementById('id_motor');
    const tanggalSewaInput = document.getElementById('tanggal_sewa');
    const tanggalKembaliInput = document.getElementById('tanggal_kembali');
    const durasiInput = document.getElementById('durasi');
    
    motorSelect.addEventListener('change', hitungBiaya);
    
    tanggalSewaInput.addEventListener('change', function() {
        // Update min date untuk tanggal kembali
        document.getElementById('tanggal_kembali').setAttribute('min', this.value);
        hitungDurasiOtomatis();
    });
    
    tanggalKembaliInput.addEventListener('change', hitungDurasiOtomatis);
    
    durasiInput.addEventListener('input', hitungBiaya);
    
    // Trigger perhitungan saat mode edit
    <?php if ($edit && !empty($penyewaan)): ?>
    // Tunggu sebentar untuk memastikan semua elemen sudah dimuat
    setTimeout(hitungBiaya, 100);
    <?php endif; ?>
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>