<?php
include "../config/database.php";

// Ganti dengan email yang ingin dicek
$email = "admin@example.com"; // Ganti dengan email yang ada di database Anda

// Ambil data user
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    echo "<h3>Data User:</h3>";
    echo "<pre>";
    print_r($user);
    echo "</pre>";
    
    // Contoh password untuk dicek
    $password_to_check = "admin123"; // Ganti dengan password yang ingin dicek
    
    echo "<h3>Verifikasi Password:</h3>";
    if (password_verify($password_to_check, $user['password'])) {
        echo "Password '$password_to_check' cocok dengan hash di database";
    } else {
        echo "Password '$password_to_check' TIDAK cocok dengan hash di database";
    }
    
    // Generate hash untuk password baru
    $new_password = "admin123"; // Ganti dengan password baru jika ingin di-hash
    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
    echo "<h3>Hash untuk password '$new_password':</h3>";
    echo $new_hash;
} else {
    echo "User dengan email $email tidak ditemukan";
}
?>