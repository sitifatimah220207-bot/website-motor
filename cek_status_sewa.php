<?php
include "config/database.php";

try {
    // Update status penyewaan yang sudah melewati tanggal kembali
    $stmt = $pdo->prepare("UPDATE penyewaan p 
                            JOIN motor m ON p.id_motor = m.id 
                            SET p.status = 'selesai', m.status = 'tersedia' 
                            WHERE p.status = 'disewa' AND p.tanggal_kembali < CURDATE()");
    $stmt->execute();
    
    echo "Status penyewaan berhasil diperbarui.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>