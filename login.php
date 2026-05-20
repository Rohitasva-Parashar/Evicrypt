<?php
require_once __DIR__ . '/config.php';

$conn = db_connection('evicrypt');

$email = $_POST['email'];
$password = $_POST['password'];
$otp = $_POST['otp'];

$stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if ($user && password_verify($password, $user['password_hash'])) {
    if ($otp === $user['otp_code'] && time() < strtotime($user['otp_expiry'])) {
        echo "Login successful";
    } else {
        echo "Invalid or expired OTP";
    }
} else {
    echo "Invalid credentials";
}
?>
