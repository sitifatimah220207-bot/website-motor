<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

// Cek struktur tabel tarif
try {
    $stmt = $pdo->query("DESCRIBE tarif");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Jika kolom harga_harian belum ada, tambahkan
    if (!in_array('harga_harian', $columns)) {
        $pdo->exec("ALTER TABLE tarif ADD COLUMN harga_harian INT(10) NOT NULL DEFAULT 0");
    }
    
    // Jika kolom harga_mingguan belum ada, tambahkan
    if (!in_array('harga_mingguan', $columns)) {
        $pdo->exec("ALTER TABLE tarif ADD COLUMN harga_mingguan INT(10) NOT NULL DEFAULT 0");
    }
    
    // Jika kolom harga_bulanan belum ada, tambahkan
    if (!in_array('harga_bulanan', $columns)) {
        $pdo->exec("ALTER TABLE tarif ADD COLUMN harga_bulanan INT(10) NOT NULL DEFAULT 0");
    }
    
    // Jika kolom harga lama masih ada, hapus atau migrasikan
    if (in_array('harga', $columns)) {
        // Migrasi data dari kolom harga ke harga_harian
        $pdo->exec("UPDATE tarif SET harga_harian = harga WHERE harga_harian = 0");
        // Hapus kolom harga lama
        $pdo->exec("ALTER TABLE tarif DROP COLUMN harga");
    }
} catch (PDOException $e) {
    // Jika tabel tarif belum ada, buat tabel
    $pdo->exec("CREATE TABLE IF NOT EXISTS tarif (
        id INT(11) PRIMARY KEY AUTO_INCREMENT,
        cc INT(11) NOT NULL,
        harga_harian INT(10) NOT NULL DEFAULT 0,
        harga_mingguan INT(10) NOT NULL DEFAULT 0,
        harga_bulanan INT(10) NOT NULL DEFAULT 0
    )");
}

// Fungsi untuk memperbarui harga sewa semua motor berdasarkan CC
function updateHargaSewaByCC($pdo, $cc) {
    $stmt = $pdo->prepare("SELECT harga_harian FROM tarif WHERE cc = ?");
    $stmt->execute([$cc]);
    $result = $stmt->fetch();
    
    if ($result && isset($result['harga_harian'])) {
        $harga_sewa = $result['harga_harian'];
        $stmt = $pdo->prepare("UPDATE motor SET harga_sewa = ? WHERE tipe_cc = ?");
        $stmt->execute([$harga_sewa, $cc]);
        return $stmt->rowCount();
    }
    return 0;
}

// Tambah tarif baru
if (isset($_POST['tambah_tarif'])) {
    $cc = $_POST['cc'];
    $harga_harian = $_POST['harga_harian'];
    $harga_mingguan = $_POST['harga_mingguan'];
    $harga_bulanan = $_POST['harga_bulanan'];
    
    $stmt = $pdo->prepare("INSERT INTO tarif (cc, harga_harian, harga_mingguan, harga_bulanan) VALUES (?, ?, ?, ?)");
    $stmt->execute([$cc, $harga_harian, $harga_mingguan, $harga_bulanan]);
    
    // Perbarui harga sewa motor dengan CC yang sama
    $updated = updateHargaSewaByCC($pdo, $cc);
    
    header("Location: tarif.php?success=add&updated=$updated");
    exit;
}

// Edit tarif
if (isset($_POST['edit_tarif'])) {
    $id = $_POST['id'];
    $cc = $_POST['cc'];
    $harga_harian = $_POST['harga_harian'];
    $harga_mingguan = $_POST['harga_mingguan'];
    $harga_bulanan = $_POST['harga_bulanan'];
    
    // Ambil CC lama untuk membandingkan
    $stmt = $pdo->prepare("SELECT cc FROM tarif WHERE id = ?");
    $stmt->execute([$id]);
    $tarif_lama = $stmt->fetch();
    $cc_lama = $tarif_lama ? $tarif_lama['cc'] : null;
    
    $stmt = $pdo->prepare("UPDATE tarif SET cc = ?, harga_harian = ?, harga_mingguan = ?, harga_bulanan = ? WHERE id = ?");
    $stmt->execute([$cc, $harga_harian, $harga_mingguan, $harga_bulanan, $id]);
    
    // Perbarui harga sewa motor dengan CC yang sama
    $updated = updateHargaSewaByCC($pdo, $cc);
    
    // Jika CC berubah, perbarui juga motor dengan CC lama
    if ($cc_lama && $cc_lama != $cc) {
        $stmt = $pdo->prepare("SELECT harga_harian FROM tarif WHERE cc = ?");
        $stmt->execute([$cc_lama]);
        $result = $stmt->fetch();
        
        if ($result && isset($result['harga_harian'])) {
            $harga_sewa = $result['harga_harian'];
            $stmt = $pdo->prepare("UPDATE motor SET harga_sewa = ? WHERE tipe_cc = ?");
            $stmt->execute([$harga_sewa, $cc_lama]);
            $updated += $stmt->rowCount();
        }
    }
    
    header("Location: tarif.php?success=update&updated=$updated");
    exit;
}

