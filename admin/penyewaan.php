<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

// Fungsi untuk mendeteksi nama kolom
function detectColumnName($pdo, $table, $possibleNames) {
    try {
        $stmt = $pdo->query("DESCRIBE $table");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($possibleNames as $name) {
            if (in_array($name, $columns)) {
                return $name;
            }
        }
        
        // Coba dengan foreign key
        try {
            $stmt = $pdo->query("
                SELECT COLUMN_NAME 
                FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
                WHERE TABLE_NAME = '$table'
                AND REFERENCED_TABLE_NAME = 'users'
            ");
            $result = $stmt->fetch();
            if ($result) {
                return $result['COLUMN_NAME'];
            }
        } catch (PDOException $e) {
            // Abaikan error
        }
        
        return null;
    } catch (PDOException $e) {
        return null;
    }
}

// Deteksi nama kolom di tabel penyewaan
 $user_column = detectColumnName($pdo, 'penyewaan', ['id_user', 'user_id', 'customer_id', 'pelanggan_id', 'id_customer']);
if (!$user_column) $user_column = 'user_id'; // Default berdasarkan informasi sebelumnya

 $motor_column = detectColumnName($pdo, 'penyewaan', ['motor_id', 'motor_id', 'kendaraan_id']);
if (!$motor_column) $motor_column = 'motor_id'; // Default berdasarkan informasi sebelumnya

// Deteksi kolom yang tersedia di tabel motor
try {
    $stmt = $pdo->query("DESCRIBE motor");
    $motor_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Cari kolom yang mungkin untuk nomor polisi
    $plat_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'plat') !== false || strpos($column, 'polisi') !== false || strpos($column, 'nopol') !== false) {
            $plat_column = $column;
            break;
        }
    }
    
    // Jika tidak ditemukan, cek kolom lain yang mungkin relevan
    if (empty($plat_column)) {
        $possible_plat_columns = ['no_plat', 'plat_nomor', 'nomor_plat', 'license_plate'];
        foreach ($possible_plat_columns as $col) {
            if (in_array($col, $motor_columns)) {
                $plat_column = $col;
                break;
            }
        }
    }
    
    // Debug info
    $debug_info = "Kolom yang terdeteksi:<br>";
    $debug_info .= "User: $user_column<br>";
    $debug_info .= "Motor: $motor_column<br>";
    $debug_info .= "Plat: $plat_column<br>";
    $debug_info .= "Kolom motor: " . implode(', ', $motor_columns);
    
} catch (PDOException $e) {
    $plat_column = '';
    $debug_info = "Error mendeteksi kolom motor: " . $e->getMessage();
}

// Ambil data penyewaan dengan join
try {
    // Buat query dinamis berdasarkan kolom yang tersedia
    $motor_fields = ['m.merk', 'm.tipe_cc'];
    if (!empty($plat_column)) {
        $motor_fields[] = "m.$plat_column as no_polisi";
    }
    
    $query = "
        SELECT p.*, u.nama as nama_user, u.id as user_id, " . implode(', ', $motor_fields) . ", m.id as motor_id
        FROM penyewaan p
        JOIN users u ON p.$user_column = u.id
        JOIN motor m ON p.$motor_column = m.id
        ORDER BY p.tanggal_sewa DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $penyewaans = $stmt->fetchAll();
} catch (PDOException $e) {
    // Jika gagal, coba query alternatif untuk debugging
    try {
        $stmt = $pdo->query("DESCRIBE motor");
        $motor_desc = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $error_message = "Error: " . $e->getMessage() . "<br><br>";
        $error_message .= $debug_info . "<br><br>";
        $error_message .= "Query yang gagal: " . htmlspecialchars($query) . "<br><br>";
        $error_message .= "Struktur tabel motor:<br>";
        foreach ($motor_desc as $col) {
            $error_message .= "- " . $col['Field'] . " (" . $col['Type'] . ")<br>";
        }
        $penyewaans = [];
    } catch (PDOException $e2) {
        $error_message = "Error: " . $e->getMessage() . "<br>" . $debug_info;
        $penyewaans = [];
    }
}

// Ambil data motor untuk dropdown
try {
    $query = "SELECT id, merk, tipe_cc FROM motor WHERE status_verifikasi = 'approved' ORDER BY merk";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $motor_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $motor_list = [];
}

