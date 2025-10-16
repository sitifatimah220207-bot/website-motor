<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

$nama = $_SESSION['user']['nama'];

// Ambil semua user kecuali admin sendiri
$stmt = $pdo->query("SELECT * FROM users WHERE role != 'admin'");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Users - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="card shadow-lg p-4">
        <h2>Kelola Users</h2>
        <p>Admin dapat menambah, edit, atau hapus user.</p>

        <a href="user_add.php" class="btn btn-primary mb-3">+ Tambah User</a>

        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $u): ?>
                <tr>
                    <td><?= htmlspecialchars($u['nama']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><?= htmlspecialchars($u['role']) ?></td>
                    <td>
                        <a href="user_edit.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                        <a href="user_delete.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus user ini?')">Hapus</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(count($users)==0): ?>
                <tr>
                    <td colspan="4" class="text-center">Belum ada user.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <a href="admin.php" class="btn btn-secondary mt-3">Kembali ke Das
