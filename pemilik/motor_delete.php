<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'pemilik') {
    header("Location: ../auth/login.php");
    exit;
}
include "../config/database.php";

$id = $_GET['id'];
$stmt = $pdo->prepare("DELETE FROM motor WHERE id = ?");
$stmt->execute([$id]);

header("Location: pemilik.php");
exit;