// Ambil data user untuk dropdown
try {
    $query = "SELECT id, nama FROM users WHERE role = 'user' ORDER BY nama";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $user_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $user_list = [];
}

// Proses AJAX untuk get data penyewaan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax_action']) && $_POST['ajax_action'] == 'get_data') {
    header('Content-Type: application/json');
    
    try {
        $penyewaan_id = $_POST['penyewaan_id'];
        
        // Ambil data penyewaan berdasarkan ID
        $query = "SELECT p.*, u.nama as nama_user, u.id as user_id, m.id as motor_id FROM penyewaan p
                  JOIN users u ON p.$user_column = u.id
                  JOIN motor m ON p.$motor_column = m.id
                  WHERE p.id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$penyewaan_id]);
        $penyewaan = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($penyewaan) {
            echo json_encode([
                'status' => 'success',
                'data' => $penyewaan
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Data penyewaan tidak ditemukan'
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Error: ' . $e->getMessage()
        ]);
    }
    exit;
}

// Proses AJAX untuk approve/reject
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax_action']) && $_POST['ajax_action'] == 'approve_reject') {
    header('Content-Type: application/json');
    
    try {
        $penyewaan_id = $_POST['penyewaan_id'];
        $status = $_POST['status'];
        $keterangan = $_POST['keterangan'] ?? '';
        
        // Update status penyewaan
        $query = "UPDATE penyewaan SET status = ?, keterangan = ? WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$status, $keterangan, $penyewaan_id]);
        
        echo json_encode([
            'status' => 'success',
            'message' => "Penyewaan berhasil " . ($status == 'disetujui' ? 'disetujui' : 'ditolak')
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Error: ' . $e->getMessage()
        ]);
    }
    exit;
}

// Proses AJAX untuk edit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax_action']) && $_POST['ajax_action'] == 'edit') {
    header('Content-Type: application/json');
    
    try {
        $penyewaan_id = $_POST['penyewaan_id'];
        $motor_id = $_POST['motor_id'];
        $penyewa_id = $_POST['penyewa_id'];
        $tanggal_sewa = $_POST['tanggal_sewa'];
        $tanggal_kembali = $_POST['tanggal_kembali'];
        $lama_sewa = $_POST['lama_sewa'];
        $total_biaya = $_POST['total_biaya'];
        $status = $_POST['status'];
        $keterangan = $_POST['keterangan'];
        
        // Update data penyewaan dengan menggunakan nama kolom yang sudah dideteksi
        $query = "UPDATE penyewaan SET 
                  $motor_column = ?, 
                  $user_column = ?, 
                  tanggal_sewa = ?, 
                  tanggal_kembali = ?, 
                  lama_sewa = ?, 
                  total_biaya = ?, 
                  status = ?, 
                  keterangan = ? 
                  WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            $motor_id, 
            $penyewa_id, 
            $tanggal_sewa, 
            $tanggal_kembali, 
            $lama_sewa, 
            $total_biaya, 
            $status, 
            $keterangan, 
            $penyewaan_id
        ]);
        
        echo json_encode([
            'status' => 'success',
            'message' => 'Data penyewaan berhasil diperbarui'
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Error: ' . $e->getMessage()
        ]);
    }
    exit;
}

// Proses AJAX untuk hapus
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax_action']) && $_POST['ajax_action'] == 'delete') {
    header('Content-Type: application/json');
    
    try {
        $penyewaan_id = $_POST['penyewaan_id'];
        
        // Hapus dulu transaksi yang terkait (jika ada)
        $stmt = $pdo->prepare("DELETE FROM transaksi WHERE penyewaan_id = ?");
        $stmt->execute([$penyewaan_id]);
        
        // Hapus penyewaan
        $stmt = $pdo->prepare("DELETE FROM penyewaan WHERE id = ?");
        $stmt->execute([$penyewaan_id]);
        
        echo json_encode([
            'status' => 'success',
            'message' => 'Data penyewaan berhasil dihapus'
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Error: ' . $e->getMessage()
        ]);
    }
    exit;
}

