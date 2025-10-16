<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'penyewa') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

$penyewa_id = $_SESSION['user']['id'];

// Ambil semua motor yang sudah diverifikasi admin
$stmt = $pdo->prepare("SELECT m.*, u.nama AS pemilik_nama 
                       FROM motor m
                       JOIN users u ON m.pemilik_id = u.id
                       WHERE m.status = 'Terverifikasi'");
$stmt->execute();
$motors = $stmt->fetchAll();

// Proses submit booking
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $motor_id = $_POST['motor_id'];
    $tanggal_mulai = $_POST['tanggal_mulai'];
    $tanggal_selesai = $_POST['tanggal_selesai'];

    // Hitung durasi dan tipe sewa (misal harian)
    $start = new DateTime($tanggal_mulai);
    $end   = new DateTime($tanggal_selesai);
    $diff  = $start->diff($end)->days + 1; // +1 supaya termasuk hari pertama

    // Ambil tarif harian motor
    $stmtTarif = $pdo->prepare("SELECT tarif_harian FROM tarif_rental WHERE motor_id = ?");
    $stmtTarif->execute([$motor_id]);
    $tarif = $stmtTarif->fetch();
    $harga = $diff * $tarif['tarif_harian'];

    // Insert ke tabel penyewaan
    $stmtInsert = $pdo->prepare("INSERT INTO penyewaan (penyewa_id, motor_id, tanggal_mulai, tanggal_selesai, tipe_durasi, harga, status)
                                 VALUES (?, ?, ?, ?, ?, ?, 'Pending')");
    $stmtInsert->execute([$penyewa_id, $motor_id, $tanggal_mulai, $tanggal_selesai, 'Harian', $harga]);

    $_SESSION['success'] = "Motor berhasil dipesan. Silakan lanjut ke pembayaran.";
    header("Location: history.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Booking Motor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <h2>Booking Motor</h2>
    <p>Pilih motor yang ingin disewa:</p>

    <?php if (count($motors) === 0): ?>
        <div class="alert alert-info">Belum ada motor yang tersedia.</div>
    <?php endif; ?>

    <div class="row g-3">
        <?php foreach ($motors as $m): ?>
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <?php if (!empty($m['photo'])): ?>
                    <img src="../uploads/motor/<?= htmlspecialchars($m['photo']); ?>" class="card-img-top" alt="Motor">
                <?php endif; ?>
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title"><?= htmlspecialchars($m['merk']); ?> - <?= htmlspecialchars($m['tipe_cc']); ?> cc</h5>
                    <p class="card-text">
                        No. Plat: <?= htmlspecialchars($m['no_plat']); ?><br>
                        Pemilik: <?= htmlspecialchars($m['pemilik_nama']); ?>
                    </p>
                    <form method="POST" class="mt-auto">
                        <input type="hidden" name="motor_id" value="<?= $m['id']; ?>">
                        <div class="mb-2">
                            <label class="form-label">Tanggal Mulai</label>
                            <input type="date" name="tanggal_mulai" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Tanggal Selesai</label>
                            <input type="date" name="tanggal_selesai" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Pesan Sekarang</button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
