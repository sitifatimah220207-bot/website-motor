<?php
include "../config/database.php";

try {
    // Buat tabel tarif
    $pdo->exec("CREATE TABLE IF NOT EXISTS tarif (
        id INT(11) PRIMARY KEY AUTO_INCREMENT,
        cc VARCHAR(10) NOT NULL,
        tarif_per_hari INT(11) NOT NULL,
        tarif_per_jam INT(11) NOT NULL
    )");
    
    // Buat tabel penyewaan
    $pdo->exec("CREATE TABLE IF NOT EXISTS penyewaan (
        id INT(11) PRIMARY KEY AUTO_INCREMENT,
        penyewa_id INT(11) NOT NULL,
        motor_id INT(11) NOT NULL,
        tanggal_sewa DATE NOT NULL,
        tanggal_kembali DATE NOT NULL,
        durasi INT(11) NOT NULL,
        status ENUM('Menunggu', 'Disetujui', 'Ditolak', 'Selesai') DEFAULT 'Menunggu',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (penyewa_id) REFERENCES users(id),
        FOREIGN KEY (motor_id) REFERENCES motor(id)
    )");
    
    // Buat tabel transaksi
    $pdo->exec("CREATE TABLE IF NOT EXISTS transaksi (
        id INT(11) PRIMARY KEY AUTO_INCREMENT,
        penyewaan_id INT(11) NOT NULL,
        penyewa_id INT(11) NOT NULL,
        motor_id INT(11) NOT NULL,
        tanggal_transaksi DATETIME NOT NULL,
        total_bayar INT(11) NOT NULL,
        metode_pembayaran VARCHAR(50) NOT NULL,
        status ENUM('Pending', 'Berhasil', 'Gagal') DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (penyewaan_id) REFERENCES penyewaan(id),
        FOREIGN KEY (penyewa_id) REFERENCES users(id),
        FOREIGN KEY (motor_id) REFERENCES motor(id)
    )");
    
    // Insert data tarif awal jika belum ada
    $checkTarif = $pdo->query("SELECT COUNT(*) FROM tarif")->fetchColumn();
    if ($checkTarif == 0) {
        $pdo->exec("INSERT INTO tarif (cc, tarif_per_hari, tarif_per_jam) VALUES
            ('100', 75000, 10000),
            ('125', 85000, 12000),
            ('150', 95000, 15000)");
    }
    
    echo "Semua tabel berhasil dibuat!<br>";
    echo "<a href='admin.php'>Kembali ke Dashboard</a>";
    
} catch (PDOException $e) {
    die("Error creating tables: " . $e->getMessage());
}
?>