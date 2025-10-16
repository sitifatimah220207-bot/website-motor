<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$nama = $_SESSION['user']['nama'];
include "../config/database.php";

// Ambil semua motor dengan status Pending
$stmt = $pdo->query("SELECT m.*, u.nama AS pemilik_nama FROM motor m
                     JOIN users u ON m.pemilik_id = u.id
                     WHERE m.status='Pending'");
$motors = $stmt->fetchAll();

// Verifikasi motor
if (isset($_GET['id'])) {
    $motor_id = $_GET['id'];

    // Update status motor menjadi Tersedia setelah diverifikasi
    $stmt = $pdo->prepare("UPDATE motor SET status='Tersedia' WHERE id=?");
    $stmt->execute([$motor_id]);
    header("Location: verifikasi_motor.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Verifikasi Motor - Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container-fluid">
    <a class="navbar-brand" href="admin.php">MotorRental - Admin</a>
  </div>
</nav>

<div class="container py-5">
    <h2>Motor yang perlu diverifikasi</h2>
    <table class="table table-bordered table-striped mt-3">
        <thead>
            <tr>
                <th>Pemilik</th>
                <th>Merk</th>
                <th>CC</th>
                <th>No. Plat</th>
                <th>Status</th>
                <th>Foto</th>
                <th>Dokumen</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($motors as $m): ?>
            <tr>
                <td><?= htmlspecialchars($m['pemilik_nama']) ?></td>
                <td><?= htmlspecialchars($m['merk']) ?></td>
                <td><?= htmlspecialchars($m['tipe_cc']) ?> cc</td>
                <td><?= htmlspecialchars($m['no_plat']) ?></td>
                <td><?= htmlspecialchars($m['status']) ?></td>
                <td>
                    <?php if (!empty($m['photo'])): ?>
                        <img src="../uploads/motor/<?= htmlspecialchars($m['photo']) ?>" width="100">
                    <?php else: ?>
                        <span class="text-muted">Belum ada foto</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (!empty($m['dokumen_kepemilikan'])): ?>
                        <a href="../uploads/dokumen/<?= htmlspecialchars($m['dokumen_kepemilikan']) ?>" target="_blank">Lihat</a>
                    <?php else: ?>
                        <span class="text-muted">Belum ada dokumen</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="verifikasi_motor.php?id=<?= $m['id'] ?>" class="btn btn-success btn-sm">Verifikasi</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>
