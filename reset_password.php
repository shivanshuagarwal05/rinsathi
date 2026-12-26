<?php
session_start();

if (
    !isset($_SESSION['otp_verified']) ||
    $_SESSION['otp_verified'] !== true
) {

    header("Location: forgot_password.php");
    exit;
}
require_once("db.php");

// ❌ direct access block
if (!isset($_GET['email'])) {
    header("Location: forgot_password.php");
    exit;
}

$email = $_GET['email'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $newPassword = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    // ❌ empty check
    if (empty($newPassword) || empty($confirm)) {
        echo "<script>alert('All fields required');</script>";
        exit;
    }

    // ❌ confirm match
    if ($newPassword !== $confirm) {
        echo "<script>alert('Passwords do not match');</script>";
        exit;
    }

    // 🔐 strong password validation
    if (
        strlen($newPassword) < 6 ||
        !preg_match('/[A-Za-z]/', $newPassword) ||
        !preg_match('/[0-9]/', $newPassword) ||
        !preg_match('/[\W]/', $newPassword)
    ) {
        echo "<script>alert('Password must be 6+ chars and include letter, number & symbol');</script>";
        exit;
    }

    // ✅ hash password
    $hash = password_hash($newPassword, PASSWORD_DEFAULT);

    // ✅ prepared statement (secure)
    $stmt = $conn->prepare("UPDATE users SET password=? WHERE email=?");
    $stmt->bind_param("ss", $hash, $email);
    $stmt->execute();
    unset($_SESSION['otp_verified']);

    echo "<script>alert('Password updated successfully'); window.location='login_form.php';</script>";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Reset Password</title>

<link rel="stylesheet" href="auth.css?v=8">

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

</head>

<body>

<div class="auth-wrapper">

    <div class="auth-card">

        <!-- ICON -->

        <div class="lock-icon">
            <i class="fa-solid fa-key"></i>
        </div>

        <!-- TITLE -->

        <h1>Reset Password</h1>

        <p>

            Create a strong new password for your
            account security.

        </p>

        <div class="divider">
            <i class="fa-solid fa-lock"></i>
        </div>

        <!-- FORM -->

        <form method="POST">

            <!-- PASSWORD -->

            <label>
                New Password
            </label>

            <div class="input-box">

                <i class="fa-solid fa-lock"></i>

                <input
                type="password"
                name="password"
                placeholder="Enter new password"
                required>

            </div>

            <!-- CONFIRM -->

            <label>
                Confirm Password
            </label>

            <div class="input-box">

                <i class="fa-solid fa-lock"></i>

                <input
                type="password"
                name="confirm_password"
                placeholder="Confirm password"
                required>

            </div>

            <!-- BUTTON -->

            <button type="submit">

                <i class="fa-solid fa-check"></i>

                Reset Password

            </button>

        </form>

    </div>

</div>

</body>
</html>