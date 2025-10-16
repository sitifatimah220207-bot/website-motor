<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

// Ambil semua user
$stmt = $pdo->prepare("SELECT * FROM users ORDER BY id DESC");
$stmt->execute();
$users = $stmt->fetchAll();

// Hapus user
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Cek apakah user yang akan dihapus bukan admin yang sedang login
    if ($id != $_SESSION['user']['id']) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        
        header("Location: users.php?success=delete");
        exit;
    } else {
        header("Location: users.php?error=self");
        exit;
    }
}

// Edit user
if (isset($_POST['edit'])) {
    $id = $_POST['id'];
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $no_tlpn = $_POST['no_tlpn'];
    $role = $_POST['role'];
    
    $stmt = $pdo->prepare("UPDATE users SET nama = ?, email = ?, no_tlpn = ?, role = ? WHERE id = ?");
    $stmt->execute([$nama, $email, $no_tlpn, $role, $id]);
    
    header("Location: users.php?success=edit");
    exit;
}

// Tambah user
if (isset($_POST['add'])) {
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $no_tlpn = $_POST['no_tlpn'];
    $role = $_POST['role'];
    
    // Hash password menggunakan MD5 (sesuai dengan database)
    $hashed_password = md5($password);
    
    $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, no_tlpn, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$nama, $email, $hashed_password, $no_tlpn, $role]);
    
    header("Location: users.php?success=add");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Users - MotorRental</title>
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
          <a class="nav-link active" href="users.php">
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
    <div class="card dashboard-card">
        <div class="card-header bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <h4 class="section-title mb-0">
                    <i class="bi bi-people me-2"></i> Data Users
                </h4>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                    <i class="bi bi-plus-circle me-1"></i> Tambah User
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <?php if (isset($_GET['success']) && $_GET['success'] == 'add'): ?>
                <div class="alert alert-success m-3">
                    <i class="bi bi-check-circle me-2"></i>User berhasil ditambahkan!
                </div>
            <?php elseif (isset($_GET['success']) && $_GET['success'] == 'edit'): ?>
                <div class="alert alert-success m-3">
                    <i class="bi bi-check-circle me-2"></i>User berhasil diperbarui!
                </div>
            <?php elseif (isset($_GET['success']) && $_GET['success'] == 'delete'): ?>
                <div class="alert alert-success m-3">
                    <i class="bi bi-check-circle me-2"></i>User berhasil dihapus!
                </div>
            <?php elseif (isset($_GET['error']) && $_GET['error'] == 'self'): ?>
                <div class="alert alert-danger m-3">
                    <i class="bi bi-exclamation-triangle me-2"></i>Anda tidak dapat menghapus akun Anda sendiri!
                </div>
            <?php endif; ?>
            
            <div class="table-container">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>No. Telepon</th>
                            <th>Role</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= $user['id'] ?></td>
                            <td><?= htmlspecialchars($user['nama']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td><?= htmlspecialchars($user['no_tlpn'] ?: '-') ?></td>
                            <td>
                                <span class="badge bg-<?= $user['role'] == 'admin' ? 'danger' : ($user['role'] == 'pemilik' ? 'primary' : 'info') ?>">
                                    <?= ucfirst($user['role']) ?>
                                </span>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-warning me-2 edit-user-btn" 
                                    data-id="<?= $user['id'] ?>" 
                                    data-nama="<?= htmlspecialchars($user['nama']) ?>" 
                                    data-email="<?= htmlspecialchars($user['email']) ?>" 
                                    data-no_tlpn="<?= htmlspecialchars($user['no_tlpn']) ?>" 
                                    data-role="<?= $user['role'] ?>">
                                    <i class="bi bi-pencil me-1"></i> Edit
                                </button>
                                <?php if ($user['id'] != $_SESSION['user']['id']): ?>
                                <a href="users.php?delete=<?= $user['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus user ini?')">
                                    <i class="bi bi-trash me-1"></i> Hapus
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah User -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addUserModalLabel">Tambah User Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="users.php" id="addForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="namaAdd" class="form-label">Nama</label>
                        <input type="text" class="form-control" id="namaAdd" name="nama" required>
                    </div>
                    <div class="mb-3">
                        <label for="emailAdd" class="form-label">Email</label>
                        <input type="email" class="form-control" id="emailAdd" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="passwordAdd" class="form-label">Password</label>
                        <input type="password" class="form-control" id="passwordAdd" name="password" required>
                    </div>
                    <div class="mb-3">
                        <label for="no_tlpnAdd" class="form-label">No. Telepon</label>
                        <input type="text" class="form-control" id="no_tlpnAdd" name="no_tlpn">
                    </div>
                    <div class="mb-3">
                        <label for="roleAdd" class="form-label">Role</label>
                        <select class="form-select" id="roleAdd" name="role" required>
                            <option value="">Pilih role</option>
                            <option value="admin">Admin</option>
                            <option value="pemilik">Pemilik</option>
                            <option value="penyewa">Penyewa</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="add" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit User (Single Modal) -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editUserModalLabel">Edit User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="users.php" id="editForm">
                <div class="modal-body">
                    <input type="hidden" name="id" id="editUserId">
                    <div class="mb-3">
                        <label for="editNama" class="form-label">Nama</label>
                        <input type="text" class="form-control" id="editNama" name="nama" required>
                    </div>
                    <div class="mb-3">
                        <label for="editEmail" class="form-label">Email</label>
                        <input type="email" class="form-control" id="editEmail" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="editNoTlpn" class="form-label">No. Telepon</label>
                        <input type="text" class="form-control" id="editNoTlpn" name="no_tlpn">
                    </div>
                    <div class="mb-3">
                        <label for="editRole" class="form-label">Role</label>
                        <select class="form-select" id="editRole" name="role" required>
                            <option value="admin">Admin</option>
                            <option value="pemilik">Pemilik</option>
                            <option value="penyewa">Penyewa</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="edit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Handle edit user button clicks
        const editButtons = document.querySelectorAll('.edit-user-btn');
        editButtons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const nama = this.getAttribute('data-nama');
                const email = this.getAttribute('data-email');
                const no_tlpn = this.getAttribute('data-no_tlpn');
                const role = this.getAttribute('data-role');
                
                // Set form values
                document.getElementById('editUserId').value = id;
                document.getElementById('editNama').value = nama;
                document.getElementById('editEmail').value = email;
                document.getElementById('editNoTlpn').value = no_tlpn;
                document.getElementById('editRole').value = role;
                
                // Show modal
                const editModal = new bootstrap.Modal(document.getElementById('editUserModal'));
                editModal.show();
            });
        });
        
        // Reset modal ketika ditutup
        const modals = document.querySelectorAll('.modal');
        modals.forEach(function(modal) {
            modal.addEventListener('hidden.bs.modal', function() {
                const form = modal.querySelector('form');
                if (form) {
                    form.reset();
                }
            });
        });
    });
</script>
</body>
</html>