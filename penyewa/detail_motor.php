<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'penyewa') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

// Cek apakah ada parameter ID motor
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: motor.php");
    exit;
}

$id_motor = $_GET['id'];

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
    
    // Jika tidak ditemukan, gunakan kolom merk dan tipe_cc sebagai nama motor
    if (empty($nama_motor_column)) {
        $nama_motor_column = 'merk'; // Default ke merk
    }
    
    // Cari kolom merek/merk
    $merek_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'merek') !== false || strpos($column, 'merk') !== false) {
            $merek_column = $column;
            break;
        }
    }
    
    // Jika tidak ditemukan, gunakan default 'merk'
    if (empty($merek_column)) {
        $merek_column = 'merk';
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
    
    // Jika tidak ditemukan, gunakan default 'no_plat'
    if (empty($plat_column)) {
        $plat_column = 'no_plat';
    }
    
    // Cari kolom harga sewa
    $harga_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'tarif_per_hari') !== false) {
            $harga_column = $column;
            break;
        }
    }
    
    // Jika tidak ditemukan, cari kolom lain yang mungkin berisi harga
    if (empty($harga_column)) {
        foreach ($motor_columns as $column) {
            if (strpos($column, 'tarif') !== false || strpos($column, 'harga') !== false || strpos($column, 'biaya') !== false) {
                $harga_column = $column;
                break;
            }
        }
    }
    
    // Jika masih tidak ditemukan, gunakan default 'tarif_per_hari'
    if (empty($harga_column)) {
        $harga_column = 'tarif_per_hari';
    }
    
    // Cari kolom foto
    $foto_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'photo') !== false || strpos($column, 'foto') !== false || strpos($column, 'gambar') !== false || strpos($column, 'image') !== false) {
            $foto_column = $column;
            break;
        }
    }
    
    // Jika tidak ditemukan, gunakan default 'photo' karena kita tahu kolom ini ada
    if (empty($foto_column)) {
        $foto_column = 'photo';
    }
    
    // Cari kolom deskripsi
    $deskripsi_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'deskripsi') !== false || strpos($column, 'keterangan') !== false || strpos($column, 'spesifikasi') !== false) {
            $deskripsi_column = $column;
            break;
        }
    }
    
    // Cari kolom status verifikasi
    $verification_column = '';
    foreach ($motor_columns as $column) {
        if (strpos($column, 'verifikasi') !== false || strpos($column, 'verified') !== false || strpos($column, 'approve') !== false) {
            $verification_column = $column;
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
    
    // Jika tidak ditemukan, gunakan default 'status'
    if (empty($status_column)) {
        $status_column = 'status';
    }
    
    // Ambil data motor berdasarkan ID
    $stmt = $pdo->prepare("SELECT * FROM motor WHERE id = ?");
    $stmt->execute([$id_motor]);
    $motor = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Jika motor tidak ditemukan
    if (!$motor) {
        header("Location: motor.php");
        exit;
    }
    
    // Siapkan nilai-nilai dengan pengecekan keberadaan kolom
    // Untuk nama motor, gabungkan merk dan cc
    $nama_motor_value = '';
    if (isset($motor['merk']) && isset($motor['cc'])) {
        $nama_motor_value = $motor['merk'] . ' ' . $motor['cc'] . 'cc';
    } elseif (isset($motor['merk'])) {
        $nama_motor_value = $motor['merk'];
    } else {
        $nama_motor_value = 'Motor Tidak Diketahui';
    }
    
    $merek_value = (!empty($merek_column) && isset($motor[$merek_column])) ? $motor[$merek_column] : '-';
    $tahun_value = (!empty($tahun_column) && isset($motor[$tahun_column])) ? $motor[$tahun_column] : '-';
    $plat_value = (!empty($plat_column) && isset($motor[$plat_column])) ? $motor[$plat_column] : '-';
    
    // Menggunakan kolom tarif_per_hari
    $harga_value = (!empty($harga_column) && isset($motor[$harga_column])) ? $motor[$harga_column] : 75000;
    
    // Perbaikan untuk foto - pastikan kita mendapatkan nilai dengan benar
    $foto_value = '';
    if (!empty($foto_column) && isset($motor[$foto_column])) {
        $foto_value = trim($motor[$foto_column]);
        // Jika nilai adalah NULL atau string kosong, set ke string kosong
        if ($foto_value === 'NULL' || $foto_value === null) {
            $foto_value = '';
        }
    }
    
    $deskripsi_value = (!empty($deskripsi_column) && isset($motor[$deskripsi_column])) ? $motor[$deskripsi_column] : '';
    $verification_value = (!empty($verification_column) && isset($motor[$verification_column])) ? $motor[$verification_column] : '';
    $status_value = (!empty($status_column) && isset($motor[$status_column])) ? $motor[$status_column] : '-';
    
    // Path lengkap ke file gambar
    $image_dir = '../uploads/motor/';
    $image_path = $image_dir . $foto_value;
    
    // Cek apakah folder ada
    $folder_exists = is_dir($image_dir);
    
    // URL untuk ditampilkan di HTML
    if (!empty($foto_value) && $folder_exists && file_exists($image_path)) {
        $image_url = $image_path;
    } else {
        // Jika tidak ada gambar, coba cari gambar berdasarkan ID motor
        if ($folder_exists) {
            $files = scandir($image_dir);
            $possible_files = [];
            
            // Cari file yang mengandung ID motor
            foreach ($files as $file) {
                if ($file !== '.' && $file !== '..') {
                    if (strpos($file, $id_motor) !== false || strpos($file, '_' . $id_motor) !== false) {
                        $possible_files[] = $file;
                    }
                }
            }
            
            // Jika ditemukan file yang mungkin cocok, gunakan yang pertama
            if (!empty($possible_files)) {
                $image_url = $image_dir . $possible_files[0];
            } else {
                // Cek apakah file no-image.png ada
                $default_image = '../uploads/no-image.png';
                if (file_exists($default_image)) {
                    $image_url = $default_image;
                } else {
                    // Fallback ke placeholder online
                    $image_url = 'https://via.placeholder.com/600x400?text=No+Image';
                }
            }
        } else {
            // Fallback ke placeholder online
            $image_url = 'https://via.placeholder.com/600x400?text=No+Image';
        }
    }
    
    // Tentukan status motor untuk tampilan
    $motor_status = 'Tersedia';
    $motor_status_class = 'success';
    $motor_available = true;
    
    // Cek status verifikasi
    if (!empty($verification_value)) {
        if ($verification_value == 'approved' || $verification_value == 'verified') {
            // Motor tersedia
            $motor_status = 'Tersedia';
            $motor_status_class = 'success';
            $motor_available = true;
        } elseif ($verification_value == 'disewa') {
            // Motor disewa
            $motor_status = 'Disewa';
            $motor_status_class = 'warning';
            $motor_available = false;
        } elseif ($verification_value == 'rejected') {
            // Motor ditolak
            $motor_status = 'Ditolak';
            $motor_status_class = 'danger';
            $motor_available = false;
        } else {
            // Status pending atau lainnya
            $motor_status = 'Pending';
            $motor_status_class = 'secondary';
            $motor_available = false;
        }
    }
    
    // Jika ada kolom status, gunakan nilai dari kolom status
    if (!empty($status_value)) {
        if ($status_value == 'Tersedia') {
            $motor_status = 'Tersedia';
            $motor_status_class = 'success';
            $motor_available = true;
        } elseif ($status_value == 'Disewa') {
            $motor_status = 'Disewa';
            $motor_status_class = 'warning';
            $motor_available = false;
        } else {
            $motor_status = $status_value;
            $motor_status_class = 'secondary';
            $motor_available = false;
        }
    }
    
} catch (PDOException $e) {
    // Jika ada error, tampilkan pesan error
    $error_message = $e->getMessage();
    $motor = null;
    $image_url = 'https://via.placeholder.com/600x400?text=Error';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Motor - MotorRental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/motor.css">
    <link rel="stylesheet" href="../assets/css/detail_motor.css">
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
    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <strong>Error Database:</strong> <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>
    
    <?php if ($motor): ?>
        <div class="card dashboard-card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h4 class="section-title mb-0">
                    <i class="bi bi-motorcycle me-2"></i> Detail Motor
                </h4>
                <button onclick="goBack()" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </button>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-5 mb-4">
                        <img src="<?= htmlspecialchars($image_url) ?>" class="img-fluid motor-detail-img" alt="<?= htmlspecialchars($nama_motor_value) ?>">
                    </div>
                    <div class="col-md-7">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <h3><?= htmlspecialchars($nama_motor_value) ?></h3>
                            <div>
                                <span class="badge bg-<?= $motor_status_class ?> me-2"><?= $motor_status ?></span>
                                <?php if (!empty($verification_value) && $verification_value == 'verified'): ?>
                                    <span class="badge bg-info">Terverifikasi</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <span class="price-tag">Rp <?= number_format($harga_value, 0, ',', '.') ?>/hari</span>
                        </div>
                        
                        <div class="mb-4">
                            <h5>Informasi Motor</h5>
                            <table class="table table-borderless">
                                <tr>
                                    <td class="detail-label">Merek</td>
                                    <td class="detail-value"><?= htmlspecialchars($merek_value) ?></td>
                                </tr>
                                <tr>
                                    <td class="detail-label">Tipe CC</td>
                                    <td class="detail-value"><?= isset($motor['cc']) ? htmlspecialchars($motor['cc']) . 'cc' : '-' ?></td>
                                </tr>
                                <tr>
                                    <td class="detail-label">Plat Nomor</td>
                                    <td class="detail-value"><?= htmlspecialchars($plat_value) ?></td>
                                </tr>
                                <tr>
                                    <td class="detail-label">Status</td>
                                    <td class="detail-value">
                                        <span class="badge bg-<?= $motor_status_class ?>"><?= $motor_status ?></span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        
                        <?php if (!empty($deskripsi_value)): ?>
                        <div class="mb-4">
                            <h5>Deskripsi</h5>
                            <p><?= nl2br(htmlspecialchars($deskripsi_value)) ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <div class="action-buttons">
                            <?php if ($motor_available): ?>
                                <a href="form_sewa.php?id=<?= $motor['id'] ?>" class="btn btn-primary">
                                    <i class="bi bi-calendar-plus me-1"></i> Sewa Motor
                                </a>
                            <?php else: ?>
                                <button class="btn btn-secondary" disabled>
                                    <i class="bi bi-x-circle me-1"></i> Motor <?= $motor_status ?>
                                </button>
                            <?php endif; ?>
                            <button onclick="goBack()" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Motor Lainnya -->
        <div class="card dashboard-card mt-4">
            <div class="card-header bg-white">
                <h4 class="section-title mb-0">
                    <i class="bi bi-grid me-2"></i> Motor Lainnya
                </h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php
                    // Ambil data motor lainnya (limit 4)
                    try {
                        // Filter motor yang tersedia saja
                        if (!empty($verification_column)) {
                            $stmt = $pdo->prepare("SELECT * FROM motor WHERE ($verification_column = 'approved' OR $verification_column = 'verified') AND id != ? ORDER BY id DESC LIMIT 4");
                        } else {
                            $stmt = $pdo->prepare("SELECT * FROM motor WHERE status = 'Tersedia' AND id != ? ORDER BY id DESC LIMIT 4");
                        }
                        $stmt->execute([$id_motor]);
                        $motor_lain = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        foreach ($motor_lain as $m):
                            // Siapkan nilai-nilai dengan pengecekan keberadaan kolom
                            $m_nama_motor = '';
                            if (isset($m['merk']) && isset($m['cc'])) {
                                $m_nama_motor = $m['merk'] . ' ' . $m['cc'] . 'cc';
                            } elseif (isset($m['merk'])) {
                                $m_nama_motor = $m['merk'];
                            } else {
                                $m_nama_motor = 'Motor Tidak Diketahui';
                            }
                            
                            $m_merek = (!empty($merek_column) && isset($m[$merek_column])) ? $m[$merek_column] : '-';
                            $m_tahun = (!empty($tahun_column) && isset($m[$tahun_column])) ? $m[$tahun_column] : '-';
                            $m_harga = (!empty($harga_column) && isset($m[$harga_column])) ? $m[$harga_column] : 75000;
                            
                            // Perbaikan untuk foto - pastikan kita mendapatkan nilai dengan benar
                            $m_foto_value = '';
                            if (!empty($foto_column) && isset($m[$foto_column])) {
                                $m_foto_value = trim($m[$foto_column]);
                                // Jika nilai adalah NULL atau string kosong, set ke string kosong
                                if ($m_foto_value === 'NULL' || $m_foto_value === null) {
                                    $m_foto_value = '';
                                }
                            }
                            
                            // Path lengkap ke file gambar
                            $m_image_path = $image_dir . $m_foto_value;
                            
                            // URL untuk ditampilkan di HTML
                            if (!empty($m_foto_value) && $folder_exists && file_exists($m_image_path)) {
                                $m_image_url = $m_image_path;
                            } else {
                                // Jika tidak ada gambar, coba cari gambar berdasarkan ID motor
                                if ($folder_exists) {
                                    $files = scandir($image_dir);
                                    $possible_files = [];
                                    
                                    // Cari file yang mengandung ID motor
                                    foreach ($files as $file) {
                                        if ($file !== '.' && $file !== '..') {
                                            if (strpos($file, $m['id']) !== false || strpos($file, '_' . $m['id']) !== false) {
                                                $possible_files[] = $file;
                                            }
                                        }
                                    }
                                    
                                    // Jika ditemukan file yang mungkin cocok, gunakan yang pertama
                                    if (!empty($possible_files)) {
                                        $m_image_url = $image_dir . $possible_files[0];
                                    } else {
                                        // Cek apakah file no-image.png ada
                                        $default_image = '../uploads/no-image.png';
                                        if (file_exists($default_image)) {
                                            $m_image_url = $default_image;
                                        } else {
                                            // Fallback ke placeholder online
                                            $m_image_url = 'https://via.placeholder.com/600x400?text=No+Image';
                                        }
                                    }
                                } else {
                                    // Fallback ke placeholder online
                                    $m_image_url = 'https://via.placeholder.com/600x400?text=No+Image';
                                }
                            }
                            
                            // Tentukan status motor untuk tampilan
                            $m_motor_status = 'Tersedia';
                            $m_motor_status_class = 'success';
                            $m_motor_available = true;
                            
                            // Cek status verifikasi
                            if (!empty($verification_column) && isset($m[$verification_column])) {
                                $m_verification_value = $m[$verification_column];
                                if ($m_verification_value == 'approved' || $m_verification_value == 'verified') {
                                    // Motor tersedia
                                    $m_motor_status = 'Tersedia';
                                    $m_motor_status_class = 'success';
                                    $m_motor_available = true;
                                } elseif ($m_verification_value == 'disewa') {
                                    // Motor disewa
                                    $m_motor_status = 'Disewa';
                                    $m_motor_status_class = 'warning';
                                    $m_motor_available = false;
                                } elseif ($m_verification_value == 'rejected') {
                                    // Motor ditolak
                                    $m_motor_status = 'Ditolak';
                                    $m_motor_status_class = 'danger';
                                    $m_motor_available = false;
                                } else {
                                    // Status pending atau lainnya
                                    $m_motor_status = 'Pending';
                                    $m_motor_status_class = 'secondary';
                                    $m_motor_available = false;
                                }
                            }
                            
                            // Jika ada kolom status, gunakan nilai dari kolom status
                            if (!empty($status_column) && isset($m[$status_column])) {
                                $m_status_value = $m[$status_column];
                                if ($m_status_value == 'Tersedia') {
                                    $m_motor_status = 'Tersedia';
                                    $m_motor_status_class = 'success';
                                    $m_motor_available = true;
                                } elseif ($m_status_value == 'Disewa') {
                                    $m_motor_status = 'Disewa';
                                    $m_motor_status_class = 'warning';
                                    $m_motor_available = false;
                                } else {
                                    $m_motor_status = $m_status_value;
                                    $m_motor_status_class = 'secondary';
                                    $m_motor_available = false;
                                }
                            }
                    ?>
                    <div class="col-md-3 mb-4">
                        <div class="card motor-card h-100">
                            <img src="<?= htmlspecialchars($m_image_url) ?>" class="card-img-top motor-img" alt="<?= htmlspecialchars($m_nama_motor) ?>">
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?= htmlspecialchars($m_nama_motor) ?></h5>
                                <p class="card-text">
                                    <small class="text-muted">Merek: <?= htmlspecialchars($m_merek) ?></small><br>
                                    <small class="text-muted">Tipe: <?= isset($m['cc']) ? htmlspecialchars($m['cc']) . 'cc' : '-' ?></small>
                                </p>
                                <div class="mt-auto">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="price-tag">Rp <?= number_format($m_harga, 0, ',', '.') ?>/hari</span>
                                        <span class="badge bg-<?= $m_motor_status_class ?>"><?= $m_motor_status ?></span>
                                    </div>
                                    <a href="detail_motor.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-outline-primary w-100">
                                        <i class="bi bi-eye me-1"></i> Lihat Detail
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php
                        endforeach;
                        
                        if (empty($motor_lain)):
                    ?>
                    <div class="col-12">
                        <div class="alert alert-info text-center py-4">
                            <i class="bi bi-info-circle fs-1"></i>
                            <p class="mt-2 mb-0">Tidak ada motor lainnya yang tersedia saat ini.</p>
                        </div>
                    </div>
                    <?php
                        endif;
                    } catch (PDOException $e) {
                        // Tidak menampilkan error di bagian ini
                    }
                    ?>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="card dashboard-card">
            <div class="card-body text-center py-5">
                <i class="bi bi-exclamation-triangle fs-1 text-warning"></i>
                <h4 class="mt-3">Motor Tidak Ditemukan</h4>
                <p class="text-muted">Motor yang Anda cari tidak ditemukan atau telah dihapus.</p>
                <button onclick="goBack()" class="btn btn-primary mt-3">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Motor
                </button>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Fungsi untuk kembali ke halaman sebelumnya
    function goBack() {
        // Coba kembali ke halaman sebelumnya di history
        if (window.history.length > 1) {
            window.history.back();
        } else {
            // Jika tidak ada history, arahkan ke halaman motor.php
            window.location.href = 'motor.php';
        }
    }
</script>
</body>
</html>