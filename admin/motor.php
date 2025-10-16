<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

// Fungsi untuk mendapatkan harga berdasarkan CC
function getHargaByCC($pdo, $cc) {
    try {
        $stmt = $pdo->prepare("SELECT harga_sewa FROM motor WHERE tipe_cc = ? LIMIT 1");
        $stmt->execute([$cc]);
        $result = $stmt->fetch();
        
        return $result ? $result['harga_sewa'] : 0;
    } catch (PDOException $e) {
        return 0;
    }
}

// Buat folder uploads jika belum ada
 $upload_dir = "../uploads/motor/";
 $document_dir = "../uploads/dokumen_motor/";

if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

if (!file_exists($document_dir)) {
    mkdir($document_dir, 0777, true);
}

// Debug: Cek apakah folder bisa diakses
if (!is_writable($upload_dir)) {
    chmod($upload_dir, 0777);
}

if (!is_writable($document_dir)) {
    chmod($document_dir, 0777);
}

// Ambil data user untuk dropdown pemilik
try {
    $stmt = $pdo->query("SELECT id, nama FROM users WHERE role = 'user' OR role = 'pemilik' ORDER BY nama");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $users = [];
}

// Proses tambah motor
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah'])) {
    try {
        // Validasi input
        if (empty($_POST['pemilik_id'])) {
            throw new Exception("Pemilik motor harus dipilih");
        }
        
        // Handle upload foto
        $foto = '';
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
            $file_extension = pathinfo($_FILES["foto"]["name"], PATHINFO_EXTENSION);
            $foto = "motor_" . time() . "." . $file_extension;
            $target_file = $upload_dir . $foto;
            
            if (move_uploaded_file($_FILES["foto"]["tmp_name"], $target_file)) {
                // Upload berhasil
            } else {
                $foto = '';
            }
        }
        
        // Handle upload dokumen kepemilikan
        $dokumen = '';
        if (isset($_FILES['dokumen']) && $_FILES['dokumen']['error'] == 0) {
            $file_extension = pathinfo($_FILES["dokumen"]["name"], PATHINFO_EXTENSION);
            $dokumen = "dokumen_" . time() . "." . $file_extension;
            $target_file = $document_dir . $dokumen;
            
            if (move_uploaded_file($_FILES["dokumen"]["tmp_name"], $target_file)) {
                // Upload berhasil
            } else {
                $dokumen = '';
            }
        }
        
        // Siapkan query berdasarkan kolom yang tersedia
        $sql = "INSERT INTO motor (merk, tipe_cc, no_plat, harga_sewa, pemilik_id";
        $params = [$_POST['merk'], $_POST['cc'], $_POST['plat_nomor'], $_POST['harga_sewa'], $_POST['pemilik_id']];
        
        // Tambahkan kolom foto jika ada
        if (!empty($foto)) {
            $sql .= ", photo";
            $params[] = $foto;
        }
        
        // Tambahkan kolom dokumen jika ada
        if (!empty($dokumen)) {
            $sql .= ", dokumen_kepemilikan";
            $params[] = $dokumen;
        }
        
        $sql .= ") VALUES (" . implode(', ', array_fill(0, count($params), '?')) . ")";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        header("Location: motor.php?success=tambah");
        exit;
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Proses edit motor
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit'])) {
    try {
        $id = $_POST['id'];
        
        // Validasi input
        if (empty($_POST['pemilik_id'])) {
            throw new Exception("Pemilik motor harus dipilih");
        }
        
        // Handle upload foto
        $foto_update = '';
        $foto_value = '';
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
            $file_extension = pathinfo($_FILES["foto"]["name"], PATHINFO_EXTENSION);
            $foto_value = "motor_" . time() . "." . $file_extension;
            $target_file = $upload_dir . $foto_value;
            
            if (move_uploaded_file($_FILES["foto"]["tmp_name"], $target_file)) {
                $foto_update = ", photo = ?";
            }
        }
        
        // Handle upload dokumen kepemilikan
        $dokumen_update = '';
        $dokumen_value = '';
        if (isset($_FILES['dokumen']) && $_FILES['dokumen']['error'] == 0) {
            $file_extension = pathinfo($_FILES["dokumen"]["name"], PATHINFO_EXTENSION);
            $dokumen_value = "dokumen_" . time() . "." . $file_extension;
            $target_file = $document_dir . $dokumen_value;
            
            if (move_uploaded_file($_FILES["dokumen"]["tmp_name"], $target_file)) {
                $dokumen_update = ", dokumen_kepemilikan = ?";
            }
        }
        
        // Update data motor
        $sql = "UPDATE motor SET 
                merk = ?, 
                tipe_cc = ?, 
                no_plat = ?, 
                harga_sewa = ?,
                pemilik_id = ?
                $foto_update
                $dokumen_update
                WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        
        // Siapkan parameter berdasarkan update yang dilakukan
        $params = [$_POST['merk'], $_POST['cc'], $_POST['plat_nomor'], $_POST['harga_sewa'], $_POST['pemilik_id']];
        
        if (!empty($foto_update)) {
            $params[] = $foto_value;
        }
        
        if (!empty($dokumen_update)) {
            $params[] = $dokumen_value;
        }
        
        $params[] = $id;
        
        $stmt->execute($params);
        
        header("Location: motor.php?success=edit");
        exit;
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Proses hapus motor
if (isset($_GET['hapus'])) {
    try {
        $id = $_GET['hapus'];
        
        // Hapus foto jika ada
        $stmt = $pdo->prepare("SELECT * FROM motor WHERE id = ?");
        $stmt->execute([$id]);
        $motor = $stmt->fetch();
        
        if ($motor) {
            // Hapus file foto jika ada
            if (!empty($motor['photo'])) {
                $foto_path = $upload_dir . $motor['photo'];
                if (file_exists($foto_path)) {
                    unlink($foto_path);
                }
            }
            
            // Hapus file dokumen jika ada
            if (!empty($motor['dokumen_kepemilikan'])) {
                $dokumen_path = $document_dir . $motor['dokumen_kepemilikan'];
                if (file_exists($dokumen_path)) {
                    unlink($dokumen_path);
                }
            }
        }
        
        // Hapus data motor
        $stmt = $pdo->prepare("DELETE FROM motor WHERE id = ?");
        $stmt->execute([$id]);
        
        header("Location: motor.php?success=hapus");
        exit;
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Proses verifikasi motor
if (isset($_GET['verifikasi'])) {
    try {
        $id = $_GET['verifikasi'];
        $status = $_GET['status'];
        
        $stmt = $pdo->prepare("UPDATE motor SET status_verifikasi = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
        
        header("Location: motor.php?success=verifikasi");
        exit;
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Ambil data motor
try {
    // Ambil data motor dengan join ke tabel users
    $stmt = $pdo->query("SELECT m.*, u.nama as nama_pemilik 
                        FROM motor m 
                        LEFT JOIN users u ON m.pemilik_id = u.id 
                        ORDER BY m.id DESC");
    $motors = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Error: " . $e->getMessage();
    $motors = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Motor - MotorRental Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/admin-motor.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container-fluid">
    <a class="navbar-brand d-flex align-items-center" href="admin.php">
        <i class="bi bi-motorcycle me-2"></i> MotorRental - Admin
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" 
      aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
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
          <a class="nav-link active" href="motor.php">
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
          <a class="nav-link" href="penyewaan.php">
            <i class="bi bi-calendar-check me-1"></i> Data Penyewaan
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="transaksi.php">
            <i class="bi bi-credit-card me-1"></i> Transaksi
          </a>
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
    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-2"></i> <?= $error ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['success'])): ?>
        <?php if ($_GET['success'] == 'tambah'): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle me-2"></i> Data motor berhasil ditambahkan!
            </div>
        <?php elseif ($_GET['success'] == 'edit'): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle me-2"></i> Data motor berhasil diperbarui!
            </div>
        <?php elseif ($_GET['success'] == 'hapus'): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle me-2"></i> Data motor berhasil dihapus!
            </div>
        <?php elseif ($_GET['success'] == 'verifikasi'): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle me-2"></i> Status verifikasi motor berhasil diperbarui!
            </div>
        <?php endif; ?>
    <?php endif; ?>
    
    <?php if (empty($users)): ?>
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle me-2"></i> 
            Tidak ada data user yang tersedia. Silakan tambahkan user terlebih dahulu di 
            <a href="users.php" class="alert-link">halaman Data User</a> sebelum menambah motor.
        </div>
    <?php endif; ?>
    
    <div class="card dashboard-card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h4 class="section-title mb-0">
                <i class="bi bi-motorcycle me-2"></i> Data Motor
            </h4>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahModal" 
                    <?php echo empty($users) ? 'disabled' : ''; ?>>
                <i class="bi bi-plus-circle me-1"></i> Tambah Motor
            </button>
        </div>
        <div class="card-body p-0">
            <!-- Informasi Harga Berdasarkan CC -->
            <div class="p-3 border-bottom">
                <h5>Informasi Harga Berdasarkan CC</h5>
                <div class="row">
                    <div class="col-md-4">
                        <div class="harga-badge d-inline-block">
                            100 cc: Rp <?= number_format(getHargaByCC($pdo, '100'), 0, ',', '.') ?>/hari
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="harga-badge d-inline-block">
                            125 cc: Rp <?= number_format(getHargaByCC($pdo, '125'), 0, ',', '.') ?>/hari
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="harga-badge d-inline-block">
                            150 cc: Rp <?= number_format(getHargaByCC($pdo, '150'), 0, ',', '.') ?>/hari
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Foto</th>
                            <th>Merk</th>
                            <th>CC</th>
                            <th>No. Plat</th>
                            <th>Harga Sewa</th>
                            <th>Dokumen</th>
                            <th>Status Verifikasi</th>
                            <th>Pemilik</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($motors)): ?>
                            <tr>
                                <td colspan="10" class="text-center py-3">
                                    <div class="text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                        Belum ada data motor
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($motors as $motor): ?>
                                <tr>
                                    <td><?= $motor['id'] ?></td>
                                    <td>
                                        <?php 
                                        // Gunakan nama kolom yang benar
                                        $foto_value = $motor['photo'] ?? '';
                                        
                                        // Path relatif dari folder admin ke folder uploads
                                        $image_path = "../uploads/motor/" . $foto_value;
                                        
                                        // Cek path absolut juga
                                        $absolute_path = $_SERVER['DOCUMENT_ROOT'] . "/uploads/motor/" . $foto_value;
                                        
                                        if (!empty($foto_value) && (file_exists($image_path) || file_exists($absolute_path))) {
                                            // Gunakan path yang benar berdasarkan keberadaan file
                                            $display_path = file_exists($image_path) ? $image_path : "/uploads/motor/" . $foto_value;
                                            echo '<div class="image-container">';
                                            echo '<img src="' . $display_path . '" class="motor-img" alt="' . htmlspecialchars($motor['merk'] ?? 'Motor') . '">';
                                            echo '</div>';
                                        } else {
                                            // Tampilkan placeholder jika tidak ada foto
                                            echo '<div class="no-image-container">';
                                            echo '<i class="bi bi-image fs-4"></i>';
                                            echo '<span>No Image</span>';
                                            echo '</div>';
                                        }
                                        ?>
                                    </td>
                                    <td><?= htmlspecialchars($motor['merk'] ?? '-') ?></td>
                                    <td><span class="cc-badge"><?= htmlspecialchars($motor['tipe_cc'] ?? '-') ?></span></td>
                                    <td><?= htmlspecialchars($motor['no_plat'] ?? '-') ?></td>
                                    <td>Rp <?= number_format($motor['harga_sewa'] ?? 0, 0, ',', '.') ?></td>
                                    <td>
                                        <?php 
                                        // Gunakan nama kolom yang benar
                                        $dokumen_value = $motor['dokumen_kepemilikan'] ?? '';
                                        
                                        if (!empty($dokumen_value)) {
                                            // Path relatif dari folder admin ke folder uploads
                                            $dokumen_path = "../uploads/dokumen_motor/" . $dokumen_value;
                                            // Cek path absolut juga
                                            $dokumen_absolute_path = $_SERVER['DOCUMENT_ROOT'] . "/uploads/dokumen_motor/" . $dokumen_value;
                                            
                                            if (file_exists($dokumen_path) || file_exists($dokumen_absolute_path)) {
                                                $display_dokumen_path = file_exists($dokumen_path) ? $dokumen_path : "/uploads/dokumen_motor/" . $dokumen_value;
                                                echo '<a href="' . $display_dokumen_path . '" target="_blank" class="document-icon" title="Lihat Dokumen Kepemilikan"><i class="bi bi-file-earmark-text"></i></a>';
                                            } else {
                                                echo '<span class="text-muted" title="Dokumen tidak ditemukan"><i class="bi bi-file-earmark-x"></i></span>';
                                            }
                                        } else {
                                            echo '<span class="text-muted" title="Tidak ada dokumen"><i class="bi bi-file-earmark"></i></span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?php 
                                        // Gunakan nama kolom yang benar
                                        $verification_status = $motor['status_verifikasi'] ?? 'pending';
                                        $status_class = 'warning';
                                        
                                        switch(strtolower($verification_status)) {
                                            case 'verified':
                                            case 'tersedia':
                                                $status_class = 'success';
                                                $verification_status = 'Terverifikasi';
                                                break;
                                            case 'rejected':
                                            case 'ditolak':
                                                $status_class = 'danger';
                                                $verification_status = 'Ditolak';
                                                break;
                                            case 'pending':
                                                $status_class = 'warning';
                                                $verification_status = 'Menunggu Verifikasi';
                                                break;
                                        }
                                        ?>
                                        <span class="badge bg-<?= $status_class ?>"><?= $verification_status ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($motor['nama_pemilik'] ?? '-') ?></td>
                                    <td class="action-buttons">
                                        <?php if (strtolower($verification_status) == 'menunggu verifikasi'): ?>
                                            <a href="motor.php?verifikasi=<?= $motor['id'] ?>&status=verified" class="btn btn-sm btn-success" title="Verifikasi">
                                                <i class="bi bi-check-circle"></i>
                                            </a>
                                            <a href="motor.php?verifikasi=<?= $motor['id'] ?>&status=rejected" class="btn btn-sm btn-danger" title="Tolak">
                                                <i class="bi bi-x-circle"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <button type="button" class="btn btn-sm btn-primary edit-btn" data-bs-toggle="modal" data-bs-target="#editModal<?= $motor['id'] ?>" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <a href="motor.php?hapus=<?= $motor['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus data motor ini?')" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="tambahModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Motor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="motor.php" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="tambah" value="1">
                    
                    <div class="mb-3">
                        <label for="merk" class="form-label">Merk</label>
                        <input type="text" class="form-control" id="merk" name="merk" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="cc" class="form-label">CC</label>
                        <select class="form-select" id="cc" name="cc" required>
                            <option value="100">100 cc</option>
                            <option value="125">125 cc</option>
                            <option value="150">150 cc</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="plat_nomor" class="form-label">No. Plat</label>
                        <input type="text" class="form-control" id="plat_nomor" name="plat_nomor" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="harga_sewa" class="form-label">Harga Sewa (per hari)</label>
                        <input type="number" class="form-control" id="harga_sewa" name="harga_sewa" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="pemilik_id" class="form-label">Pemilik</label>
                        <select class="form-select" id="pemilik_id" name="pemilik_id" required>
                            <option value="">-- Pilih Pemilik --</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?= $user['id'] ?>"><?= htmlspecialchars($user['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="foto" class="form-label">Foto Motor</label>
                        <input type="file" class="form-control" id="foto" name="foto" accept="image/*" required>
                        <div class="form-text">Format yang didukung: JPG, JPEG, PNG</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="dokumen" class="form-label">Dokumen Kepemilikan (STNK/BPKB)</label>
                        <input type="file" class="form-control" id="dokumen" name="dokumen" accept=".pdf,.jpg,.jpeg,.png" required>
                        <div class="form-text">Format yang didukung: PDF, JPG, JPEG, PNG</div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Tambah Motor</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit untuk setiap motor -->
<?php if (!empty($motors)): ?>
    <?php foreach ($motors as $motor): ?>
        <div class="modal fade" id="editModal<?= $motor['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Motor</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form action="motor.php" method="post" enctype="multipart/form-data">
                            <input type="hidden" name="id" value="<?= $motor['id'] ?>">
                            <input type="hidden" name="edit" value="1">
                            
                            <div class="mb-3">
                                <label for="merk_edit_<?= $motor['id'] ?>" class="form-label">Merk</label>
                                <input type="text" class="form-control" id="merk_edit_<?= $motor['id'] ?>" name="merk" value="<?= htmlspecialchars($motor['merk'] ?? '') ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="cc_edit_<?= $motor['id'] ?>" class="form-label">CC</label>
                                <select class="form-select" id="cc_edit_<?= $motor['id'] ?>" name="cc" required>
                                    <option value="100" <?= ($motor['tipe_cc'] ?? '') == '100' ? 'selected' : '' ?>>100 cc</option>
                                    <option value="125" <?= ($motor['tipe_cc'] ?? '') == '125' ? 'selected' : '' ?>>125 cc</option>
                                    <option value="150" <?= ($motor['tipe_cc'] ?? '') == '150' ? 'selected' : '' ?>>150 cc</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="plat_edit_<?= $motor['id'] ?>" class="form-label">No. Plat</label>
                                <input type="text" class="form-control" id="plat_edit_<?= $motor['id'] ?>" name="plat_nomor" value="<?= htmlspecialchars($motor['no_plat'] ?? '') ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="harga_edit_<?= $motor['id'] ?>" class="form-label">Harga Sewa (per hari)</label>
                                <input type="number" class="form-control" id="harga_edit_<?= $motor['id'] ?>" name="harga_sewa" value="<?= $motor['harga_sewa'] ?? 0 ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="pemilik_edit_<?= $motor['id'] ?>" class="form-label">Pemilik</label>
                                <select class="form-select" id="pemilik_edit_<?= $motor['id'] ?>" name="pemilik_id" required>
                                    <?php foreach ($users as $user): ?>
                                        <option value="<?= $user['id'] ?>" <?= ($motor['pemilik_id'] ?? '') == $user['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($user['nama']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="foto_edit_<?= $motor['id'] ?>" class="form-label">Foto Motor</label>
                                <input type="file" class="form-control" id="foto_edit_<?= $motor['id'] ?>" name="foto" accept="image/*">
                                <div class="form-text">Kosongkan jika tidak ingin mengubah foto</div>
                                <?php 
                                // Gunakan nama kolom yang benar
                                $current_foto = $motor['photo'] ?? '';
                                
                                if (!empty($current_foto)): 
                                    $current_image_path = "../uploads/motor/" . $current_foto;
                                    $current_image_absolute_path = $_SERVER['DOCUMENT_ROOT'] . "/uploads/motor/" . $current_foto;
                                    
                                    if (file_exists($current_image_path) || file_exists($current_image_absolute_path)):
                                        $display_current_image_path = file_exists($current_image_path) ? $current_image_path : "/uploads/motor/" . $current_foto;
                                ?>
                                    <div class="mt-2">
                                        <img src="<?= $display_current_image_path ?>" class="img-thumbnail" style="max-height: 100px;" alt="Current Photo">
                                    </div>
                                <?php 
                                    endif;
                                endif;
                                ?>
                            </div>
                            
                            <div class="mb-3">
                                <label for="dokumen_edit_<?= $motor['id'] ?>" class="form-label">Dokumen Kepemilikan (STNK/BPKB)</label>
                                <input type="file" class="form-control" id="dokumen_edit_<?= $motor['id'] ?>" name="dokumen" accept=".pdf,.jpg,.jpeg,.png">
                                <div class="form-text">Kosongkan jika tidak ingin mengubah dokumen. Format yang didukung: PDF, JPG, JPEG, PNG</div>
                                <?php 
                                // Gunakan nama kolom yang benar
                                $current_dokumen = $motor['dokumen_kepemilikan'] ?? '';
                                
                                if (!empty($current_dokumen)): 
                                    $current_dokumen_path = "../uploads/dokumen_motor/" . $current_dokumen;
                                    $current_dokumen_absolute_path = $_SERVER['DOCUMENT_ROOT'] . "/uploads/dokumen_motor/" . $current_dokumen;
                                    
                                    if (file_exists($current_dokumen_path) || file_exists($current_dokumen_absolute_path)):
                                        $display_current_dokumen_path = file_exists($current_dokumen_path) ? $current_dokumen_path : "/uploads/dokumen_motor/" . $current_dokumen;
                                ?>
                                    <div class="mt-2">
                                        <a href="<?= $display_current_dokumen_path ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye me-1"></i> Lihat Dokumen Saat Ini
                                        </a>
                                    </div>
                                <?php 
                                    endif;
                                endif;
                                ?>
                            </div>
                            
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<script>
// Menangani masalah modal yang tidak bisa ditutup
document.addEventListener('DOMContentLoaded', function() {
    // Tutup semua modal saat tombol close diklik
    document.querySelectorAll('.btn-close').forEach(button => {
        button.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) {
                const modalInstance = bootstrap.Modal.getInstance(modal);
                if (modalInstance) {
                    modalInstance.hide();
                }
            }
        });
    });
    
    // Tutup semua modal saat tombol batal diklik
    document.querySelectorAll('.modal-footer .btn-secondary').forEach(button => {
        button.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) {
                const modalInstance = bootstrap.Modal.getInstance(modal);
                if (modalInstance) {
                    modalInstance.hide();
                }
            }
        });
    });
    
    // Hapus backdrop saat modal disembunyikan
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('hidden.bs.modal', function () {
            document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
                backdrop.remove();
            });
            document.body.classList.remove('modal-open');
            document.body.style.paddingRight = '';
        });
    });
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>