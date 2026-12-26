<?php
require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';
require 'phpmailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;

require_once("db.php");
require_once("config.php");

if (isset($_GET['resend'])) {
    $email = $_GET['email'];
} else {
    $email = trim($_POST['email']);
}

// check user
$stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();

$res = $stmt->get_result();

if($res->num_rows == 0){
    header("Location: forgot_password.php?error=email");
exit;
}

// 🔥 check last OTP time
$stmtOtp = $conn->prepare("
SELECT * FROM password_resets
WHERE email=?
AND created_at >= NOW() - INTERVAL 1 MINUTE
");

$stmtOtp->bind_param("s", $email);
$stmtOtp->execute();

$checkOtp = $stmtOtp->get_result();

if ($checkOtp->num_rows > 0) {

    header("Location: verify_otp.php?email=$email&error=wait");
exit;
}
// OTP generate
$otp = rand(100000,999999);

$deleteOtp = $conn->prepare("DELETE FROM password_resets WHERE email=?");
$deleteOtp->bind_param("s", $email);
$deleteOtp->execute();
// save OTP
$insertOtp = $conn->prepare("
INSERT INTO password_resets (email, otp)
VALUES (?, ?)
");

$insertOtp->bind_param("ss", $email, $otp);
$insertOtp->execute();

// send mail
$mail = new PHPMailer(true);

$mail->isSMTP();
$mail->Host = 'smtp.gmail.com';
$mail->SMTPAuth = true;
$mail->Username = MAIL_USER;
$mail->Password = MAIL_PASS;
$mail->SMTPSecure = 'tls';
$mail->Port = 587;

$mail->setFrom('ajaytomarta@gmail.com', 'MicroFinance');
$mail->addAddress($email);

$mail->Subject = "OTP Reset";
$mail->Body = "Your OTP for password reset is: $otp\n\nThis OTP is valid for 5 minutes.";

try {

    $mail->send();

    header("Location: verify_otp.php?email=$email");
    exit;

} catch (Exception $e) {

    echo "<script>alert('Failed to send OTP email');</script>";
}