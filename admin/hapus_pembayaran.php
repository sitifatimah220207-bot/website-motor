<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    try {
        // Hapus data pembayaran
        $stmt = $pdo->prepare("DELETE FROM transaksi WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success'] = "Data pembayaran berhasil dihapus!";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
}

header("Location: pembayaran.php");
exit;
?>