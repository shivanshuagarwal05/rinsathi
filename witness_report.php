<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit;
}

$userID = $_SESSION['user_id'];

$resultData = [];
$count = 0;

if (isset($_POST['customerID'])) {

    $customerID = trim($_POST['customerID']);

    // Step 1: Get Aadhar
    $stmt = $conn->prepare("SELECT customerAadhar FROM customers WHERE customerID=? AND userID=?");
$stmt->bind_param("si", $customerID, $userID);
$stmt->execute();

$res1 = $stmt->get_result();

    if ($res1->num_rows > 0) {
        $row1 = $res1->fetch_assoc();
        $aadhar = $row1['customerAadhar'];

        // Step 2: Find where this Aadhar is used as witness
       $stmt2 = $conn->prepare("
    SELECT customerID, customerFullName 
    FROM customers 
    WHERE witnessAadhar=? AND userID=?
");
$stmt2->bind_param("si", $aadhar, $userID);
$stmt2->execute();
$res2 = $stmt2->get_result();

        while ($row2 = $res2->fetch_assoc()) {
            $resultData[] = $row2;
        }

        $count = count($resultData);
    } else {
        $error = "Customer not found!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Witness Report</title>
    <link rel="stylesheet" href="witness_report.css?v=2">
</head>

<body>
    <!-- MOBILE MENU BUTTON -->
<div class="mobile-menu-btn" onclick="toggleSidebar()">
  ☰
</div>

<!-- OVERLAY -->
<div class="overlay" id="overlay" onclick="closeSidebar()"></div>
<div class="container">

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

<div class="main-content">

<div class="card">

<div class="card-header">
<h1>👥 Witness Report</h1>
</div>

<form method="POST">

<div class="search-box">

<input
type="text"
name="customerID"
placeholder="Enter Customer ID"
required>

<button type="submit">Search</button>

</div>

</form>

</div>

<div class="result-box">

<?php if (!empty($resultData)): ?>

<h3>Total: <span><?php echo $count; ?></span> customers</h3>

<table>

<tr>
<th>#</th>
<th>Customer ID</th>
<th>Customer Name</th>
</tr>

<?php
$i = 1;
foreach ($resultData as $cust):
?>

<tr>

<td><?php echo $i++; ?></td>

<td class="customer-id">
<?php echo $cust['customerID']; ?>
</td>

<td>
<?php echo $cust['customerFullName']; ?>
</td>

</tr>

<?php endforeach; ?>

</table>

<?php elseif (isset($error)): ?>

<p style="color:red;">
<?php echo $error; ?>
</p>

<?php elseif (isset($_POST['customerID'])): ?>

<p>No records found.</p>

<?php endif; ?>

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