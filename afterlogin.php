<?php
session_start();
require_once("db.php");

if (!isset($_SESSION['user_first_name'])) {
    header("Location: index.html");
    exit;
}

$firstName = $_SESSION['user_first_name'];
$currentMonthCustomers = 0;
$lastMonthCustomers = 0;
$customerGrowth = 0;
$currentMonthActive = 0;
$lastMonthActive = 0;
$activeGrowth = 0;
$currentMonthCollection = 0;
$lastMonthCollection = 0;
$collectionGrowth = 0;
$currentPending = 0;
$lastPending = 0;
$pendingGrowth = 0;
$userID = $_SESSION['user_id'];

// TOTAL CUSTOMERS
// CURRENT MONTH CUSTOMERS

$resCurrent = $conn->query("
SELECT COUNT(*) as total
FROM customers
WHERE userID='$userID'
AND MONTH(created_at)=MONTH(CURRENT_DATE())
AND YEAR(created_at)=YEAR(CURRENT_DATE())
");

if($row = $resCurrent->fetch_assoc()){
    $currentMonthCustomers = $row['total'];
}

// LAST MONTH CUSTOMERS

$resLast = $conn->query("
SELECT COUNT(*) as total
FROM customers
WHERE userID='$userID'
AND MONTH(created_at)=MONTH(CURRENT_DATE() - INTERVAL 1 MONTH)
AND YEAR(created_at)=YEAR(CURRENT_DATE() - INTERVAL 1 MONTH)
");

if($row = $resLast->fetch_assoc()){
    $lastMonthCustomers = $row['total'];
}

// GROWTH %

if($lastMonthCustomers > 0){

    $customerGrowth =
    (($currentMonthCustomers - $lastMonthCustomers)
    / $lastMonthCustomers) * 100;
}
$customerCount = 0;
$res1 = $conn->query("SELECT COUNT(*) as total FROM customers WHERE userID='$userID'");
if($row1 = $res1->fetch_assoc()){
    $customerCount = $row1['total'];
}

// ACTIVE LOANS
$activeLoanCount = 0;
$res2 = $conn->query("SELECT COUNT(*) as total FROM loans WHERE userID='$userID' AND status='active'");
if($row2 = $res2->fetch_assoc()){
    $activeLoanCount = $row2['total'];
}

// MONTHLY COLLECTION

$todayCollection = 0;

$dailyCollections = [];

for($i=0; $i<7; $i++){

    $date =
    date("Y-m-d", strtotime("-$i days"));

    $stmtDay = $conn->prepare("
    SELECT SUM(amount) as total
    FROM loaninstallment
    WHERE customerID IN (
        SELECT customerID
        FROM customers
        WHERE userID=?
    )
    AND DATE(date)=?
    ");

    $stmtDay->bind_param(
        "is",
        $userID,
        $date
    );

    $stmtDay->execute();

    $dayResult =
    $stmtDay->get_result();

    $dayRow =
    $dayResult->fetch_assoc();

    $dailyCollections[] = [

        "date" =>
        date("d M", strtotime($date)),

        "amount" =>
        $dayRow['total'] ?? 0
    ];
}

$stmtToday = $conn->prepare("
SELECT SUM(amount) as total
FROM loaninstallment
WHERE customerID IN (
    SELECT customerID
    FROM customers
    WHERE userID=?
)
AND DATE(date)=CURDATE()
");

$stmtToday->bind_param("i", $userID);
$stmtToday->execute();

$todayResult = $stmtToday->get_result();

if($todayRow = $todayResult->fetch_assoc()){
    $todayCollection = $todayRow['total'] ?? 0;
}

// CURRENT MONTH COLLECTION

$resCollectionCurrent = $conn->query("
SELECT SUM(amount) as total
FROM loaninstallment
WHERE customerID IN (
    SELECT customerID
    FROM customers
    WHERE userID='$userID'
)
AND MONTH(date)=MONTH(CURRENT_DATE())
AND YEAR(date)=YEAR(CURRENT_DATE())
");

if($row = $resCollectionCurrent->fetch_assoc()){
    $currentMonthCollection = $row['total'] ?? 0;
}

// LAST MONTH COLLECTION

$resCollectionLast = $conn->query("
SELECT SUM(amount) as total
FROM loaninstallment
WHERE customerID IN (
    SELECT customerID
    FROM customers
    WHERE userID='$userID'
)
AND MONTH(date)=MONTH(CURRENT_DATE() - INTERVAL 1 MONTH)
AND YEAR(date)=YEAR(CURRENT_DATE() - INTERVAL 1 MONTH)
");

if($row = $resCollectionLast->fetch_assoc()){
    $lastMonthCollection = $row['total'] ?? 0;
}

// COLLECTION GROWTH %

if($lastMonthCollection > 0){

    $collectionGrowth =
    (($currentMonthCollection - $lastMonthCollection)
    / $lastMonthCollection) * 100;
}

$res3 = $conn->query("
SELECT SUM(amount) as total 
FROM loaninstallment
WHERE customerID IN (
    SELECT customerID
    FROM customers
    WHERE userID='$userID'
)
");
$monthlyCollection = 0;

if($row3 = $res3->fetch_assoc()){
    $monthlyCollection = $row3['total'] ?? 0;
}

// PENDING AMOUNT
// CURRENT MONTH PENDING

$resPendingCurrent = $conn->query("
SELECT SUM(remainingAmount) as total
FROM loans
WHERE userID='$userID'
AND status='active'
AND MONTH(loanDate)=MONTH(CURRENT_DATE())
AND YEAR(loanDate)=YEAR(CURRENT_DATE())
");

if($row = $resPendingCurrent->fetch_assoc()){
    $currentPending = $row['total'] ?? 0;
}

// LAST MONTH PENDING

$resPendingLast = $conn->query("
SELECT SUM(remainingAmount) as total
FROM loans
WHERE userID='$userID'
AND status='active'
AND MONTH(loanDate)=MONTH(CURRENT_DATE() - INTERVAL 1 MONTH)
AND YEAR(loanDate)=YEAR(CURRENT_DATE() - INTERVAL 1 MONTH)
");

if($row = $resPendingLast->fetch_assoc()){
    $lastPending = $row['total'] ?? 0;
}

// PENDING GROWTH %

if($lastPending > 0){

    $pendingGrowth =
    (($currentPending - $lastPending)
    / $lastPending) * 100;
}
$pendingAmount = 0;
$res4 = $conn->query("
SELECT SUM(remainingAmount) as total 
FROM loans
WHERE userID='$userID'
AND status='active'
");

if($row4 = $res4->fetch_assoc()){
    $pendingAmount = $row4['total'] ?? 0;
}

$closedLoanCount = 0;
$activeLoanPercent = 0;
$closedLoanPercent = 0;
$pendingLoanPercent = 0;

if($customerCount > 0){

    $activeLoanPercent =
    ($activeLoanCount / $customerCount) * 100;

    $closedLoanPercent =
    ($closedLoanCount / $customerCount) * 100;

    $pendingLoanPercent =
    ($activeLoanCount / $customerCount) * 100;
}
$activityStmt = $conn->prepare("
SELECT *
FROM activity_logs
WHERE userID=?
ORDER BY activity_time DESC
LIMIT 5
");

$activityStmt->bind_param("i", $userID);

$activityStmt->execute();

$activityResult = $activityStmt->get_result();
// ACTIVE CUSTOMERS

// CURRENT MONTH ACTIVE CUSTOMERS

$resActiveCurrent = $conn->query("
SELECT COUNT(DISTINCT customerID) as total
FROM loans
WHERE status='active'
AND userID='$userID'
AND MONTH(loanDate)=MONTH(CURRENT_DATE())
AND YEAR(loanDate)=YEAR(CURRENT_DATE())
");

if($row = $resActiveCurrent->fetch_assoc()){
    $currentMonthActive = $row['total'];
}

// LAST MONTH ACTIVE CUSTOMERS

$resActiveLast = $conn->query("
SELECT COUNT(DISTINCT customerID) as total
FROM loans
WHERE status='active'
AND userID='$userID'
AND MONTH(loanDate)=MONTH(CURRENT_DATE() - INTERVAL 1 MONTH)
AND YEAR(loanDate)=YEAR(CURRENT_DATE() - INTERVAL 1 MONTH)
");

if($row = $resActiveLast->fetch_assoc()){
    $lastMonthActive = $row['total'];
}

// ACTIVE GROWTH %

if($lastMonthActive > 0){

    $activeGrowth =
    (($currentMonthActive - $lastMonthActive)
    / $lastMonthActive) * 100;
}

$activeCustomers = 0;

$activeStmt = $conn->prepare("
SELECT COUNT(DISTINCT customerID) as total
FROM loans
WHERE status='active'
AND userID=?
");

$activeStmt->bind_param("i", $userID);
$activeStmt->execute();

$activeResult = $activeStmt->get_result();

if($activeRow = $activeResult->fetch_assoc()){
    $activeCustomers = $activeRow['total'];
}

// INACTIVE CUSTOMERS

$inactiveCustomers = $customerCount - $activeCustomers;

if($inactiveCustomers < 0){
    $inactiveCustomers = 0;
}

// NEW CUSTOMERS

$newCustomers = 0;

$checkColumn = $conn->query("
SHOW COLUMNS FROM customers LIKE 'created_at'
");

if($checkColumn->num_rows > 0){

    $newStmt = $conn->prepare("
    SELECT COUNT(*) as total
    FROM customers
    WHERE created_at >= NOW() - INTERVAL 30 DAY
    AND userID=?
    ");

    $newStmt->bind_param("i", $userID);
    $newStmt->execute();

    $newResult = $newStmt->get_result();

    if($newRow = $newResult->fetch_assoc()){
        $newCustomers = $newRow['total'];
    }
}

$res5 = $conn->query("
SELECT COUNT(*) as total
FROM loans
WHERE userID='$userID'
AND status='closed'
");

if($row5 = $res5->fetch_assoc()){
    $closedLoanCount = $row5['total'];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard</title>

<link rel="stylesheet" href="dashboard.css?v=10">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

</head>

<body>

<!-- MOBILE MENU BUTTON -->
<div class="mobile-menu-btn" onclick="toggleSidebar()">
    ☰
</div>

<!-- OVERLAY -->
<div class="overlay" id="overlay" onclick="closeSidebar()"></div>

<div class="dashboard-container">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">

        <div class="logo">

    <img
    src="assests/images/logof.png"
    alt="RinSathi Logo"
    class="sidebar-logo">

</div>

        

        <ul class="menu">

            <li>
                <a href="addcusdetail.php">➕ Add New Customer</a>
            </li>

            <li>
                <a href="searchcus.html">🔍 Search Existing Customer</a>
            </li>

            <li>
                <a href="totalcustomers.php">
                    👥 Total Customers
                </a>
            </li>

            <li>
                <a href="witness_report.php">
                    📄 Witness Report
                </a>
            </li>

            <li>
                <a href="javascript:void(0)" onclick="toggleReport()">
    📊 Reports
</a>


<!-- REPORTS -->
<div id="reportOptions" class="report-box hidden-report">

    <a href="monthly_report.php" target="_blank">
        📅 Monthly Report
    </a>

    <a href="yearly_report.php" target="_blank">
        📈 Yearly Report
    </a>

</div>
            </li>

            <li>
                <a href="change_password.php">
                    🔒 Change Password
                </a>
            </li>

            <li>
                <a href="profile.php">
                    👤 Profile
                </a>
            </li>

            <li>
                <a href="logout.php">
                    🚪 Logout
                </a>
            </li>

        </ul>

    </aside>

    <!-- MAIN -->
    <main class="main-content">

        <!-- TOPBAR -->
        <div class="topbar">

            <div>
                <h1>Dashboard</h1>
                <p>Welcome back, <?php echo htmlspecialchars($firstName); ?> 👋</p>
            </div>

            <div class="date-box">
                <?php echo date("d M Y, l"); ?>
            </div>

        </div>

        <!-- STATS -->
<div class="stats-grid">

    <div class="card blue">
        <h2><?php echo $customerCount; ?></h2>
        <p>Total Customers</p>
        <?php if($customerGrowth >= 0): ?>

<div class="growth positive">
↗ <?php echo round($customerGrowth,1); ?>%
from last month
</div>

<?php else: ?>

<div class="growth negative">
↘ <?php echo abs(round($customerGrowth,1)); ?>%
from last month
</div>

<?php endif; ?>
    </div>

    <div class="card green">
        <h2><?php echo $activeCustomers; ?></h2>
        <p>Active Customers</p>
        <?php if($activeGrowth >= 0): ?>

<div class="growth positive">
↗ <?php echo round($activeGrowth,1); ?>%
from last month
</div>

<?php else: ?>

<div class="growth negative">
↘ <?php echo abs(round($activeGrowth,1)); ?>%
from last month
</div>

<?php endif; ?>
    </div>

   <div class="card orange">

    <h2>
        ₹<?php echo number_format($currentMonthCollection); ?>
    </h2>

    <p>Monthly Collection</p>

    <?php if($collectionGrowth >= 0): ?>

<div class="growth positive">
↗ <?php echo round($collectionGrowth,1); ?>%
from last month
</div>

<?php else: ?>

<div class="growth negative">
↘ <?php echo abs(round($collectionGrowth,1)); ?>%
from last month
</div>

<?php endif; ?>

</div>

    <div class="card purple">

    <h2>
        ₹<?php echo number_format($pendingAmount); ?>
    </h2>

    <p>Pending Amount</p>

    <?php if($pendingGrowth >= 0): ?>

<div class="growth positive">
↗ <?php echo round($pendingGrowth,1); ?>%
from last month
</div>

<?php else: ?>

<div class="growth negative">
↘ <?php echo abs(round($pendingGrowth,1)); ?>%
from last month
</div>

<?php endif; ?>

</div>

</div>


        <!-- CONTENT -->
        <div class="content-grid">

            <!-- ACTIVITIES -->
         <div class="activities">

    <div class="activity-header">

        <h2>Recent Activities</h2>

    </div>

    <?php if($activityResult->num_rows > 0): ?>

        <?php while($activity = $activityResult->fetch_assoc()): ?>

            <div class="activity-item">

                <strong>
                    <?php
                    echo htmlspecialchars(
                        $activity['activity_title']
                    );
                    ?>
                </strong>

                <p>
                    <?php
                    echo htmlspecialchars(
                        $activity['activity_message']
                    );
                    ?>
                </p>

                <span>

                    <?php
                    echo date(
                        "d M Y h:i A",
                        strtotime($activity['activity_time'])
                    );
                    ?>

                </span>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <p>No recent activities found.</p>

    <?php endif; ?>

</div>

            <!-- QUICK SUMMARY -->

<div class="summary-card">

    <h2>Quick Summary</h2>

    <div class="summary-content">

        <!-- CIRCLE -->

        <div class="circle-chart">

            <div class="circle-inner">

                <h3>
                    <?php echo number_format($customerCount); ?>
                </h3>

                <p>Total</p>

            </div>

        </div>

        <!-- DETAILS -->

        <div class="summary-details">

            <div class="summary-item">

                <div>
                    <span class="dot dot-blue"></span>
                    Active Loans
                </div>

                <strong>
                    <?php echo $activeLoanCount; ?>
(
<?php echo round($activeLoanPercent); ?>%
)
                </strong>

            </div>

            <div class="summary-item">

                <div>
                    <span class="dot dot-green"></span>
                    Closed Loans
                </div>

                <strong>
                    <?php echo $closedLoanCount; ?>
(
<?php echo round($closedLoanPercent); ?>%
)
                </strong>

            </div>

            <div class="summary-item">

                <div>
                    <span class="dot dot-orange"></span>
                    Pending Loans
                </div>

                <strong>
                    <?php echo $activeLoanCount; ?>
(
<?php echo round($pendingLoanPercent); ?>%
)
                </strong>

            </div>

        </div>

    </div>

    <!-- TODAY COLLECTION -->

   <div class="today-box">

    <div class="today-top">

        <button
        class="arrow-btn"
        onclick="prevCollection()">
            ◀
        </button>

        <div class="today-icon">
            📅
        </div>

        <button
        class="arrow-btn"
        onclick="nextCollection()">
            ▶
        </button>

    </div>

    <div class="today-info">

        <p id="collectionDay">
            Today's Collection
        </p>

        <h3 id="collectionAmount">
            ₹<?php echo number_format($dailyCollections[0]['amount']); ?>
        </h3>

        <span id="collectionDate">

            <?php echo $dailyCollections[0]['date']; ?>

        </span>

    </div>

</div>
</div>

        </div>

<footer class="footer">
    © 2025 RinSathi. All Rights Reserved.
</footer>

    </main>

</div>

<script>

    const collections = <?php echo json_encode($dailyCollections); ?>;

let currentCollection = 0;

function updateCollection(){

    document.getElementById(
    "collectionAmount"
    ).innerText =
    "₹" +
    Number(
        collections[currentCollection].amount
    ).toLocaleString();

    document.getElementById(
    "collectionDate"
    ).innerText =
    collections[currentCollection].date;

    if(currentCollection === 0){

        document.getElementById(
        "collectionDay"
        ).innerText =
        "Today's Collection";

    }else{

        document.getElementById(
        "collectionDay"
        ).innerText =
        currentCollection +
        " Day Ago Collection";
    }
}

function prevCollection(){

    if(currentCollection < 6){

        currentCollection++;

        updateCollection();
    }
}

function nextCollection(){

    if(currentCollection > 0){

        currentCollection--;

        updateCollection();
    }
}

function toggleReport() {

    const section =
    document.getElementById("reportOptions");

    section.classList.toggle("hidden-report");
}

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

