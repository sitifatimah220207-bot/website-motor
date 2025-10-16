<?php
include '../config/database.php';

 $penyewaan_id = $_GET['id'] ?? null;
 $status = $_GET['status'] ?? null;

if (!$penyewaan_id || !in_array($status, ['diterima', 'ditolak'])) {
    die("Parameter tidak valid!");
}

// Update status penyewaan
 $update = $pdo->prepare("UPDATE penyewaan SET status = ? WHERE id = ?");
 $update->execute([$status, $penyewaan_id]);

// Redirect kembali ke halaman penyewaan
header("Location: penyewaan.php?status=updated");
exit();
?>