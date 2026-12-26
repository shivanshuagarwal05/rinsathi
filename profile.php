<?php
session_start();
if (!isset($_SESSION['user_id'])) {
  header("Location: index.html");
  exit;
}

$userFirstName = $_SESSION['user_first_name'] ?? 'User';

include 'db.php';

$userID = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT full_name, village, email, username FROM users WHERE id=?");
$stmt->bind_param("i", $userID);
$stmt->execute();

$result = $stmt->get_result();

if ($result && $result->num_rows == 1) {
  $user = $result->fetch_assoc();
} else {
  echo "User not found.";
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>My Profile</title>
  <link rel="stylesheet" href="profile.css?v=2" />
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

        <ul>
            <li><a href="afterlogin.php">Back to Dashboard</a></li>
        </ul>

    </nav>

    <!-- MAIN CONTENT -->

    <div class="main-content">

        <!-- TOPBAR -->

        <div class="topbar">

            <div class="date-box">
                <?= date("d M Y, l") ?>
            </div>

        </div>

        <!-- PROFILE CARD -->

        <div class="profile-card">

            <div class="profile-header">

                <h2>👤 My Profile</h2>

                <p>View your profile information</p>

            </div>

            <div class="profile-details">

                <div class="profile-row">

                    <span class="label">Full Name</span>

                    <span class="value">
                        <?= htmlspecialchars($user['full_name']) ?>
                    </span>

                </div>

                <div class="profile-row">

                    <span class="label">Village</span>

                    <span class="value">
                        <?= htmlspecialchars($user['village']) ?>
                    </span>

                </div>

                <div class="profile-row">

                    <span class="label">Email</span>

                    <span class="value">
                        <?= htmlspecialchars($user['email']) ?>
                    </span>

                </div>

                <div class="profile-row">

                    <span class="label">Username</span>

                    <span class="value">
                        <?= htmlspecialchars($user['username']) ?>
                    </span>

                </div>

            </div>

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
