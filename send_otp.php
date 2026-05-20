<?php
require 'vendor/autoload.php';
require_once __DIR__ . '/app.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$email = trim($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo 'Enter a valid email address.';
    exit;
}

try {
    $conn = auth_db_connection();
    $stmt = $conn->prepare('SELECT email FROM users WHERE email=? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user) {
        write_custody_log('OTP_REQUEST', 'FAILED', ['email' => $email, 'reason' => 'unknown_user']);
        http_response_code(404);
        echo 'No account exists for that email.';
        exit;
    }

    $otp = (string) random_int(100000, 999999);
    $expiry = date('Y-m-d H:i:s', time() + 300);

    $stmt = $conn->prepare('UPDATE users SET otp_code=?, otp_expiry=? WHERE email=?');
    $stmt->bind_param('sss', $otp, $expiry, $email);
    $stmt->execute();

    $smtp = smtp_config();
    if (!$smtp['username'] || !$smtp['password']) {
        write_custody_log('OTP_REQUEST', 'DEV_SUCCESS', ['email' => $email, 'expires' => $expiry]);
        echo app_env() === 'local'
            ? 'SMTP is not configured. Local demo OTP: ' . $otp
            : 'OTP generated, but SMTP is not configured.';
        exit;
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
    $mail->Body = "Your EviCrypt OTP is $otp. It expires in 5 minutes.";
    $mail->send();

    write_custody_log('OTP_REQUEST', 'SENT', ['email' => $email, 'expires' => $expiry]);
    echo 'OTP sent. It expires in 5 minutes.';
} catch (Throwable $error) {
    write_custody_log('OTP_REQUEST', 'ERROR', ['email' => $email, 'message' => $error->getMessage()]);
    http_response_code(500);
    echo 'Unable to send OTP: ' . $error->getMessage();
}
