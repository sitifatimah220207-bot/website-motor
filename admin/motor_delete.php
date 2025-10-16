<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

// Cek apakah ada id motor dari query string
if (!isset($_GET['id'])) {
    header("Location: admin.php");
    exit;
}

$motor_id = $_GET['id'];

// Ambil data motor untuk mengetahui file yang akan dihapus
$stmt = $pdo->prepare("SELECT photo, dokumen_kepemilikan FROM motor WHERE id = ?");
$stmt->execute([$motor_id]);
$motor = $stmt->fetch();

if (!$motor) {
    die("Motor tidak ditemukan.");
}

// Hapus file foto motor jika ada
if (!empty($motor['photo'])) {
    $photoPath = "../uploads/motor/" . $motor['photo'];
    if (file_exists($photoPath)) {
        unlink($photoPath);
    }
}

// Hapus file dokumen kepemilikan jika ada
if (!empty($motor['dokumen_kepemilikan'])) {
    $dokPath = "../uploads/dokumen/" . $motor['dokumen_kepemilikan'];
    if (file_exists($dokPath)) {
        unlink($dokPath);
    }
}

// Hapus motor dari database
$stmt = $pdo->prepare("DELETE FROM motor WHERE id = ?");
$stmt->execute([$motor_id]);

// Redirect ke halaman admin
header("Location: admin.php");
exit;
