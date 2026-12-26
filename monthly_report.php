<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit;
}

$userId = $_SESSION['user_id'];
$selectedMonth = isset($_GET['month']) ? intval($_GET['month']) : 0;
$selectedFY = isset($_GET['fy']) ? trim($_GET['fy']) : '';

$userFirstName = $_SESSION['user_first_name'] ?? 'User';

require_once("db.php");
if ($conn->connect_error) {
    echo "Database error";
    exit;
}

$totalCollection = 0;
$totalPaid = 0;
$monthName = '';
$yearForMonth = 0;

/* 🔥 Financial Year ONLY from customers (CLEAN) */
$stmtFY = $conn->prepare("
    SELECT DISTINCT financial_year FROM (

        SELECT 
            CASE 
                WHEN MONTH(loanDate) >= 4 
                THEN CONCAT(YEAR(loanDate), '-', YEAR(loanDate)+1)
                ELSE CONCAT(YEAR(loanDate)-1, '-', YEAR(loanDate))
            END AS financial_year
        FROM loans
        WHERE userID = ?
        AND loanDate IS NOT NULL
        AND loanDate != '0000-00-00'

        UNION

        SELECT 
            CASE 
                WHEN MONTH(li.date) >= 4 
                THEN CONCAT(YEAR(li.date), '-', YEAR(li.date)+1)
                ELSE CONCAT(YEAR(li.date)-1, '-', YEAR(li.date))
            END AS financial_year
        FROM loaninstallment li
        INNER JOIN customers c ON li.customerID = c.customerID
        WHERE c.userID = ?
        AND li.date IS NOT NULL
        AND li.date != '0000-00-00'

    ) AS all_years
    ORDER BY financial_year DESC
");

$stmtFY->bind_param("ii", $userId, $userId);
$stmtFY->execute();
$fyQuery = $stmtFY->get_result();

$financialYears = [];
while ($row = $fyQuery->fetch_assoc()) {
    $financialYears[] = $row['financial_year'];
}

/* 🔥 Month + FY Logic */
if ($selectedFY != '' && $selectedMonth > 0) {

    list($startYear, $endYear) = explode('-', $selectedFY);

    if ($selectedMonth >= 4) {
        $yearForMonth = $startYear;
    } else {
        $yearForMonth = $endYear;
    }

    $monthName = date("F", mktime(0, 0, 0, $selectedMonth, 1));

    // ✅ Total Collection (only active customers)
    $stmt1 = $conn->prepare("
        SELECT SUM(li.amount) AS total_collection 
        FROM loaninstallment li
        INNER JOIN customers c ON li.customerID = c.customerID
        WHERE MONTH(li.date) = ? 
        AND YEAR(li.date) = ? 
        AND c.userID = ?
    ");
    $stmt1->bind_param("iii", $selectedMonth, $yearForMonth, $userId);
    $stmt1->execute();
    $result1 = $stmt1->get_result();
    $row1 = $result1->fetch_assoc();
    $totalCollection = $row1['total_collection'] ?? 0;

    // ✅ Total Paid (loan)
$stmt2 = $conn->prepare("
    SELECT SUM(loanAmount) AS total_paid 
    FROM loans 
    WHERE MONTH(loanDate) = ? 
    AND YEAR(loanDate) = ? 
    AND userID = ?
");

$stmt2->bind_param("iii", $selectedMonth, $yearForMonth, $userId);
$stmt2->execute();

$result2 = $stmt2->get_result();
$row2 = $result2->fetch_assoc();
$totalPaid = $row2['total_paid'] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monthly Report</title>
   <link rel="stylesheet" href="monthly_report.css?v=2">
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

<div class="topbar">

<div>

</div>

<div class="date-box">
<?php echo date("d F Y, l"); ?>
</div>

</div>

<!-- TOP CARD -->

<div class="card">

<div class="card-header">
<h2>📊 Monthly Report</h2>
</div>

<div class="card-content">

<form method="GET">

<select name="fy" class="fy-select" onchange="this.form.submit()">

<option value="">Select Financial Year</option>

<?php foreach ($financialYears as $fy): ?>

<option value="<?= $fy ?>" <?= ($selectedFY == $fy) ? 'selected' : '' ?>>

<?= $fy ?>

</option>

<?php endforeach; ?>

</select>

</form>

<div class="months">

<?php for ($i = 4; $i <= 12; $i++): ?>

<a href="?month=<?= $i ?>&fy=<?= $selectedFY ?>">

<?= date("F", mktime(0,0,0,$i,1)) ?>

</a>

<?php endfor; ?>

<?php for ($i = 1; $i <= 3; $i++): ?>

<a href="?month=<?= $i ?>&fy=<?= $selectedFY ?>">

<?= date("F", mktime(0,0,0,$i,1)) ?>

</a>

<?php endfor; ?>

</div>

</div>

</div>

<!-- REPORT -->

<?php if ($selectedMonth > 0 && $selectedFY != ''): ?>

<div class="report-card">

<h3>
📅 Report for <?= $monthName ?> (<?= $selectedFY ?>)
</h3>

<div class="stats-grid">

<div class="stat-box green">

<h4>Total Collection</h4>

<p>
₹<?= number_format($totalCollection,2) ?>
</p>

</div>

<div class="stat-box blue">

<h4>Total Paid</h4>

<p>
₹<?= number_format($totalPaid,2) ?>
</p>

</div>

</div>

<a href="afterlogin.php" class="back-btn">
⬅ Back to Dashboard
</a>

</div>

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