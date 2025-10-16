<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

// Ambil data penyewaan yang menunggu konfirmasi
try {
    $stmt = $pdo->query("SELECT p.*, m.nama_motor, u.nama 
                        FROM penyewaan p 
                        JOIN motor m ON p.id_motor = m.id 
                        JOIN users u ON p.id_user = u.id 
                        WHERE p.status = 'menunggu_konfirmasi' 
                        ORDER BY p.tanggal_sewa DESC");
    $penyewaan_list = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = "Error: " . $e->getMessage();
    $penyewaan_list = [];
}

// Proses konfirmasi pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['konfirmasi'])) {
    $id_penyewaan = $_POST['id_penyewaan'];
    $status = $_POST['status']; // disetujui atau ditolak
    $keterangan = $_POST['keterangan'] ?? '';
    
    try {
        if ($status == 'disetujui') {
            // Update status penyewaan menjadi disewa
            $stmt = $pdo->prepare("UPDATE penyewaan SET status = 'disewa', keterangan = ? WHERE id = ?");
            $stmt->execute([$keterangan, $id_penyewaan]);
            
            // Update status motor menjadi disewa
            $stmt = $pdo->prepare("UPDATE motor SET status = 'disewa' WHERE id = (SELECT id_motor FROM penyewaan WHERE id = ?)");
            $stmt->execute([$id_penyewaan]);
            
            $_SESSION['success'] = "Pembayaran telah disetujui. Motor sekarang statusnya Disewa.";
        } else {
            // Update status penyewaan menjadi ditolak
            $stmt = $pdo->prepare("UPDATE penyewaan SET status = 'ditolak', keterangan = ? WHERE id = ?");
            $stmt->execute([$keterangan, $id_penyewaan]);
            
            $_SESSION['success'] = "Pembayaran telah ditolak.";
        }
        
        header("Location: konfirmasi_pembayaran.php");
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header("Location: konfirmasi_pembayaran.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pembayaran - MotorRental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container-fluid">
    <a class="navbar-brand d-flex align-items-center" href="index.php">
        <i class="bi bi-motorcycle me-2"></i> MotorRental - Admin
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" 
      aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link" href="index.php">
            <i class="bi bi-speedometer2 me-1"></i> Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="motor.php">
            <i class="bi bi-motorcycle me-1"></i> Data Motor
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="penyewaan.php">
            <i class="bi bi-calendar-check me-1"></i> Data Penyewaan
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="konfirmasi_pembayaran.php">
            <i class="bi bi-credit-card me-1"></i> Konfirmasi Pembayaran
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="konfirmasi_pengembalian.php">
            <i class="bi bi-arrow-return-left me-1"></i> Konfirmasi Pengembalian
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
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <i class="bi bi-check-circle me-2"></i> <?= $_SESSION['success'] ?>
            <?php unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h4><i class="bi bi-credit-card me-2"></i>Konfirmasi Pembayaran</h4>
        </div>
        <div class="card-body">
            <?php if (empty($penyewaan_list)): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>Tidak ada pembayaran yang menunggu konfirmasi.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Penyewa</th>
                                <th>Motor</th>
                                <th>Tanggal Sewa</th>
                                <th>Lama Sewa</th>
                                <th>Total Biaya</th>
                                <th>Metode Pembayaran</th>
                                <th>Bukti Pembayaran</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($penyewaan_list as $p): ?>
                            <tr>
                                <td><?= $p['id'] ?></td>
                                <td><?= htmlspecialchars($p['nama']) ?></td>
                                <td><?= htmlspecialchars($p['nama_motor']) ?></td>
                                <td><?= date('d/m/Y', strtotime($p['tanggal_sewa'])) ?></td>
                                <td><?= $p['lama_sewa'] ?> hari</td>
                                <td>Rp <?= number_format($p['total_biaya'], 0, ',', '.') ?></td>
                                <td><?= ucfirst($p['metode_pembayaran']) ?></td>
                                <td>
                                    <?php if (!empty($p['bukti_pembayaran'])): ?>
                                        <a href="../uploads/bukti_pembayaran/<?= $p['bukti_pembayaran'] ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye me-1"></i> Lihat
                                        </a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#konfirmasiModal<?= $p['id'] ?>">
                                        <i class="bi bi-check-circle me-1"></i> Konfirmasi
                                    </button>
                                </td>
                            </tr>
                            
                            <!-- Modal Konfirmasi -->
                            <div class="modal fade" id="konfirmasiModal<?= $p['id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Konfirmasi Pembayaran</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <form method="post">
                                            <div class="modal-body">
                                                <input type="hidden" name="id_penyewaan" value="<?= $p['id'] ?>">
                                                <div class="mb-3">
                                                    <label class="form-label">Status</label>
                                                    <select class="form-select" name="status" required>
                                                        <option value="">Pilih Status</option>
                                                        <option value="disetujui">Disetujui</option>
                                                        <option value="ditolak">Ditolak</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label for="keterangan<?= $p['id'] ?>" class="form-label">Keterangan</label>
                                                    <textarea class="form-control" id="keterangan<?= $p['id'] ?>" name="keterangan" rows="3"></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" name="konfirmasi" class="btn btn-primary">Simpan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>