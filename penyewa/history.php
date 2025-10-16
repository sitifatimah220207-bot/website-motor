<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'penyewa') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

$penyewa_id = $_SESSION['user']['id'];

// Ambil semua penyewaan penyewa ini
$stmt = $pdo->prepare("
    SELECT p.*, m.merk, m.tipe_cc, m.no_plat, t.metode_pembayaran, t.status AS status_pembayaran
    FROM penyewaan p
    JOIN motor m ON p.motor_id = m.id
    LEFT JOIN transaksi t ON p.id = t.pemesanan_id
    WHERE p.penyewa_id = ?
    ORDER BY p.tanggal_mulai DESC
");
$stmt->execute([$penyewa_id]);
$penyewaan = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Penyewaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <h2>Riwayat Penyewaan</h2>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?= $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <?php if (count($penyewaan) === 0): ?>
        <div class="alert alert-info">Belum ada riwayat penyewaan.</div>
    <?php else: ?>
        <table class="table table-bordered table-striped mt-3">
            <thead>
                <tr>
                    <th>Motor</th>
                    <th>No. Plat</th>
                    <th>Tanggal Mulai</th>
                    <th>Tanggal Selesai</th>
                    <th>Tipe Durasi</th>
                    <th>Harga</th>
                    <th>Status Sewa</th>
                    <th>Status Pembayaran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($penyewaan as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['merk']); ?> - <?= htmlspecialchars($p['tipe_cc']); ?> cc</td>
                        <td><?= htmlspecialchars($p['no_plat']); ?></td>
                        <td><?= htmlspecialchars($p['tanggal_mulai']); ?></td>
                        <td><?= htmlspecialchars($p['tanggal_selesai']); ?></td>
                        <td><?= htmlspecialchars($p['tipe_durasi']); ?></td>
                        <td>Rp <?= number_format($p['harga'], 0, ',', '.'); ?></td>
                        <td><?= htmlspecialchars($p['status']); ?></td>
                        <td><?= $p['status_pembayaran'] ?? 'Belum Bayar'; ?></td>
                        <td>
                            <?php if ($p['status'] == 'Pending' && !isset($p['status_pembayaran'])): ?>
                                <a href="payment.php?id=<?= $p['id']; ?>" class="btn btn-sm btn-primary">Bayar</a>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <a href="booking.php" class="btn btn-success">Pesan Motor Lagi</a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
