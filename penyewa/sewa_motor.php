<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'penyewa') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

// Cek struktur tabel motor
try {
    $stmt = $pdo->query("DESCRIBE motor");
    $motor_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Cari kolom yang kemungkinan menyimpan nama motor
    $nama_motor_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'nama') !== false || strpos($column, 'motor') !== false) {
            $nama_motor_column = $column;
            break;
        }
    }
    
    // Jika tidak ditemukan, cari kolom string yang mungkin berisi nama
    if (empty($nama_motor_column)) {
        $stmt = $pdo->query("SHOW COLUMNS FROM motor WHERE Type LIKE '%varchar%' OR Type LIKE '%text%'");
        $string_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($string_columns)) {
            // Ambil kolom string pertama yang bukan id atau status
            foreach ($string_columns as $column) {
                if (!in_array($column, ['id', 'status', 'created_at', 'updated_at'])) {
                    $nama_motor_column = $column;
                    break;
                }
            }
        }
    }
    
    // Jika masih tidak ditemukan, gunakan kolom pertama setelah id
    if (empty($nama_motor_column) && count($motor_columns) > 1) {
        $nama_motor_column = $motor_columns[1]; // Asumsikan kolom kedua adalah nama
    }
    
    // Cari kolom merek/merk
    $merek_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'merek') !== false || strpos($column, 'merk') !== false) {
            $merek_column = $column;
            break;
        }
    }
    
    // Cari kolom tahun
    $tahun_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'tahun') !== false) {
            $tahun_column = $column;
            break;
        }
    }
    
    // Cari kolom plat nomor
    $plat_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'plat') !== false) {
            $plat_column = $column;
            break;
        }
    }
    
    // Cari kolom harga sewa
    $harga_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'harga') !== false || strpos($column, 'tarif') !== false) {
            $harga_column = $column;
            break;
        }
    }
    
    // Cari kolom foto
    $foto_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'foto') !== false || strpos($column, 'gambar') !== false || strpos($column, 'image') !== false || strpos($column, 'photo') !== false) {
            $foto_column = $column;
            break;
        }
    }
    
    // Cari kolom status
    $status_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'status') !== false) {
            $status_column = $column;
            break;
        }
    }
    
    // Jika tidak ditemukan, gunakan default
    if (empty($foto_column)) $foto_column = 'foto'; // Default, tapi akan dicek lagi nanti
    if (empty($merek_column)) $merek_column = 'merek';
    if (empty($tahun_column)) $tahun_column = 'tahun';
    if (empty($plat_column)) $plat_column = 'plat_nomor';
    if (empty($harga_column)) $harga_column = 'harga_sewa';
    if (empty($status_column)) $status_column = 'status';
    
    // Cari kolom status verifikasi
    $verification_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'verifikasi') !== false || strpos($column, 'verified') !== false || strpos($column, 'approve') !== false) {
            $verification_column = $column;
            break;
        }
    }
    
    // Cek apakah ada data motor sama sekali
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM motor");
    $total_motor = $stmt->fetch()['total'];
    
    if ($total_motor == 0) {
        $motor = [];
    } else {
        // Coba beberapa kemungkinan query untuk mendapatkan motor yang tersedia
        $query_options = [];
        
        // Opsi 1: Dengan verifikasi dan tidak ada penyewaan aktif/ditolak
        if (!empty($verification_column)) {
            $query_options[] = "
                SELECT m.* FROM motor m 
                LEFT JOIN penyewaan p ON m.id = p.motor_id AND p.status IN ('aktif', 'ditolak')
                WHERE m.$status_column = 'tersedia' AND m.$verification_column = 'verified' AND p.id IS NULL
                ORDER BY m.id DESC
            ";
        }
        
        // Opsi 2: Tanpa verifikasi tapi tidak ada penyewaan aktif/ditolak
        $query_options[] = "
            SELECT m.* FROM motor m 
            LEFT JOIN penyewaan p ON m.id = p.motor_id AND p.status IN ('aktif', 'ditolak')
            WHERE m.$status_column = 'tersedia' AND p.id IS NULL
            ORDER BY m.id DESC
        ";
        
        // Opsi 3: Status dengan huruf besar dan tidak ada penyewaan aktif/ditolak
        $query_options[] = "
            SELECT m.* FROM motor m 
            LEFT JOIN penyewaan p ON m.id = p.motor_id AND p.status IN ('aktif', 'ditolak')
            WHERE m.$status_column = 'Tersedia' AND p.id IS NULL
            ORDER BY m.id DESC
        ";
        
        // Opsi 4: Semua motor yang tersedia dan tidak ada penyewaan aktif/ditolak (sebagai fallback terakhir)
        $query_options[] = "
            SELECT m.* FROM motor m 
            LEFT JOIN penyewaan p ON m.id = p.motor_id AND p.status IN ('aktif', 'ditolak')
            WHERE p.id IS NULL
            ORDER BY m.id DESC LIMIT 10
        ";
        
        $motor = [];
        $used_query = "";
        
        foreach ($query_options as $query) {
            try {
                $stmt = $pdo->prepare($query);
                $stmt->execute();
                $result = $stmt->fetchAll();
                
                if (!empty($result)) {
                    $motor = $result;
                    $used_query = $query;
                    break;
                }
            } catch (PDOException $e) {
                // Lanjut ke query berikutnya
                continue;
            }
        }
    }
    
    // Cek struktur tabel penyewaan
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
        $user_column = 'user_id';
    }
    
    // Ambil data penyewaan user ini dengan pendekatan yang lebih aman
    $stmt = $pdo->prepare("SELECT * FROM penyewaan WHERE $user_column = ? ORDER BY tanggal_sewa DESC");
    $stmt->execute([$_SESSION['user']['id']]);
    $penyewaan_data = $stmt->fetchAll();
    
    // Siapkan array untuk menyimpan data lengkap
    $penyewaan = [];
    
    // Untuk setiap penyewaan, ambil data motor terpisah
    foreach ($penyewaan_data as $p) {
        $stmt = $pdo->prepare("SELECT * FROM motor WHERE id = ?");
        $stmt->execute([$p['motor_id']]);
        $motor_data = $stmt->fetch();
        
        // Gabungkan data
        $penyewaan_item = array_merge($p, $motor_data);
        $penyewaan[] = $penyewaan_item;
    }
    
    // Ambil ID motor dari parameter URL jika ada
    $selected_motor_id = isset($_GET['motor_id']) ? $_GET['motor_id'] : '';
    
} catch (PDOException $e) {
    // Jika ada error, tampilkan pesan error dan gunakan data kosong
    $error_message = $e->getMessage();
    $motor = [];
    $penyewaan = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sewa Motor - MotorRental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/motor.css">
    <link rel="stylesheet" href="../assets/css/sewa_motor.css">
    <style>
        /* Custom styles for modal */
        .modal-backdrop {
            background-color: rgba(0, 0, 0, 0.5);
        }
        
        .modal-content {
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }
        
        .modal-header {
            background-color: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
            border-radius: 10px 10px 0 0;
        }
        
        .modal-footer {
            background-color: #f8f9fa;
            border-top: 1px solid #dee2e6;
            border-radius: 0 0 10px 10px;
        }
        
        .payment-info {
            transition: all 0.3s ease;
        }
        
        .motor-img {
            height: 200px;
            object-fit: cover;
            width: 100%;
            border-radius: 8px 8px 0 0;
        }
        
        .motor-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .motor-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
        }
        
        .price-tag {
            font-weight: bold;
            color: #0d6efd;
        }
        
        .badge-verified {
            font-size: 0.75rem;
        }
        
        /* Custom styles for buttons */
        .btn-sewa {
            background-color: #0d6efd;
            border-color: #0d6efd;
            color: white;
            transition: all 0.3s ease;
        }
        
        .btn-sewa:hover {
            background-color: #0b5ed7;
            border-color: #0a58ca;
            color: white;
        }
        
        /* Modal overlay */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1050;
        }
        
        .modal-overlay.active {
            display: flex;
        }
        
        .modal-content-custom {
            background-color: white;
            border-radius: 10px;
            width: 90%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }
        
        .modal-header-custom {
            padding: 15px 20px;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-body-custom {
            padding: 20px;
        }
        
        .modal-footer-custom {
            padding: 15px 20px;
            border-top: 1px solid #dee2e6;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
        .btn-close-custom {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #6c757d;
        }
        
        .btn-close-custom:hover {
            color: #000;
        }
    </style>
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
          <a class="nav-link active" href="sewa_motor.php">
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
    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <strong>Error Database:</strong> <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['success']) && $_GET['success'] == 'sewa'): ?>
        <div class="alert alert-success">
            <i class="bi bi-check-circle me-2"></i>Penyewaan motor berhasil! Silakan lakukan pembayaran.
        </div>
    <?php endif; ?>
    
    <div class="card dashboard-card">
        <div class="card-header bg-white">
            <h4 class="section-title mb-0">
                <i class="bi bi-motorcycle me-2"></i> Sewa Motor
            </h4>
        </div>
        <div class="card-body">
            <?php if (empty($motor)): ?>
                <div class="alert alert-info text-center py-4">
                    <i class="bi bi-exclamation-circle fs-1"></i>
                    <p class="mt-2 mb-0">Tidak ada motor yang tersedia dan terverifikasi saat ini.</p>
                    <p class="text-muted small">Silakan hubungi admin untuk menambahkan motor atau memverifikasi motor yang ada.</p>
                    <a href="penyewa.php" class="btn btn-outline-primary mt-2">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                    </a>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($motor as $m): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card motor-card h-100">
                            <?php 
                            // Perbaikan: Cek apakah kolom foto ada di array motor
                            $foto_value = '';
                            if (in_array($foto_column, $motor_columns) && isset($m[$foto_column])) {
                                $foto_value = $m[$foto_column];
                            }
                            
                            // Cek beberapa kemungkinan path gambar
                            $image_paths = [
                                "../uploads/motor/" . $foto_value,
                                "../assets/images/motor/" . $foto_value,
                                "../images/motor/" . $foto_value
                            ];
                            
                            $image_found = false;
                            if (!empty($foto_value)) {
                                foreach ($image_paths as $path) {
                                    if (file_exists($path)) {
                                        echo '<img src="' . $path . '" class="card-img-top motor-img" alt="' . htmlspecialchars($m[$nama_motor_column] ?? 'Motor') . '">';
                                        $image_found = true;
                                        break;
                                    }
                                }
                            }
                            
                            if (!$image_found) {
                                echo '<img src="../assets/images/no-image.png" class="card-img-top motor-img" alt="No Image">';
                            }
                            ?>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?= htmlspecialchars($m[$nama_motor_column] ?? '-') ?></h5>
                                <p class="card-text">
                                    <small class="text-muted">Merek: <?= htmlspecialchars($m[$merek_column] ?? '-') ?></small><br>
                                    <small class="text-muted">Tahun: <?= $m[$tahun_column] ?? '-' ?></small><br>
                                    <small class="text-muted">Plat: <?= htmlspecialchars($m[$plat_column] ?? '-') ?></small>
                                </p>
                                <div class="mt-auto">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="price-tag">Rp <?= number_format($m[$harga_column] ?? 0, 0, ',', '.') ?>/hari</span>
                                        <span class="badge bg-success">Tersedia</span>
                                        <?php if (!empty($verification_column) && isset($m[$verification_column]) && $m[$verification_column] == 'verified'): ?>
                                            <span class="badge bg-info badge-verified">Terverifikasi</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-grid gap-2">
                                        <button type="button" class="btn btn-sewa" onclick="showSewaModal(<?= $m['id'] ?>, '<?= htmlspecialchars($m[$nama_motor_column] ?? '-') ?>', <?= $m[$harga_column] ?? 0 ?>)">
                                            <i class="bi bi-calendar-plus me-1"></i> Sewa Motor
                                        </button>
                                        <a href="detail_motor.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye me-1"></i> Lihat Detail
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Riwayat Penyewaan Terkini -->
    <div class="card dashboard-card mt-4">
        <div class="card-header bg-white">
            <h4 class="section-title mb-0">
                <i class="bi bi-clock-history me-2"></i> Riwayat Penyewaan Terkini
            </h4>
        </div>
        <div class="card-body p-0">
            <div class="table-container">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Motor</th>
                            <th>Tanggal Sewa</th>
                            <th>Lama Sewa</th>
                            <th>Total Biaya</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($penyewaan as $p): ?>
                        <tr>
                            <td><?= $p['id'] ?></td>
                            <td>
                                <?php 
                                // Coba beberapa kemungkinan kolom nama
                                $nama_motor = '';
                                if (isset($p[$nama_motor_column])) {
                                    $nama_motor = $p[$nama_motor_column];
                                } elseif (isset($p['nama_motor'])) {
                                    $nama_motor = $p['nama_motor'];
                                } elseif (isset($p['nama'])) {
                                    $nama_motor = $p['nama'];
                                } elseif (isset($p['merk']) || isset($p['merek'])) {
                                    $nama_motor = $p['merk'] ?? $p['merek'];
                                } else {
                                    $nama_motor = 'Motor #' . $p['motor_id'];
                                }
                                echo htmlspecialchars($nama_motor);
                                ?>
                            </td>
                            <td><?= date('d/m/Y', strtotime($p['tanggal_sewa'])) ?></td>
                            <td><?= $p['lama_sewa'] ?> hari</td>
                            <td>Rp <?= number_format($p['total_biaya'], 0, ',', '.') ?></td>
                            <td>
                                <span class="badge bg-<?= 
                                    $p['status'] == 'disetujui' ? 'success' : 
                                    ($p['status'] == 'ditolak' ? 'danger' : 'warning') 
                                ?>">
                                    <?= ucfirst($p['status']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($penyewaan)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                <i class="bi bi-exclamation-circle fs-1 text-muted"></i>
                                <p class="mt-2">Belum ada riwayat penyewaan</p>
                                <p class="text-muted small">Setelah menyewa motor, riwayat penyewaan akan muncul di sini.</p>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Custom Modal -->
<div id="sewaModalContainer"></div>

<script>
// Fungsi untuk toggle metode pembayaran
function togglePaymentMethod(motorId) {
    const metodePembayaran = document.getElementById('metode_pembayaran' + motorId).value;
    
    // Sembunyikan semua informasi pembayaran
    document.getElementById('rekening_info' + motorId).style.display = 'none';
    document.getElementById('cash_info' + motorId).style.display = 'none';
    document.getElementById('ewallet_info' + motorId).style.display = 'none';
    
    // Tampilkan informasi pembayaran yang sesuai
    if (metodePembayaran === 'transfer') {
        document.getElementById('rekening_info' + motorId).style.display = 'block';
    } else if (metodePembayaran === 'cash') {
        document.getElementById('cash_info' + motorId).style.display = 'block';
    } else if (metodePembayaran === 'ewallet') {
        document.getElementById('ewallet_info' + motorId).style.display = 'block';
    }
}

// Fungsi untuk menghitung total biaya
function calculateTotal(motorId) {
    const tanggalSewaInput = document.getElementById('tanggal_sewa' + motorId);
    const tanggalKembaliInput = document.getElementById('tanggal_kembali' + motorId);
    const totalBiayaInput = document.getElementById('total_biaya' + motorId);
    
    if (!tanggalSewaInput || !tanggalKembaliInput || !totalBiayaInput) {
        console.error('Elemen tidak ditemukan untuk motor ID: ' + motorId);
        return;
    }
    
    // Ambil tanggal sewa dan tanggal kembali
    const tanggalSewa = new Date(tanggalSewaInput.value);
    const tanggalKembali = new Date(tanggalKembaliInput.value);
    
    // Validasi tanggal
    if (isNaN(tanggalSewa.getTime()) || isNaN(tanggalKembali.getTime())) {
        totalBiayaInput.value = '';
        return;
    }
    
    // Pastikan tanggal kembali setelah tanggal sewa
    if (tanggalKembali <= tanggalSewa) {
        totalBiayaInput.value = '';
        alert('Tanggal kembali harus setelah tanggal sewa');
        return;
    }
    
    // Hitung selisih hari
    const diffTime = Math.abs(tanggalKembali - tanggalSewa);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    // Ambil harga sewa dari input hidden
    const hargaSewa = parseInt(document.querySelector(`#harga_sewa${motorId}`).value) || 0;
    
    // Hitung total biaya
    const total = hargaSewa * diffDays;
    
    // Format dan tampilkan total biaya
    totalBiayaInput.value = total.toLocaleString('id-ID');
    
    console.log(`Motor ID: ${motorId}, Harga: ${hargaSewa}, Lama: ${diffDays}, Total: ${total}`);
}

// Fungsi untuk menampilkan modal sewa
function showSewaModal(motorId, motorName, hargaSewa) {
    // Buat HTML untuk modal
    const modalHTML = `
        <div class="modal-overlay" id="sewaModal${motorId}">
            <div class="modal-content-custom">
                <div class="modal-header-custom">
                    <h5 class="modal-title">Form Penyewaan & Pembayaran</h5>
                    <button class="btn-close-custom" onclick="hideSewaModal(${motorId})">&times;</button>
                </div>
                <form method="post" action="proses_sewa.php" enctype="multipart/form-data">
                    <div class="modal-body-custom">
                        <input type="hidden" name="motor_id" value="${motorId}">
                        <input type="hidden" id="harga_sewa${motorId}" name="harga_sewa" value="${hargaSewa}">
                        <div class="mb-3">
                            <label class="form-label">Motor</label>
                            <input type="text" class="form-control" value="${motorName}" readonly>
                        </div>
                        <div class="mb-3">
                            <label for="tanggal_sewa${motorId}" class="form-label">Tanggal Sewa</label>
                            <input type="date" class="form-control" id="tanggal_sewa${motorId}" name="tanggal_sewa" required>
                        </div>
                        <div class="mb-3">
                            <label for="tanggal_kembali${motorId}" class="form-label">Tanggal Kembali</label>
                            <input type="date" class="form-control" id="tanggal_kembali${motorId}" name="tanggal_kembali" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Metode Pembayaran</label>
                            <select class="form-select" name="metode_pembayaran" id="metode_pembayaran${motorId}" required onchange="togglePaymentMethod('${motorId}')">
                                <option value="">Pilih Metode Pembayaran</option>
                                <option value="transfer">Transfer Bank</option>
                                <option value="cash">Cash (Tunai)</option>
                                <option value="ewallet">E-Wallet</option>
                            </select>
                        </div>
                        
                        <!-- Informasi Rekening (hanya muncul untuk transfer) -->
                        <div id="rekening_info${motorId}" class="mb-3 payment-info" style="display: none;">
                            <div class="alert alert-info">
                                <h6><i class="bi bi-info-circle me-2"></i>Informasi Rekening</h6>
                                <p class="mb-1"><strong>Bank:</strong> Bank Central Asia (BCA)</p>
                                <p class="mb-1"><strong>No. Rekening:</strong> 1234567890</p>
                                <p class="mb-0"><strong>Atas Nama:</strong> PT. Motor Rental Indonesia</p>
                            </div>
                            <div class="mb-3">
                                <label for="bukti_pembayaran${motorId}" class="form-label">Upload Bukti Transfer</label>
                                <input type="file" class="form-control" id="bukti_pembayaran${motorId}" name="bukti_pembayaran" accept="uploads/bukti_pembayaran*">
                                <small class="text-muted">Format: JPG, PNG, maksimal 2MB</small>
                            </div>
                        </div>
                        
                        <!-- Informasi Cash (hanya muncul untuk cash) -->
                        <div id="cash_info${motorId}" class="mb-3 payment-info" style="display: none;">
                            <div class="alert alert-warning">
                                <h6><i class="bi bi-exclamation-triangle me-2"></i>Pembayaran Cash</h6>
                                <p class="mb-0">Silakan lakukan pembayaran langsung di kantor kami pada jam kerja (Senin-Jumat, 09:00-17:00).</p>
                            </div>
                        </div>
                        
                        <!-- Informasi E-Wallet (hanya muncul untuk e-wallet) -->
                        <div id="ewallet_info${motorId}" class="mb-3 payment-info" style="display: none;">
                            <div class="alert alert-info">
                                <h6><i class="bi bi-info-circle me-2"></i>Informasi E-Wallet</h6>
                                <p class="mb-1"><strong>OVO:</strong> 0812-3456-7890</p>
                                <p class="mb-1"><strong>GoPay:</strong> 0812-3456-7890</p>
                                <p class="mb-1"><strong>DANA:</strong> 0812-3456-7890</p>
                                <p class="mb-0"><strong>Atas Nama:</strong> PT. Motor Rental Indonesia</p>
                            </div>
                            <div class="mb-3">
                                <label for="bukti_ewallet${motorId}" class="form-label">Upload Bukti Pembayaran</label>
                                <input type="file" class="form-control" id="bukti_ewallet${motorId}" name="bukti_ewallet" accept="image/*">
                                <small class="text-muted">Format: JPG, PNG, maksimal 2MB</small>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Total Biaya</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" class="form-control" id="total_biaya${motorId}" name="total_bayar" readonly>
                            </div>
                            <small class="text-muted">Total biaya akan dihitung otomatis berdasarkan lama sewa</small>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            <strong>Informasi:</strong> Setelah mengajukan penyewaan, Anda akan langsung diarahkan ke halaman riwayat sewa.
                        </div>
                    </div>
                    <div class="modal-footer-custom">
                        <button type="button" class="btn btn-secondary" onclick="hideSewaModal(${motorId})">Batal</button>
                        <button type="submit" name="sewa" class="btn btn-primary">Sewa & Bayar Sekarang</button>
                    </div>
                </form>
            </div>
        </div>
    `;
    
    // Tambahkan modal ke container
    document.getElementById('sewaModalContainer').innerHTML = modalHTML;
    
    // Tampilkan modal
    document.getElementById('sewaModal' + motorId).classList.add('active');
    
    // Set minimum date to today
    const tanggalSewa = document.getElementById('tanggal_sewa' + motorId);
    if (tanggalSewa) {
        const today = new Date().toISOString().split('T')[0];
        tanggalSewa.setAttribute('min', today);
        
        // Set default value to today
        if (!tanggalSewa.value) {
            tanggalSewa.value = today;
        }
        
        // Add event listener to calculate total when dates change
        tanggalSewa.addEventListener('change', () => calculateTotal(motorId));
    }
    
    const tanggalKembali = document.getElementById('tanggal_kembali' + motorId);
    if (tanggalKembali) {
        // Set minimum date to the selected tanggal_sewa
        const today = new Date().toISOString().split('T')[0];
        tanggalKembali.setAttribute('min', today);
        
        // Add event listener to calculate total when dates change
        tanggalKembali.addEventListener('change', () => calculateTotal(motorId));
        
        // Set default to tomorrow
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        const tomorrowStr = tomorrow.toISOString().split('T')[0];
        if (!tanggalKembali.value) {
            tanggalKembali.value = tomorrowStr;
        }
    }
    
    // Initial calculation
    calculateTotal(motorId);
}

// Fungsi untuk menyembunyikan modal sewa
function hideSewaModal(motorId) {
    const modal = document.getElementById('sewaModal' + motorId);
    if (modal) {
        modal.classList.remove('active');
        // Hapus modal setelah animasi selesai
        setTimeout(() => {
            modal.remove();
        }, 300);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Auto-open modal if id_motor parameter exists
    const urlParams = new URLSearchParams(window.location.search);
    const motorId = urlParams.get('motor_id');
    
    if (motorId) {
        // Cari data motor berdasarkan ID
        <?php foreach ($motor as $m): ?>
        if (motorId == <?= $m['id'] ?>) {
            // Small delay to ensure page is fully loaded
            setTimeout(() => {
                showSewaModal(<?= $m['id'] ?>, '<?= htmlspecialchars($m[$nama_motor_column] ?? '-') ?>', <?= $m[$harga_column] ?? 0 ?>);
            }, 500);
        }
        <?php endforeach; ?>
    }
});
</script>

<?php
// Debug: Tampilkan data motor di console
if (!empty($motor)) {
    echo "<script>";
    echo "console.log('Data motor: " . json_encode($motor) . "');";
    echo "</script>";
}
?>
</body>
</html>