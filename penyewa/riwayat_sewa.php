<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'penyewa') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

// Tampilkan pesan sukses jika ada
 $success_message = '';
if (isset($_GET['success']) && $_GET['success'] == 'sewa') {
    $success_message = 'Penyewaan motor berhasil! Silakan tunggu konfirmasi dari admin.';
}

$nama = $_SESSION['user']['nama'];
$id_user = $_SESSION['user']['id'];

// Ambil data riwayat penyewaan dengan pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

try {
    // Query untuk mendapatkan total data
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM penyewaan WHERE penyewa_id = ?");
    $countStmt->execute([$id_user]);
    $totalRecords = $countStmt->fetchColumn();
    $totalPages = ceil($totalRecords / $perPage);
    
    // Query untuk mendapatkan data dengan pagination
    // Menggunakan string interpolation untuk LIMIT karena PDO memiliki masalah dengan parameter LIMIT
    $sql = "
        SELECT p.*, m.merk, m.tipe_cc, m.no_plat, m.photo, 
               t.id as transaksi_id, t.status as status_transaksi, t.total_bayar,
               tr.tarif_per_hari
        FROM penyewaan p
        JOIN motor m ON p.motor_id = m.id
        LEFT JOIN transaksi t ON p.id = t.penyewaan_id
        LEFT JOIN tarif tr ON m.tipe_cc = tr.cc
        WHERE p.penyewa_id = ? 
        ORDER BY p.tanggal_sewa DESC
        LIMIT " . (int)$offset . ", " . (int)$perPage;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_user]);
    $riwayat = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Error: " . $e->getMessage();
    $riwayat = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Sewa - MotorRental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/riwayat_sewa.css">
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
    <div class="card dashboard-card p-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
            <div class="mb-3 mb-md-0">
                <h1 class="welcome-text mb-1">Riwayat Sewa</h1>
                <p class="text-muted">Daftar penyewaan motor yang telah Anda lakukan</p>
            </div>
            <a href="sewa_motor.php" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i> Sewa Motor Baru
            </a>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i>
                Penyewaan motor berhasil! Silakan lakukan pembayaran.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i>
                <?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['success']); endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['error']); endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($riwayat)): ?>
            <div class="table-container">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Motor</th>
                            <th>Tanggal Sewa</th>
                            <th>Tanggal Kembali</th>
                            <th>Lama Sewa</th>
                            <th>Total Bayar</th>
                            <th>Status Sewa</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($riwayat as $r): ?>
                            <?php
                            // Hitung lama sewa
                            $tanggal_sewa = new DateTime($r['tanggal_sewa']);
                            $tanggal_kembali = new DateTime($r['tanggal_kembali']);
                            $lama_sewa = $tanggal_sewa->diff($tanggal_kembali)->days;
                            
                            // Hitung total bayar - gunakan nilai dari database jika ada
                            $total_bayar = !empty($r['total_bayar']) ? $r['total_bayar'] : ($lama_sewa * $r['tarif_per_hari']);
                            
                            // Tentukan kelas badge untuk status sewa
                            $status_sewa_class = 'secondary';
                            if ($r['status'] == 'aktif') {
                                $status_sewa_class = 'success';
                            } elseif ($r['status'] == 'selesai') {
                                $status_sewa_class = 'primary';
                            } elseif ($r['status'] == 'dibatalkan') {
                                $status_sewa_class = 'danger';
                            }
                            
                            // Tentukan kelas badge untuk status transaksi
                            $status_transaksi_class = 'secondary';
                            $status_transaksi_text = 'Belum ada transaksi';
                            if (!empty($r['transaksi_id'])) {
                                $status_transaksi_text = $r['status_transaksi'];
                                if ($r['status_transaksi'] == 'Berhasil') {
                                    $status_transaksi_class = 'success';
                                } elseif ($r['status_transaksi'] == 'Menunggu Pembayaran') {
                                    $status_transaksi_class = 'warning';
                                } elseif ($r['status_transaksi'] == 'Menunggu Verifikasi') {
                                    $status_transaksi_class = 'info';
                                } elseif ($r['status_transaksi'] == 'Ditolak') {
                                    $status_transaksi_class = 'danger';
                                }
                            }
                            ?>
                        <tr>
                            <td><?= str_pad($r['id'], 5, '0', STR_PAD_LEFT) ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <?php if(!empty($r['photo'])): ?>
                                        <img src="../uploads/motor/<?= htmlspecialchars($r['photo']) ?>" alt="Motor" class="motor-img me-2">
                                    <?php else: ?>
                                        <div class="bg-light rounded d-flex align-items-center justify-content-center motor-img me-2">
                                            <i class="bi bi-image text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <strong><?= htmlspecialchars($r['merk']) ?></strong>
                                        <div class="small text-muted"><?= htmlspecialchars($r['tipe_cc']) ?> cc - <?= htmlspecialchars($r['no_plat']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?= date('d/m/Y', strtotime($r['tanggal_sewa'])) ?></td>
                            <td><?= date('d/m/Y', strtotime($r['tanggal_kembali'])) ?></td>
                            <td><?= $lama_sewa ?> hari</td>
                            <td>Rp <?= number_format($total_bayar, 0, ',', '.') ?></td>
                            <td>
                                <span class="badge bg-<?= $status_sewa_class ?>">
                                    <?= ucfirst(htmlspecialchars($r['status'])) ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="loadDetailSewa(<?= $r['id'] ?>)">
                                        <i class="bi bi-eye"></i> Detail
                                    </button>
                                    
                                    <?php if ($r['status'] == 'aktif'): ?>
                                        <a href="pengembalian.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-success">
                                            <i class="bi bi-arrow-return-left"></i> Kembalikan
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($r['transaksi_id']) && $r['status_transaksi'] == 'Menunggu Pembayaran'): ?>
                                        <a href="transaksi.php?id=<?= $r['transaksi_id'] ?>" class="btn btn-sm btn-outline-info">
                                            <i class="bi bi-credit-card"></i> Bayar
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page - 1 ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                    </li>
                    <?php endfor; ?>
                    
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page + 1 ?>" aria-label="Next">
                            <span aria-hidden="true">&raquo;</span>
                        </a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox text-muted" style="font-size: 4rem;"></i>
                <h4 class="mt-3">Belum ada riwayat sewa</h4>
                <p class="text-muted">Anda belum pernah menyewa motor</p>
                <a href="sewa_motor.php" class="btn btn-primary mt-2">
                    <i class="bi bi-motorcycle me-2"></i> Sewa Motor Sekarang
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Detail Sewa -->
<div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailModalLabel">Detail Penyewaan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="modalBodyContent">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2">Memuat data...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    // Load detail sewa into modal
    function loadDetailSewa(id) {
        const modalBody = document.getElementById('modalBodyContent');
        // Show loading spinner
        modalBody.innerHTML = `
            <div class="text-center py-4">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2">Memuat data...</p>
            </div>
        `;
        
        // Show modal first
        const modal = new bootstrap.Modal(document.getElementById('detailModal'));
        modal.show();
        
        // Then load content
        fetch(`detail_sewa.php?id=${id}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .then(html => {
                modalBody.innerHTML = html;
            })
            .catch(error => {
                console.error('Error:', error);
                modalBody.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        Gagal memuat data. Silakan coba lagi.
                    </div>
                `;
            });
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>