// Hapus tarif
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Ambil CC tarif yang akan dihapus
    $stmt = $pdo->prepare("SELECT cc FROM tarif WHERE id = ?");
    $stmt->execute([$id]);
    $tarif = $stmt->fetch();
    
    if ($tarif) {
        $cc = $tarif['cc'];
        
        // Hapus tarif
        $stmt = $pdo->prepare("DELETE FROM tarif WHERE id = ?");
        $stmt->execute([$id]);
        
        // Set harga sewa motor dengan CC tersebut menjadi 0
        $stmt = $pdo->prepare("UPDATE motor SET harga_sewa = 0 WHERE tipe_cc = ?");
        $stmt->execute([$cc]);
        $updated = $stmt->rowCount();
        
        header("Location: tarif.php?success=delete&updated=$updated");
        exit;
    }
    
    header("Location: tarif.php");
    exit;
}

// Ambil semua tarif
 $stmt = $pdo->query("SELECT * FROM tarif ORDER BY cc ASC");
 $tarifs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tarif Rental - MotorRental</title>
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
          <a class="nav-link active" href="tarif.php">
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
            <i class="bi bi-cash me-2"></i> Tarif Rental
        </h4>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTarifModal">
            <i class="bi bi-plus-circle me-1"></i> Tambah Tarif
        </button>
    </div>
    
    <div class="card dashboard-card">
        <div class="card-body p-0">
            <?php if (isset($_GET['success']) && $_GET['success'] == 'add'): ?>
                <div class="alert alert-success m-3">
                    <i class="bi bi-check-circle me-2"></i>Tarif berhasil ditambahkan! <?= $_GET['updated'] ?> motor berhasil diperbarui harganya.
                </div>
            <?php elseif (isset($_GET['success']) && $_GET['success'] == 'update'): ?>
                <div class="alert alert-success m-3">
                    <i class="bi bi-check-circle me-2"></i>Tarif berhasil diperbarui! <?= $_GET['updated'] ?> motor berhasil diperbarui harganya.
                </div>
            <?php elseif (isset($_GET['success']) && $_GET['success'] == 'delete'): ?>
                <div class="alert alert-success m-3">
                    <i class="bi bi-check-circle me-2"></i>Tarif berhasil dihapus! <?= $_GET['updated'] ?> motor berhasil diperbarui harganya.
                </div>
            <?php endif; ?>
            
            <?php if (count($tarifs) > 0): ?>
                <div class="table-container">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>CC</th>
                                <th>Harga Harian</th>
                                <th>Harga Mingguan</th>
                                <th>Harga Bulanan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tarifs as $tarif): ?>
                            <tr>
                                <td><?= $tarif['id'] ?></td>
                                <td><?= $tarif['cc'] ?> cc</td>
                                <td>Rp <?= number_format(isset($tarif['harga_harian']) ? $tarif['harga_harian'] : 0, 0, ',', '.') ?></td>
                                <td>Rp <?= number_format(isset($tarif['harga_mingguan']) ? $tarif['harga_mingguan'] : 0, 0, ',', '.') ?></td>
                                <td>Rp <?= number_format(isset($tarif['harga_bulanan']) ? $tarif['harga_bulanan'] : 0, 0, ',', '.') ?></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-warning" onclick="openEditModal(<?= $tarif['id'] ?>, '<?= $tarif['cc'] ?>', <?= isset($tarif['harga_harian']) ? $tarif['harga_harian'] : 0 ?>, <?= isset($tarif['harga_mingguan']) ? $tarif['harga_mingguan'] : 0 ?>, <?= isset($tarif['harga_bulanan']) ? $tarif['harga_bulanan'] : 0 ?>)">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <a href="tarif.php?delete=<?= $tarif['id'] ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Yakin hapus tarif ini? Harga sewa motor dengan CC ini akan menjadi 0.')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="bi bi-cash text-muted" style="font-size: 4rem;"></i>
                    <h4 class="mt-3">Belum ada data tarif rental</h4>
                    <p class="text-muted">Silakan tambahkan tarif rental untuk setiap CC motor</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Tambah Tarif -->
