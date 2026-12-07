
<?php
session_start();
require_once "../config/koneksi.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

$stmt = $conn->prepare(
    "SELECT id, username, password_hash
     FROM admin WHERE username = ? LIMIT 1"
);
$stmt->bind_param("s", $username);
$stmt->execute();

$admin = $stmt->get_result()->fetch_assoc();

if ($admin && password_verify(
    $password,
    $admin['password_hash']
)) {
    session_regenerate_id(true);

    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];

    header("Location: dashboard.php");
    exit;
}

$_SESSION['login_error'] =
    "Username atau password tidak sesuai.";

header("Location: login.php");
exit;
?>