<?php
session_start();
require_once("db.php");

$message = "";

// 🔥 resend wait message
if (isset($_GET['error']) && $_GET['error'] == 'wait') {
    $message = "Please wait 1 minute before requesting another OTP";
}

// 🔥 invalid OTP message
if (isset($_GET['error']) && $_GET['error'] == 'otp') {
    $message = "Invalid or Expired OTP";
}

// ❌ direct access block
if (!isset($_GET['email'])) {
    header("Location: forgot_password.php");
    exit;
}

$email = $_GET['email'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $otp = trim($_POST['otp']);

    // 🔎 OTP verify
   $stmt = $conn->prepare("
SELECT * FROM password_resets
WHERE email=?
AND otp=?
AND created_at >= NOW() - INTERVAL 5 MINUTE
ORDER BY id DESC
LIMIT 1
");

$stmt->bind_param("ss", $email, $otp);
$stmt->execute();

$res = $stmt->get_result();

    // ✅ OTP correct
    if ($res->num_rows == 1) {
        $_SESSION['otp_verified'] = true;

        header("Location: reset_password.php?email=$email");
        exit;

    } else {

        // ❌ invalid OTP
        header("Location: verify_otp.php?email=$email&error=otp");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Verify OTP</title>

<link rel="stylesheet" href="auth.css?v=5">

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

</head>

<body>

<div class="auth-wrapper">

    <div class="auth-card">

        <!-- ICON -->

        <div class="lock-icon">
            <i class="fa-solid fa-shield-halved"></i>
        </div>

        <!-- TITLE -->

        <h1>Verify OTP</h1>

        <p>

            Enter the OTP sent to your registered
            email address to continue password reset.

        </p>

        <div class="divider">
            <i class="fa-regular fa-shield"></i>
        </div>

        <!-- FORM -->

        <form method="POST">

            <label>
                Enter OTP
            </label>

            <div class="input-box">

                <i class="fa-solid fa-key"></i>

                <input
                type="number"
                name="otp"
                placeholder="Enter 6 digit OTP"
                required>

            </div>

            <button type="submit">

                <i class="fa-solid fa-check"></i>

                Verify OTP

            </button>

        </form>

        <!-- ERROR -->

        <?php if (!empty($message)): ?>

        <div class="error-msg">

            <?php echo $message; ?>

        </div>

        <?php endif; ?>

        <!-- RESEND -->

        <div class="resend-box">

            <a href="send_otp.php?resend=1&email=<?php echo urlencode($email); ?>">

                Resend OTP

            </a>

        </div>

    </div>

</div>

</body>
</html>