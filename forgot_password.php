<?php
require_once("db.php");
$message = "";

if (isset($_GET['error']) && $_GET['error'] == 'email') {
    $message = "Email not found";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password</title>

<link rel="stylesheet" href="auth.css?v=2">

<!-- ICONS -->
<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

</head>
<body>

<div class="auth-wrapper">

    <div class="auth-card">

        <!-- ICON -->

        <div class="lock-icon">
            <i class="fa-solid fa-lock"></i>
        </div>

        <!-- TITLE -->

        <h1>Forgot Password</h1>

        <p>
            Enter your registered email address and we will
            send you an OTP to reset your password.
        </p>

        <div class="divider">
            <i class="fa-regular fa-shield"></i>
        </div>

        <!-- FORM -->

        <form action="send_otp.php" method="POST">

            <label>
                Enter Email
            </label>

            <div class="input-box">

                <i class="fa-regular fa-envelope"></i>

                <input
                type="email"
                name="email"
                placeholder="Enter your registered email"
                required>

            </div>

            <button type="submit">
                <i class="fa-solid fa-paper-plane"></i>
                Send OTP
            </button>

        </form>

        <?php if (!empty($message)): ?>

        <div class="error-msg">
            <?php echo $message; ?>
        </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>