<div class="modal fade" id="addTarifModal" tabindex="-1" aria-labelledby="addTarifModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addTarifModalLabel">Tambah Tarif Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="tarif.php" method="post">
                    <div class="mb-3">
                        <label for="cc" class="form-label">CC Motor</label>
                        <input type="number" class="form-control" id="cc" name="cc" required>
                        <div class="form-text">Harga sewa motor dengan CC ini akan otomatis diperbarui</div>
                    </div>
                    <div class="mb-3">
                        <label for="harga_harian" class="form-label">Harga Sewa per Hari</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" class="form-control" id="harga_harian" name="harga_harian" min="0" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="harga_mingguan" class="form-label">Harga Sewa per Minggu</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" class="form-control" id="harga_mingguan" name="harga_mingguan" min="0" required>
                        </div>
                        <div class="form-text">Biasanya 6-7x harga harian</div>
                    </div>
                    <div class="mb-3">
                        <label for="harga_bulanan" class="form-label">Harga Sewa per Bulan</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" class="form-control" id="harga_bulanan" name="harga_bulanan" min="0" required>
                        </div>
                        <div class="form-text">Biasanya 20-30x harga harian</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah_tarif" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Container untuk modal edit tarif yang akan di-generate secara dinamis -->
<div id="editModalsContainer"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Fungsi untuk membuka modal edit
function openEditModal(id, cc, harga_harian, harga_mingguan, harga_bulanan) {
    // Buat HTML untuk modal
    let modalHtml = `
    <div class="modal fade" id="editTarifModal${id}" tabindex="-1" aria-labelledby="editTarifModalLabel${id}" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editTarifModalLabel${id}">Edit Tarif</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="tarif.php" method="post">
                        <input type="hidden" name="id" value="${id}">
                        <div class="mb-3">
                            <label for="cc_edit${id}" class="form-label">CC Motor</label>
                            <input type="number" class="form-control" id="cc_edit${id}" name="cc" value="${cc}" required>
                            <div class="form-text">Harga sewa motor dengan CC ini akan otomatis diperbarui</div>
                        </div>
                        <div class="mb-3">
                            <label for="harga_harian_edit${id}" class="form-label">Harga Sewa per Hari</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control" id="harga_harian_edit${id}" name="harga_harian" value="${harga_harian}" min="0" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="harga_mingguan_edit${id}" class="form-label">Harga Sewa per Minggu</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control" id="harga_mingguan_edit${id}" name="harga_mingguan" value="${harga_mingguan}" min="0" required>
                            </div>
                            <div class="form-text">Biasanya 6-7x harga harian</div>
                        </div>
                        <div class="mb-3">
                            <label for="harga_bulanan_edit${id}" class="form-label">Harga Sewa per Bulan</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control" id="harga_bulanan_edit${id}" name="harga_bulanan" value="${harga_bulanan}" min="0" required>
                            </div>
                            <div class="form-text">Biasanya 20-30x harga harian</div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" name="edit_tarif" class="btn btn-primary">Update</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    `;
    
    // Tambahkan modal ke container
    const container = document.getElementById('editModalsContainer');
    if (container) {
        container.innerHTML = modalHtml;
        
        // Tampilkan modal setelah ditambahkan ke DOM
        setTimeout(() => {
            const modalElement = document.getElementById(`editTarifModal${id}`);
            if (modalElement) {
                const modal = new bootstrap.Modal(modalElement);
                modal.show();
                
                // Hapus modal dari DOM setelah ditutup
                modalElement.addEventListener('hidden.bs.modal', function() {
                    modalElement.remove();
                });
            }
        }, 100);
    }
}
</script>
</body>
</html>