// Proses AJAX untuk get data motor dan user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax_action']) && $_POST['ajax_action'] == 'get_motor_user') {
    header('Content-Type: application/json');
    
    try {
        // Ambil data motor
        $query = "SELECT id, merk, tipe_cc FROM motor WHERE status_verifikasi = 'approved' ORDER BY merk";
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        $motor_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Ambil data user
        $query = "SELECT id, nama FROM users WHERE role = 'user' ORDER BY nama";
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        $user_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'status' => 'success',
            'motor_list' => $motor_list,
            'user_list' => $user_list
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Error: ' . $e->getMessage()
        ]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Penyewaan - MotorRental Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .status-badge {
            font-size: 0.85rem;
            padding: 0.4em 0.8em;
        }
        
        .filter-section {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .table-container {
            border-radius: 8px;
            overflow: hidden;
        }
        
        .btn-action {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        
        .motor-info {
            line-height: 1.4;
        }
        
        .avatar-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-color: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
        }
        
        .dashboard-card {
            border: none;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        
        .section-title {
            color: #343a40;
            font-weight: 600;
        }
        
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1050;
        }
    </style>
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
          <a class="nav-link" href="pembayaran.php">
            <i class="bi bi-credit-card me-1"></i> Data Pembayaran
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="tarif.php">
            <i class="bi bi-cash me-1"></i> Tarif Rental
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="penyewaan.php">
            <i class="bi bi-calendar-check me-1"></i> Data Penyewaan
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="transaksi.php">
            <i class="bi bi-credit-card me-1"></i> Transaksi
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="laporan.php">
            <i class="bi bi-file-earmark-text me-1"></i> Laporan Penyewaan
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
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="section-title mb-0">
            <i class="bi bi-calendar-check me-2"></i> Data Penyewaan
        </h4>
        <a href="form_penyewaan.php" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Tambah Penyewaan
        </a>
    </div>
    
    <!-- Toast Container untuk notifikasi -->
    <div class="toast-container"></div>
    
    <div class="card dashboard-card">
        <div class="card-body p-0">
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger m-3">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <?= $error_message ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success m-3">
                    <i class="bi bi-check-circle me-2"></i>
                    <?= htmlspecialchars($_SESSION['success']) ?>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger m-3">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <?= htmlspecialchars($_SESSION['error']) ?>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
            
            <?php if (count($penyewaans) > 0): ?>
                <!-- Filter Status -->
                <div class="filter-section m-3">
                    <div class="d-flex align-items-center">
                        <span class="me-3 fw-bold">Filter Status:</span>
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-outline-primary active filter-btn" data-status="all">
                                <i class="bi bi-list-ul me-1"></i> Semua
                            </button>
                            <button type="button" class="btn btn-outline-warning filter-btn" data-status="menunggu">
                                <i class="bi bi-hourglass-split me-1"></i> Menunggu
                            </button>
                            <button type="button" class="btn btn-outline-success filter-btn" data-status="disetujui">
                                <i class="bi bi-check-circle me-1"></i> Disetujui
                            </button>
                            <button type="button" class="btn btn-outline-danger filter-btn" data-status="ditolak">
                                <i class="bi bi-x-circle me-1"></i> Ditolak
                            </button>
                            <button type="button" class="btn btn-outline-info filter-btn" data-status="selesai">
                                <i class="bi bi-check2-all me-1"></i> Selesai
                            </button>
                            <button type="button" class="btn btn-outline-secondary filter-btn" data-status="dibatalkan">
                                <i class="bi bi-slash-circle me-1"></i> Dibatalkan
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="table-container">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Penyewa</th>
                                <th>Motor</th>
                                <th>Periode Sewa</th>
                                <th>Lama Sewa</th>
                                <th>Total Biaya</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($penyewaans as $p): ?>
                            <tr class="penyewaan-row" data-status="<?= $p['status'] ?>" data-id="<?= $p['id'] ?>">
                                <td><?= $p['id'] ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-circle me-2">
                                            <i class="bi bi-person-fill"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold"><?= htmlspecialchars($p['nama_user']) ?></div>
                                            <input type="hidden" class="user-id" value="<?= $p['user_id'] ?>">
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="motor-info">
                                        <div class="fw-bold"><?= htmlspecialchars($p['merk']) ?> <?= $p['tipe_cc'] ?>cc</div>
                                        <?php if (!empty($plat_column) && !empty($p['no_polisi'])): ?>
                                            <small class="text-muted"><?= htmlspecialchars($p['no_polisi']) ?></small>
                                        <?php endif; ?>
                                        <input type="hidden" class="motor-id" value="<?= $p['motor_id'] ?>">
                                    </div>
                                </td>
                                <td>
                                    <small><?= date('d/m/Y', strtotime($p['tanggal_sewa'])) ?></small>
                                    <div class="text-muted">s/d</div>
                                    <small><?= date('d/m/Y', strtotime($p['tanggal_kembali'])) ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark"><?= $p['lama_sewa'] ?> hari</span>
                                </td>
                                <td>
                                    <div class="fw-bold text-primary">Rp <?= number_format($p['total_biaya'], 0, ',', '.') ?></div>
                                </td>
                                <td>
                                    <?php
                                    $status_class = 'secondary';
                                    $status_icon = 'bi-clock';
                                    if ($p['status'] == 'disetujui') {
                                        $status_class = 'success';
                                        $status_icon = 'bi-check-circle-fill';
                                    } elseif ($p['status'] == 'ditolak') {
                                        $status_class = 'danger';
                                        $status_icon = 'bi-x-circle-fill';
                                    } elseif ($p['status'] == 'menunggu') {
                                        $status_class = 'warning';
                                        $status_icon = 'bi-hourglass-split';
                                    } elseif ($p['status'] == 'selesai') {
                                        $status_class = 'info';
                                        $status_icon = 'bi-check2-all';
                                    } elseif ($p['status'] == 'dibatalkan') {
                                        $status_class = 'secondary';
                                        $status_icon = 'bi-slash-circle';
                                    }
                                    ?>
                                    <span class="badge bg-<?= $status_class ?> status-badge">
                                        <i class="bi <?= $status_icon ?> me-1"></i>
                                        <?= ucfirst(htmlspecialchars($p['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary btn-action edit-btn" title="Edit" data-id="<?= $p['id'] ?>">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-action delete-btn" title="Hapus" data-id="<?= $p['id'] ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                        <?php if ($p['status'] == 'menunggu'): ?>
                                        <button type="button" class="btn btn-outline-success btn-action approve-btn" title="Setujui" data-id="<?= $p['id'] ?>" data-status="disetujui">
                                            <i class="bi bi-check"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-action reject-btn" title="Tolak" data-id="<?= $p['id'] ?>" data-status="ditolak">
                                            <i class="bi bi-x"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="bi bi-calendar-x text-muted" style="font-size: 4rem;"></i>
                    <h4 class="mt-3">Belum ada data penyewaan</h4>
                    <p class="text-muted">Data penyewaan akan muncul setelah ada transaksi</p>
                    <a href="form_penyewaan.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Penyewaan
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Edit Penyewaan -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Penyewaan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editForm">
                    <input type="hidden" id="edit_id" name="penyewaan_id">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_motor_id" class="form-label">Motor</label>
                            <select class="form-select" id="edit_motor_id" name="motor_id" required>
                                <option value="">-- Pilih Motor --</option>
                                <?php foreach ($motor_list as $motor): ?>
                                    <option value="<?= $motor['id'] ?>"><?= htmlspecialchars($motor['merk']) ?> <?= $motor['tipe_cc'] ?>cc</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_penyewa_id" class="form-label">Penyewa</label>
                            <select class="form-select" id="edit_penyewa_id" name="penyewa_id" required>
                                <option value="">-- Pilih Penyewa --</option>
                                <?php foreach ($user_list as $user): ?>
                                    <option value="<?= $user['id'] ?>"><?= htmlspecialchars($user['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_tanggal_sewa" class="form-label">Tanggal Sewa</label>
                            <input type="date" class="form-control" id="edit_tanggal_sewa" name="tanggal_sewa" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_tanggal_kembali" class="form-label">Tanggal Kembali</label>
                            <input type="date" class="form-control" id="edit_tanggal_kembali" name="tanggal_kembali" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_lama_sewa" class="form-label">Lama Sewa (hari)</label>
                            <input type="number" class="form-control" id="edit_lama_sewa" name="lama_sewa" min="1" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_total_biaya" class="form-label">Total Biaya</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control" id="edit_total_biaya" name="total_biaya" min="0" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_status" class="form-label">Status</label>
                            <select class="form-select" id="edit_status" name="status" required>
                                <option value="menunggu">Menunggu</option>
                                <option value="disetujui">Disetujui</option>
                                <option value="ditolak">Ditolak</option>
                                <option value="selesai">Selesai</option>
                                <option value="dibatalkan">Dibatalkan</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_keterangan" class="form-label">Keterangan</label>
                            <input type="text" class="form-control" id="edit_keterangan" name="keterangan">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="saveEditBtn">Simpan Perubahan</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Approve/Reject -->
<div class="modal fade" id="approveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="approveModalTitle">Approve Penyewaan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="approveForm">
                    <input type="hidden" id="approve_id" name="penyewaan_id">
                    <input type="hidden" id="approve_status" name="status">
                    <div class="mb-3">
                        <label for="approve_keterangan" class="form-label">Keterangan</label>
                        <textarea class="form-control" id="approve_keterangan" name="keterangan" rows="3"></textarea>
                        <div class="form-text">Opsional untuk approve, wajib diisi untuk reject</div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="saveApproveBtn">Simpan</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Hapus -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Konfirmasi Hapus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus data penyewaan ini?</p>
                <p class="text-danger">Tindakan ini tidak dapat dibatalkan.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Hapus</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Fungsi untuk menampilkan toast notification
    function showToast(message, type = 'success') {
        const toastContainer = document.querySelector('.toast-container');
        const toastId = 'toast-' + Date.now();
        
        const toastHTML = `
            <div id="${toastId}" class="toast align-items-center text-white bg-${type === 'success' ? 'success' : 'danger'} border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        `;
        
        toastContainer.insertAdjacentHTML('beforeend', toastHTML);
        const toastElement = document.getElementById(toastId);
        const toast = new bootstrap.Toast(toastElement, { autohide: true, delay: 5000 });
        toast.show();
        
        // Hapus toast setelah disembunyikan
        toastElement.addEventListener('hidden.bs.toast', function() {
            toastElement.remove();
        });
    }
    
    // Fungsi untuk filter status
    function filterStatus(status) {
        const rows = document.querySelectorAll('.penyewaan-row');
        
        rows.forEach(row => {
            if (status === 'all' || row.dataset.status === status) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
    
    // Event listener untuk tombol filter
    const filterBtns = document.querySelectorAll('.filter-btn');
    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            // Update active button
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            // Filter data
            const status = this.dataset.status;
            filterStatus(status);
        });
    });
    
    // Auto-highlight menunggu status jika ada
    const menungguRows = document.querySelectorAll('.penyewaan-row[data-status="menunggu"]');
    if (menungguRows.length > 0) {
        // Auto-click menunggu filter button
        const menungguBtn = document.querySelector('.filter-btn[data-status="menunggu"]');
        if (menungguBtn) {
            menungguBtn.click();
        }
    }
    
    // Inisialisasi modal
    const editModal = new bootstrap.Modal(document.getElementById('editModal'));
    const approveModal = new bootstrap.Modal(document.getElementById('approveModal'));
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
    
    // Variabel untuk menyimpan data penyewaan sementara
    let currentPenyewaan = null;
    
    // Event listener untuk tombol edit
    document.querySelectorAll('.edit-btn').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const row = this.closest('.penyewaan-row');
            
            // Ambil data dari baris tabel
            const motorId = row.querySelector('.motor-id').value;
            const userId = row.querySelector('.user-id').value;
            
            // Ambil data dari server
            const formData = new FormData();
            formData.append('ajax_action', 'get_data');
            formData.append('penyewaan_id', id);
            
            fetch('penyewaan.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    currentPenyewaan = data.data;
                    
                    // Isi form dengan data dari server
                    document.getElementById('edit_id').value = currentPenyewaan.id;
                    document.getElementById('edit_tanggal_sewa').value = currentPenyewaan.tanggal_sewa;
                    document.getElementById('edit_tanggal_kembali').value = currentPenyewaan.tanggal_kembali;
                    document.getElementById('edit_lama_sewa').value = currentPenyewaan.lama_sewa;
                    document.getElementById('edit_total_biaya').value = currentPenyewaan.total_biaya;
                    document.getElementById('edit_status').value = currentPenyewaan.status;
                    document.getElementById('edit_keterangan').value = currentPenyewaan.keterangan || '';
                    
                    // Debug log
                    console.log('Data penyewaan:', currentPenyewaan);
                    
                    // Tampilkan modal
                    editModal.show();
                } else {
                    showToast(data.message, 'error');
                }
            })
            .catch(error => {
                showToast('Terjadi kesalahan: ' + error.message, 'error');
            });
        });
    });
    
    // Event listener untuk modal edit saat ditampilkan
    document.getElementById('editModal').addEventListener('shown.bs.modal', function() {
        if (currentPenyewaan) {
            // Set nilai motor
            const motorSelect = document.getElementById('edit_motor_id');
            
            // Set nilai penyewa
            const userSelect = document.getElementById('edit_penyewa_id');
            
            // Debug - cek apakah nilai sudah terisi
            console.log('Motor ID:', currentPenyewaan.motor_id);
            console.log('User ID:', currentPenyewaan.user_id);
            
            // Cari opsi motor yang sesuai dan atur secara manual
            for (let i = 0; i < motorSelect.options.length; i++) {
                if (motorSelect.options[i].value == currentPenyewaan.motor_id) {
                    motorSelect.selectedIndex = i;
                    console.log('Motor selected:', motorSelect.options[i].text);
                    break;
                }
            }
            
            // Cari opsi user yang sesuai dan atur secara manual
            for (let i = 0; i < userSelect.options.length; i++) {
                if (userSelect.options[i].value == currentPenyewaan.user_id) {
                    userSelect.selectedIndex = i;
                    console.log('User selected:', userSelect.options[i].text);
                    break;
                }
            }
        }
    });
    
    // Event listener untuk tombol approve
    document.querySelectorAll('.approve-btn').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const status = this.getAttribute('data-status');
            
            document.getElementById('approve_id').value = id;
            document.getElementById('approve_status').value = status;
            document.getElementById('approve_keterangan').value = '';
            document.getElementById('approveModalTitle').textContent = status === 'disetujui' ? 'Setujui Penyewaan' : 'Tolak Penyewaan';
            
            approveModal.show();
        });
    });
    
    // Event listener untuk tombol reject
    document.querySelectorAll('.reject-btn').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const status = this.getAttribute('data-status');
            
            document.getElementById('approve_id').value = id;
            document.getElementById('approve_status').value = status;
            document.getElementById('approve_keterangan').value = '';
            document.getElementById('approveModalTitle').textContent = 'Tolak Penyewaan';
            
            approveModal.show();
        });
    });
    
    // Event listener untuk tombol hapus
    document.querySelectorAll('.delete-btn').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            
            document.getElementById('confirmDeleteBtn').setAttribute('data-id', id);
            deleteModal.show();
        });
    });
    
    // Event listener untuk tombol simpan edit
    document.getElementById('saveEditBtn').addEventListener('click', function() {
        const form = document.getElementById('editForm');
        const formData = new FormData(form);
        formData.append('ajax_action', 'edit');
        
        fetch('penyewaan.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                showToast(data.message, 'success');
                editModal.hide();
                // Reload halaman setelah 1 detik
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                showToast(data.message, 'error');
            }
        })
        .catch(error => {
            showToast('Terjadi kesalahan: ' + error.message, 'error');
        });
    });
    
    // Event listener untuk tombol simpan approve
    document.getElementById('saveApproveBtn').addEventListener('click', function() {
        const form = document.getElementById('approveForm');
        const status = document.getElementById('approve_status').value;
        const keterangan = document.getElementById('approve_keterangan').value;
        
        // Validasi keterangan untuk reject
        if (status === 'ditolak' && keterangan.trim() === '') {
            alert('Alasan penolakan harus diisi');
            return;
        }
        
        const formData = new FormData(form);
        formData.append('ajax_action', 'approve_reject');
        
        fetch('penyewaan.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                showToast(data.message, 'success');
                approveModal.hide();
                // Reload halaman setelah 1 detik
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                showToast(data.message, 'error');
            }
        })
        .catch(error => {
            showToast('Terjadi kesalahan: ' + error.message, 'error');
        });
    });
    
    // Event listener untuk tombol konfirmasi hapus
    document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
        const id = this.getAttribute('data-id');
        
        const formData = new FormData();
        formData.append('ajax_action', 'delete');
        formData.append('penyewaan_id', id);
        
        fetch('penyewaan.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                showToast(data.message, 'success');
                deleteModal.hide();
                // Hapus baris dari tabel
                const row = document.querySelector(`.penyewaan-row[data-id="${id}"]`);
                if (row) {
                    row.remove();
                }
                
                // Cek apakah tabel sudah kosong
                const tableBody = document.querySelector('tbody');
                if (tableBody.children.length === 0) {
                    location.reload();
                }
            } else {
                showToast(data.message, 'error');
            }
        })
        .catch(error => {
            showToast('Terjadi kesalahan: ' + error.message, 'error');
        });
    });
});
</script>
</body>
</html>