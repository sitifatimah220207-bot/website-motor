<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'penyewa') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['sewa'])) {
    $motor_id = $_POST['motor_id'];
    $tanggal_sewa = $_POST['tanggal_sewa'];
    $tanggal_kembali = $_POST['tanggal_kembali'];
    $metode_pembayaran = $_POST['metode_pembayaran'];
    
    // Hitung lama sewa dalam hari
    $tanggal_sewa_obj = new DateTime($tanggal_sewa);
    $tanggal_kembali_obj = new DateTime($tanggal_kembali);
    $interval = $tanggal_sewa_obj->diff($tanggal_kembali_obj);
    $lama_sewa = $interval->days;
    
    // Ambil harga sewa motor
    $stmt = $pdo->prepare("SELECT harga_sewa FROM motor WHERE id = ?");
    $stmt->execute([$motor_id]);
    $motor = $stmt->fetch();
    $harga_sewa = $motor['harga_sewa'];
    
    // Hitung total biaya
    $total_biaya = $harga_sewa * $lama_sewa;
    
    // Proses upload bukti pembayaran jika ada
    $bukti_pembayaran = '';
    $bukti_ewallet = '';
    
    if ($metode_pembayaran == 'transfer' && isset($_FILES['bukti_pembayaran']) && $_FILES['bukti_pembayaran']['error'] == 0) {
        $target_dir = "../uploads/bukti_pembayaran/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $bukti_pembayaran = time() . '_' . basename($_FILES["bukti_pembayaran"]["name"]);
        $target_file = $target_dir . $bukti_pembayaran;
        
        // Cek apakah file adalah gambar
        $check = getimagesize($_FILES["bukti_pembayaran"]["tmp_name"]);
        if($check !== false) {
            if (move_uploaded_file($_FILES["bukti_pembayaran"]["tmp_name"], $target_file)) {
                // File berhasil diupload
            } else {
                $_SESSION['error'] = "Maaf, terjadi kesalahan saat mengupload file.";
                header("Location: sewa_motor.php");
                exit;
            }
        } else {
            $_SESSION['error'] = "File yang diupload bukan gambar.";
            header("Location: sewa_motor.php");
            exit;
        }
    }
    
    // Proses upload bukti e-wallet jika ada
    if ($metode_pembayaran == 'ewallet' && isset($_FILES['bukti_ewallet']) && $_FILES['bukti_ewallet']['error'] == 0) {
        $target_dir = "../uploads/bukti_ewallet/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $bukti_ewallet = time() . '_' . basename($_FILES["bukti_ewallet"]["name"]);
        $target_file = $target_dir . $bukti_ewallet;
        
        // Cek apakah file adalah gambar
        $check = getimagesize($_FILES["bukti_ewallet"]["tmp_name"]);
        if($check !== false) {
            if (move_uploaded_file($_FILES["bukti_ewallet"]["tmp_name"], $target_file)) {
                // File berhasil diupload
            } else {
                $_SESSION['error'] = "Maaf, terjadi kesalahan saat mengupload file.";
                header("Location: sewa_motor.php");
                exit;
            }
        } else {
            $_SESSION['error'] = "File yang diupload bukan gambar.";
            header("Location: sewa_motor.php");
            exit;
        }
    }
    
    // Perbaikan: Gunakan flag untuk melacak status transaksi
    $transactionActive = false;
    
    try {
        // Mulai transaksi
        $pdo->beginTransaction();
        $transactionActive = true;
        
        // Simpan data penyewaan
        $stmt = $pdo->prepare("INSERT INTO penyewaan (motor_id, penyewa_id, tanggal_sewa, tanggal_kembali, lama_sewa, total_biaya, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $motor_id,
            $_SESSION['user']['id'],
            $tanggal_sewa,
            $tanggal_kembali,
            $lama_sewa,
            $total_biaya,
            'pending'
        ]);
        
        $penyewaan_id = $pdo->lastInsertId();
        
        // Update status motor menjadi 'disewa'
        $stmt = $pdo->prepare("UPDATE motor SET status = 'disewa' WHERE id = ?");
        $stmt->execute([$motor_id]);
        
        // Simpan data transaksi - PERBAIKI SESUAI STRUKTUR TABEL
        $stmt = $pdo->prepare("INSERT INTO transaksi (penyewaan_id, penyewa_id, motor_id, tanggal_transaksi, total_bayar, metode_pembayaran, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $penyewaan_id,
            $_SESSION['user']['id'],
            $motor_id,
            date('Y-m-d H:i:s'),
            $total_biaya,
            $metode_pembayaran,
            'Menunggu Verifikasi'
        ]);
        
        // Jika ada bukti pembayaran, simpan ke tabel terpisah
        if (!empty($bukti_pembayaran) || !empty($bukti_ewallet)) {
            // Cek apakah tabel bukti_pembayaran ada
            try {
                $stmt = $pdo->prepare("SHOW TABLES LIKE 'bukti_pembayaran'");
                $stmt->execute();
                $tableExists = $stmt->fetch();
                
                if (!$tableExists) {
                    // Jika tabel tidak ada, buat tabel baru
                    $pdo->exec("CREATE TABLE bukti_pembayaran (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        transaksi_id INT NOT NULL,
                        jenis ENUM('transfer', 'ewallet') NOT NULL,
                        nama_file VARCHAR(255) NOT NULL,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (transaksi_id) REFERENCES transaksi(id) ON DELETE CASCADE
                    )");
                }
                
                // Simpan bukti pembayaran
                if (!empty($bukti_pembayaran)) {
                    $stmt = $pdo->prepare("INSERT INTO bukti_pembayaran (transaksi_id, jenis, nama_file) VALUES (?, 'transfer', ?)");
                    $stmt->execute([$penyewaan_id, $bukti_pembayaran]);
                }
                
                if (!empty($bukti_ewallet)) {
                    $stmt = $pdo->prepare("INSERT INTO bukti_pembayaran (transaksi_id, jenis, nama_file) VALUES (?, 'ewallet', ?)");
                    $stmt->execute([$penyewaan_id, $bukti_ewallet]);
                }
            } catch (PDOException $e) {
                // Abaikan error jika tabel tidak bisa dibuat
                error_log("Error creating bukti_pembayaran table: " . $e->getMessage());
            }
        }
        
        // Commit transaksi
        $pdo->commit();
        $transactionActive = false;
        
        $_SESSION['success'] = "Penyewaan berhasil! Silakan tunggu verifikasi dari admin.";
        header("Location: riwayat_sewa.php");
        exit;
    } catch (PDOException $e) {
        // Perbaikan: Cek apakah transaksi masih aktif sebelum rollback
        if ($transactionActive && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header("Location: sewa_motor.php");
        exit;
    } catch (Exception $e) {
        // Perbaikan: Tangkap semua jenis exception
        if ($transactionActive && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header("Location: sewa_motor.php");
        exit;
    }
} else {
    header("Location: sewa_motor.php");
    exit;
}
?>