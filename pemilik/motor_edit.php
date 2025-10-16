<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'pemilik') {
    header("Location: ../auth/login.php");
    exit;
}
include "../config/database.php";

$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM motor WHERE id = ?");
$stmt->execute([$id]);
$motor = $stmt->fetch();

if (!$motor) {
    die("Motor tidak ditemukan!");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $merk = $_POST['merk'];
    $tipe_cc = $_POST['tipe_cc'];
    $no_plat = $_POST['no_plat'];
    $status = $_POST['status'];

    // Default gunakan data lama
    $photo   = $motor['photo'];
    $dokumen = $motor['dokumen_kepemilikan'];

    // Upload foto baru (jika ada)
    if (!empty($_FILES['photo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png'])) {
            $photo = time() . "_motor." . $ext;
            move_uploaded_file($_FILES['photo']['tmp_name'], "../uploads/motor/" . $photo);

            // Hapus foto lama
            if ($motor['photo'] && file_exists("../uploads/motor/" . $motor['photo'])) {
                unlink("../uploads/motor/" . $motor['photo']);
            }
        }
    }

    // Upload dokumen baru (jika ada)
    if (!empty($_FILES['dokumen']['name'])) {
        $ext = strtolower(pathinfo($_FILES['dokumen']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','pdf'])) {
            $dokumen = time() . "_dokumen." . $ext;
            move_uploaded_file($_FILES['dokumen']['tmp_name'], "../uploads/dokumen/" . $dokumen);

            // Hapus dokumen lama
            if ($motor['dokumen_kepemilikan'] && file_exists("../uploads/dokumen/" . $motor['dokumen_kepemilikan'])) {
                unlink("../uploads/dokumen/" . $motor['dokumen_kepemilikan']);
            }
        }
    }

    $stmt = $pdo->prepare("UPDATE motor SET merk=?, tipe_cc=?, no_plat=?, status=?, photo=?, dokumen_kepemilikan=? WHERE id=?");
    if ($stmt->execute([$merk, $tipe_cc, $no_plat, $status, $photo, $dokumen, $id])) {
        header("Location: pemilik.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Edit Motor</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script>
    function previewFoto(event) {
      const imgPreview = document.getElementById('preview');
      imgPreview.src = URL.createObjectURL(event.target.files[0]);
      imgPreview.style.display = "block";
    }
  </script>
</head>
<body class="bg-light d-flex align-items-center justify-content-center vh-100">
<div class="card p-4 shadow-lg" style="width: 500px;">
  <h3 class="mb-3">Edit Motor</h3>
  <form method="POST" enctype="multipart/form-data">
    <div class="mb-3">
      <label class="form-label">Merk</label>
      <input type="text" name="merk" class="form-control" value="<?= htmlspecialchars($motor['merk']) ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Tipe CC</label>
      <select name="tipe_cc" class="form-select">
        <option value="100" <?= $motor['tipe_cc']=='100'?'selected':'' ?>>100 cc</option>
        <option value="125" <?= $motor['tipe_cc']=='125'?'selected':'' ?>>125 cc</option>
        <option value="150" <?= $motor['tipe_cc']=='150'?'selected':'' ?>>150 cc</option>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">No. Plat</label>
      <input type="text" name="no_plat" class="form-control" value="<?= htmlspecialchars($motor['no_plat']) ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Status</label>
      <select name="status" class="form-select">
        <option value="tersedia" <?= $motor['status']=='tersedia'?'selected':'' ?>>Tersedia</option>
        <option value="disewa" <?= $motor['status']=='disewa'?'selected':'' ?>>Disewa</option>
        <option value="perawatan" <?= $motor['status']=='perawatan'?'selected':'' ?>>Perawatan</option>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Foto Motor</label>
      <input type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png" onchange="previewFoto(event)">
      <?php if ($motor['photo']): ?>
        <p class="mt-2">Foto saat ini:</p>
        <img src="../uploads/motor/<?= htmlspecialchars($motor['photo']) ?>" width="150">
      <?php endif; ?>
      <img id="preview" src="#" alt="Preview Foto Baru" style="display:none; margin-top:10px; max-width:100%; height:auto;">
    </div>
    <div class="mb-3">
      <label class="form-label">Dokumen Kepemilikan</label>
      <input type="file" name="dokumen" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
      <?php if ($motor['dokumen_kepemilikan']): ?>
        <p class="mt-2">Dokumen saat ini: 
          <a href="../uploads/dokumen/<?= htmlspecialchars($motor['dokumen_kepemilikan']) ?>" target="_blank">Lihat Dokumen</a>
        </p>
      <?php endif; ?>
    </div>
    <button type="submit" class="btn btn-success">Update</button>
    <a href="pemilik.php" class="btn btn-secondary">Batal</a>
  </form>
</div>
</body>
</html>
