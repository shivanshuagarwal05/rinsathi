<?php
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$userFirstName = $_SESSION['user_first_name'] ?? 'User';

require_once("db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit;
}

$user_id = $_SESSION['user_id'];

$stmtUser = $conn->prepare("
SELECT first_login
FROM users
WHERE id=?
");

$stmtUser->bind_param("i", $user_id);
$stmtUser->execute();

$userResult = $stmtUser->get_result();
$userData = $userResult->fetch_assoc();

$firstLogin = $userData['first_login'] ?? 0;

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        exit;
    }

    $user_id = $_SESSION['user_id'];
    
    $old = $_POST['old_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    // ❌ empty check
    if (empty($old) || empty($new) || empty($confirm)) {
        echo "<script>alert('All fields required'); window.history.back();</script>";
        exit;
    }

    // ❌ confirm match
    if ($new !== $confirm) {
        echo "<script>alert('Passwords do not match'); window.history.back();</script>";
        exit;
    }

    // 🔐 strong password check
    if (
        strlen($new) < 6 ||
        !preg_match('/[A-Za-z]/', $new) ||
        !preg_match('/[0-9]/', $new) ||
        !preg_match('/[\W]/', $new)
    ) {
        echo "<script>alert('Password must be 6+ chars and include letter, number & symbol'); window.history.back();</script>";
        exit;
    }

    // 🔎 current password fetch
    $stmt = $conn->prepare("SELECT password FROM users WHERE id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows !== 1) {
        echo "<script>alert('User not found'); window.history.back();</script>";
        exit;
    }

    $row = $res->fetch_assoc();

    // ❌ old password check
    if (!password_verify($old, $row['password'])) {
        echo "<script>alert('Wrong old password'); window.history.back();</script>";
        exit;
    }

    // ✅ update password
    $newHash = password_hash($new, PASSWORD_DEFAULT);

    $stmt2 = $conn->prepare("UPDATE users SET password=?, first_login=0 WHERE id=?");
    $stmt2->bind_param("si", $newHash, $user_id);
    $stmt2->execute();

    $activityTitle = "Password changed";

$activityMessage =
"Account password changed successfully";

$title = "Password Changed";

$message =
"User changed account password";

$stmtLog = $conn->prepare("
INSERT INTO activity_logs
(userID, activity_title, activity_message)
VALUES (?, ?, ?)
");

$stmtLog->bind_param(
    "iss",
    $user_id,
    $activityTitle,
    $activityMessage
);

$stmtLog->execute();

    echo "<script>alert('Password changed successfully'); window.location='afterlogin.php';</script>";
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password</title>
    <link rel="stylesheet" href="change_password.css?v=2">
</head>
<body>
    <!-- MOBILE MENU BUTTON -->
<div class="mobile-menu-btn" onclick="toggleSidebar()">
  ☰
</div>

<!-- OVERLAY -->
<div class="overlay" id="overlay" onclick="closeSidebar()"></div>
    
<div class="container">

    <!-- SIDEBAR -->

    <nav class="sidebar" id="sidebar">

         <div class="logo">

  <img
  src="assests/images/logof.png"
  alt="RinSathi Logo"
  class="sidebar-logo">

</div>
  <?php if($firstLogin == 0): ?>

    <ul>
        <li>
            <a href="afterlogin.php">
                Back to Dashboard
            </a>
        </li>
    </ul>

    <?php endif; ?>

</nav>

    <!-- MAIN -->

    <div class="main-content">

        <!-- TOPBAR -->

        <div class="topbar">

            <h1></h1>

            <div class="date-box">
                <?= date("d M Y, l") ?>
            </div>

        </div>

        <!-- CARD -->

        <div class="password-card">

            <div class="card-header">

                <h2>🔒 Change Password</h2>

                <p>Update your password to keep your account secure</p>

            </div>

            <form method="POST" class="password-form">

                <input type="hidden"
                       name="csrf_token"
                       value="<?php echo $_SESSION['csrf_token']; ?>">

                <div class="input-group">

                    <label>Old Password</label>

                    <input type="password"
                           name="old_password"
                           placeholder="Enter old password"
                           required>

                </div>

                <div class="input-group">

                    <label>New Password</label>

                    <input type="password"
                           name="new_password"
                           placeholder="Enter new password"
                           required>

                </div>

                <div class="input-group">

                    <label>Confirm Password</label>

                    <input type="password"
                           name="confirm_password"
                           placeholder="Confirm new password"
                           required>

                </div>

                <button type="submit" class="submit-btn">
                    🔐 Change Password
                </button>

            </form>

        </div>

        <!-- FOOTER -->

        <div class="footer">
            © 2025 RinSathi. All Rights Reserved.
        </div>

    </div>

</div>
<script>

function toggleSidebar() {

  const sidebar =
  document.getElementById("sidebar");

  const overlay =
  document.getElementById("overlay");

  const menuBtn =
  document.querySelector(".mobile-menu-btn");

  sidebar.classList.toggle("active");

  overlay.classList.toggle("show");

  if(sidebar.classList.contains("active")){

    menuBtn.style.display = "none";

  }else{

    menuBtn.style.display = "flex";
  }
}

function closeSidebar(){

  document
  .getElementById("sidebar")
  .classList.remove("active");

  document
  .getElementById("overlay")
  .classList.remove("show");

  document
  .querySelector(".mobile-menu-btn")
  .style.display = "flex";
}
let lastScrollTop = 0;

window.addEventListener("scroll", function () {

  const menuBtn =
  document.querySelector(".mobile-menu-btn");

  let currentScroll =
  window.pageYOffset ||
  document.documentElement.scrollTop;

  if (currentScroll > lastScrollTop) {

    // Scroll Down
    menuBtn.style.display = "none";

  } else {

    // Scroll Up
    menuBtn.style.display = "flex";
  }

  lastScrollTop = currentScroll <= 0
  ? 0
  : currentScroll;

});

</script>
</body>
</html>