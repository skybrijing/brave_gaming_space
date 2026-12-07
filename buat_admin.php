
<?php
require_once "config/koneksi.php";

$username = "admin";
$password = "admin123";

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "INSERT INTO admin (username, password_hash)
     VALUES (?, ?)"
);
$stmt->bind_param("ss", $username, $hash);

if ($stmt->execute()) {
    echo "Admin berhasil dibuat.";
} else {
    echo "Admin gagal dibuat. Username mungkin sudah ada.";
}
?>