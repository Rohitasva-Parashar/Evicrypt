<?php
require 'vendor/autoload.php';
require_once __DIR__ . '/config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$conn = db_connection('evicrypt');

$email = $_POST['email'];
$otp = rand(100000, 999999);
$expiry = date("Y-m-d H:i:s", time() + 120);

$stmt = $conn->prepare("UPDATE users SET otp_code=?, otp_expiry=? WHERE email=?");
$stmt->bind_param("sss", $otp, $expiry, $email);
$stmt->execute();

$smtp = smtp_config();
if (!$smtp['username'] || !$smtp['password']) {
    http_response_code(500);
    die('SMTP credentials are not configured');
}

$mail = new PHPMailer(true);
$mail->isSMTP();
$mail->Host = $smtp['host'];
$mail->SMTPAuth = true;
$mail->Username = $smtp['username'];
$mail->Password = $smtp['password'];
$mail->SMTPSecure = 'tls';
$mail->Port = $smtp['port'];

$mail->setFrom($smtp['from_email'], $smtp['from_name']);
$mail->addAddress($email);
$mail->Subject = 'Your EviCrypt OTP';
$mail->Body = "Your OTP is $otp. It expires in 2 minutes.";

if ($mail->send()) {
    echo "OTP sent to $email";
} else {
    echo "Failed to send OTP";
}
?>
