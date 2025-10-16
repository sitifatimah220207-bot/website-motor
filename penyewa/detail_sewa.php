<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'penyewa') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/database.php";

// Ambil ID penyewaan dari parameter URL
 $penyewaan_id = isset($_GET['id']) ? $_GET['id'] : '';

if (empty($penyewaan_id)) {
    echo '<div class="alert alert-danger">ID penyewaan tidak ditemukan.</div>';
    exit;
}

try {
    // Cek struktur tabel penyewaan
    $stmt = $pdo->query("DESCRIBE penyewaan");
    $penyewaan_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Cek struktur tabel motor
    $stmt = $pdo->query("DESCRIBE motor");
    $motor_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Cek struktur tabel transaksi
    $stmt = $pdo->query("DESCRIBE transaksi");
    $transaksi_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Cek struktur tabel tarif
    $stmt = $pdo->query("DESCRIBE tarif");
    $tarif_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Ambil data penyewaan dengan query yang aman
    $safe_columns_penyewaan = [];
    foreach ($penyewaan_columns as $column) {
        // Skip kolom yang mungkin bermasalah
        if (!in_array($column, ['bukti_pembayaran', 'bukti_ewallet'])) {
            $safe_columns_penyewaan[] = 'p.' . $column;
        }
    }
    
    if (empty($safe_columns_penyewaan)) {
        // Jika tidak ada kolom yang aman, gunakan kolom dasar
        $safe_columns_penyewaan = ['p.id', 'p.motor_id', 'p.tanggal_sewa', 'p.tanggal_kembali', 'p.lama_sewa', 'p.total_biaya', 'p.status', 'p.penyewa_id'];
    }
    
    $columns_select_penyewaan = implode(', ', $safe_columns_penyewaan);
    
    // Ambil data motor yang aman
    $safe_columns_motor = [];
    foreach ($motor_columns as $column) {
        $safe_columns_motor[] = 'm.' . $column;
    }
    $columns_select_motor = implode(', ', $safe_columns_motor);
    
    // Ambil data transaksi yang aman
    $safe_columns_transaksi = [];
    foreach ($transaksi_columns as $column) {
        // Skip kolom yang mungkin bermasalah
        if (!in_array($column, ['bukti_pembayaran', 'bukti_ewallet'])) {
            $safe_columns_transaksi[] = 't.' . $column;
        }
    }
    
    if (empty($safe_columns_transaksi)) {
        // Jika tidak ada kolom yang aman, gunakan kolom dasar
        $safe_columns_transaksi = ['t.id as transaksi_id', 't.status as status_transaksi', 't.total_bayar'];
    }
    
    $columns_select_transaksi = implode(', ', $safe_columns_transaksi);
    
    // Ambil data tarif yang aman
    $safe_columns_tarif = [];
    foreach ($tarif_columns as $column) {
        $safe_columns_tarif[] = 'tr.' . $column;
    }
    $columns_select_tarif = implode(', ', $safe_columns_tarif);
    
    $stmt = $pdo->prepare("
        SELECT $columns_select_penyewaan, $columns_select_motor, $columns_select_transaksi, $columns_select_tarif
        FROM penyewaan p
        JOIN motor m ON p.motor_id = m.id
        LEFT JOIN transaksi t ON p.id = t.penyewaan_id
        LEFT JOIN tarif tr ON m.tipe_cc = tr.cc
        WHERE p.id = ? AND p.penyewa_id = ?
    ");
    $stmt->execute([$penyewaan_id, $_SESSION['user']['id']]);
    $penyewaan = $stmt->fetch();
    
    if (!$penyewaan) {
        echo '<div class="alert alert-warning">Data penyewaan tidak ditemukan atau Anda tidak memiliki akses ke data ini.</div>';
        exit;
    }
    
    // Hitung lama sewa
    $tanggal_sewa = new DateTime($penyewaan['tanggal_sewa']);
    $tanggal_kembali = new DateTime($penyewaan['tanggal_kembali']);
    $lama_sewa = $tanggal_sewa->diff($tanggal_kembali)->days;
    
    // Hitung total bayar - gunakan nilai dari database jika ada
    $total_bayar = !empty($penyewaan['total_bayar']) ? $penyewaan['total_bayar'] : ($lama_sewa * $penyewaan['tarif_per_hari']);
    
} catch (PDOException $e) {
    echo '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    exit;
}
?>
<div class="row">
    <div class="col-md-8">
        <div class="card mb-3">
            <div class="card-header bg-white">
                <h5 class="mb-0">Informasi Penyewaan</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>ID Penyewaan:</strong> #<?= str_pad($penyewaan['id'], 5, '0', STR_PAD_LEFT) ?></p>
                        <p><strong>Tanggal Sewa:</strong> <?= date('d/m/Y', strtotime($penyewaan['tanggal_sewa'])) ?></p>
                        <p><strong>Tanggal Kembali:</strong> <?= date('d/m/Y', strtotime($penyewaan['tanggal_kembali'])) ?></p>
                        <p><strong>Lama Sewa:</strong> <?= $lama_sewa ?> hari</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Total Biaya:</strong> Rp <?= number_format($total_bayar, 0, ',', '.') ?></p>
                        <p><strong>Status Sewa:</strong> 
                            <span class="badge bg-<?= 
                                $penyewaan['status'] == 'aktif' ? 'success' : 
                                ($penyewaan['status'] == 'selesai' ? 'primary' : 
                                ($penyewaan['status'] == 'dibatalkan' ? 'danger' : 'secondary')) 
                            ?>">
                                <?= ucfirst(htmlspecialchars($penyewaan['status'])) ?>
                            </span>
                        </p>
                        <?php if (!empty($penyewaan['transaksi_id'])): ?>
                        <p><strong>Status Transaksi:</strong> 
                            <span class="badge bg-<?= 
                                $penyewaan['status_transaksi'] == 'Berhasil' ? 'success' : 
                                ($penyewaan['status_transaksi'] == 'Menunggu Pembayaran' ? 'warning' : 
                                ($penyewaan['status_transaksi'] == 'Menunggu Verifikasi' ? 'info' : 
                                ($penyewaan['status_transaksi'] == 'Ditolak' ? 'danger' : 'secondary'))) 
                            ?>">
                                <?= htmlspecialchars($penyewaan['status_transaksi']) ?>
                            </span>
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0">Informasi Motor</h5>
            </div>
            <div class="card-body">
                <?php 
                // Cek beberapa kemungkinan path gambar
                $foto_value = '';
                if (isset($penyewaan['photo'])) {
                    $foto_value = $penyewaan['photo'];
                }
                
                $image_paths = [
                    "../uploads/motor/" . $foto_value,
                    "../assets/images/motor/" . $foto_value,
                    "../images/motor/" . $foto_value
                ];
                
                $image_found = false;
                if (!empty($foto_value)) {
                    foreach ($image_paths as $path) {
                        if (file_exists($path)) {
                            echo '<img src="' . $path . '" class="img-fluid mb-3" alt="' . htmlspecialchars($penyewaan['merk'] ?? 'Motor') . '">';
                            $image_found = true;
                            break;
                        }
                    }
                }
                
                if (!$image_found) {
                    echo '<img src="../assets/images/no-image.png" class="img-fluid mb-3" alt="No Image">';
                }
                ?>
                <p><strong>Merk:</strong> <?= htmlspecialchars($penyewaan['merk'] ?? '-') ?></p>
                <p><strong>Tipe:</strong> <?= htmlspecialchars($penyewaan['tipe_cc'] ?? '-') ?> cc</p>
                <p><strong>Plat Nomor:</strong> <?= htmlspecialchars($penyewaan['no_plat'] ?? '-') ?></p>
                <p><strong>Tarif per Hari:</strong> Rp <?= number_format($penyewaan['tarif_per_hari'] ?? 0, 0, ',', '.') ?></p>
            </div>
        </div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header bg-white">
        <h5 class="mb-0">Bukti Pembayaran</h5>
    </div>
    <div class="card-body">
        <?php 
        // Cek apakah ada bukti pembayaran di tabel transaksi
        if (!empty($penyewaan['transaksi_id'])) {
            // Ambil data transaksi lengkap
            $stmt = $pdo->prepare("SELECT * FROM transaksi WHERE id = ?");
            $stmt->execute([$penyewaan['transaksi_id']]);
            $transaksi = $stmt->fetch();
            
            if ($transaksi) {
                // Cek kolom yang tersedia di tabel transaksi
                $bukti_pembayaran = '';
                $bukti_ewallet = '';
                
                foreach ($transaksi_columns as $column) {
                    if ($column == 'bukti_pembayaran' && !empty($transaksi[$column])) {
                        $bukti_pembayaran = $transaksi[$column];
                    }
                    if ($column == 'bukti_ewallet' && !empty($transaksi[$column])) {
                        $bukti_ewallet = $transaksi[$column];
                    }
                }
                
                if (!empty($bukti_pembayaran)) {
                    echo '<div class="alert alert-info">';
                    echo '<p class="mb-2"><strong>Bukti Transfer:</strong></p>';
                    echo '<img src="../uploads/bukti_pembayaran/' . $bukti_pembayaran . '" class="img-thumbnail" alt="Bukti Transfer" style="max-height: 200px;">';
                    echo '</div>';
                } elseif (!empty($bukti_ewallet)) {
                    echo '<div class="alert alert-info">';
                    echo '<p class="mb-2"><strong>Bukti E-Wallet:</strong></p>';
                    echo '<img src="../uploads/bukti_ewallet/' . $bukti_ewallet . '" class="img-thumbnail" alt="Bukti E-Wallet" style="max-height: 200px;">';
                    echo '</div>';
                } else {
                    echo '<div class="alert alert-warning">';
                    echo '<i class="bi bi-exclamation-triangle me-2"></i>';
                    echo 'Belum ada bukti pembayaran yang diupload.';
                    echo '</div>';
                }
            } else {
                echo '<div class="alert alert-warning">';
                echo '<i class="bi bi-exclamation-triangle me-2"></i>';
                echo 'Data transaksi tidak ditemukan.';
                echo '</div>';
            }
        } else {
            echo '<div class="alert alert-warning">';
            echo '<i class="bi bi-exclamation-triangle me-2"></i>';
            echo 'Belum ada transaksi untuk penyewaan ini.';
            echo '</div>';
        }
        ?>
    </div>
</div>

<div class="mt-4">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
    <?php if ($penyewaan['status'] == 'aktif'): ?>
        <a href="pengembalian.php?id=<?= $penyewaan['id'] ?>" class="btn btn-success">
            <i class="bi bi-arrow-return-left me-1"></i> Kembalikan Motor
        </a>
    <?php endif; ?>
    
    <?php if (!empty($penyewaan['transaksi_id']) && $penyewaan['status_transaksi'] == 'Menunggu Pembayaran'): ?>
        <a href="transaksi.php?id=<?= $penyewaan['transaksi_id'] ?>" class="btn btn-info">
            <i class="bi bi-credit-card me-1"></i> Lakukan Pembayaran
        </a>
    <?php endif; ?>
</div>