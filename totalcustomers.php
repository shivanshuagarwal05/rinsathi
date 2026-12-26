<?php
session_start();

// चेक करें कि उपयोगकर्ता लॉगिन है या नहीं
if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");  // यदि उपयोगकर्ता लॉगिन नहीं है, तो index.html पर रीडायरेक्ट करें
    exit;
}

$userId = $_SESSION['user_id'];  // उपयोगकर्ता की पहचान सत्र से प्राप्त करें


require_once("db.php");

// कनेक्शन चेक करें
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// उपयोगकर्ता का नाम प्राप्त करें (users टेबल से)
$sql_user = "SELECT full_name FROM users WHERE id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $userId);
$stmt_user->execute();
$user_result = $stmt_user->get_result();
$user_row = $user_result->fetch_assoc();
$userFirstName = $user_row['full_name'];  // उपयोगकर्ता का पहला नाम

// ग्राहक की कुल संख्या प्राप्त करें
if ($_SESSION['role'] == 'admin') {

    // 👑 admin → sabka count
    $sql_count = "SELECT COUNT(*) AS customerCount FROM customers";
    $stmt_count = $conn->prepare($sql_count);

} else {

    // 👤 user → sirf apna count
    $sql_count = "SELECT COUNT(*) AS customerCount FROM customers WHERE userID = ?";
    $stmt_count = $conn->prepare($sql_count);
    $stmt_count->bind_param("i", $userId);
}


/* PAGINATION */


$limit = 10;

$page =
isset($_GET['page'])
? (int)$_GET['page']
: 1;

if($page < 1){
    $page = 1;
}

$offset =
($page - 1) * $limit;

/* TOTAL CUSTOMERS */

if ($_SESSION['role'] == 'admin') {

    $countQuery = $conn->query("
    SELECT COUNT(*) as total
    FROM customers
    ");

} else {

    $countQuery = $conn->query("
    SELECT COUNT(*) as total
    FROM customers
    WHERE userID='$userId'
    ");
}

$countRow =
$countQuery->fetch_assoc();

$totalCustomers =
$countRow['total'];

$totalPages =
ceil($totalCustomers / $limit);

// ग्राहकों की जानकारी प्राप्त करें
if ($_SESSION['role'] == 'admin') {

    // 👑 admin → sab data
    $sql = "SELECT 
        c.*, 
        l.loanDate, 
        l.loanAmount,
        l.remainingAmount,

        COALESCE((
            SELECT SUM(amount)
            FROM loaninstallment li
            WHERE li.customerID = c.customerID 
            AND li.loan_id = l.loan_id
        ), 0) AS totalPaid

    FROM customers c

    LEFT JOIN loans l 
    ON l.loan_id = (
        SELECT loan_id FROM loans 
        WHERE customerID = c.customerID 
        AND userID = c.userID 
        ORDER BY loan_id DESC 
        LIMIT 1
    )

    ORDER BY CAST(c.customerID AS UNSIGNED) ASC
";

if(!isset($_GET['export'])){

    $sql .= "
    LIMIT $limit OFFSET $offset
    ";
}

    $stmt = $conn->prepare($sql);

} else {

    // 👤 user → sirf apna data
    $sql = "SELECT 
        c.*, 
        l.loanDate, 
        l.loanAmount,
        l.remainingAmount,

        COALESCE((
            SELECT SUM(amount)
            FROM loaninstallment li
            WHERE li.customerID = c.customerID 
            AND li.loan_id = l.loan_id
        ), 0) AS totalPaid

    FROM customers c

    LEFT JOIN loans l 
    ON l.loan_id = (
        SELECT loan_id FROM loans 
        WHERE customerID = c.customerID 
        AND userID = c.userID 
        ORDER BY loan_id DESC 
        LIMIT 1
    )

   WHERE c.userID = ?

ORDER BY CAST(c.customerID AS UNSIGNED) ASC
";

if(!isset($_GET['export'])){

    $sql .= "
    LIMIT $limit OFFSET $offset
    ";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
}



$stmt->execute();
$result = $stmt->get_result();

$customerCount = $totalCustomers;

// ACTIVE CUSTOMERS (ONLY LOGGED-IN USER)

$activeCustomers = 0;

$activeStmt = $conn->prepare("
SELECT COUNT(DISTINCT customerID) as total
FROM loans
WHERE status='active'
AND userID=?
");

$activeStmt->bind_param("i", $userId);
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

// NEW CUSTOMERS (LAST 30 DAYS)

$newCustomers = 0;

$monthlyCollection = 0;

$resCollection = $conn->query("
SELECT SUM(amount) as total
FROM loaninstallment
WHERE customerID IN (
    SELECT customerID
    FROM customers
    WHERE userID='$userId'
)
");

if($rowCollection = $resCollection->fetch_assoc()){

    $monthlyCollection =
    $rowCollection['total'] ?? 0;
}

/* CUSTOMER GROWTH */

$currentMonthCustomers = 0;
$lastMonthCustomers = 0;
$customerGrowth = 0;

$resCurrentCustomers = $conn->query("
SELECT COUNT(*) as total
FROM customers
WHERE userID='$userId'
AND MONTH(created_at)=MONTH(CURRENT_DATE())
AND YEAR(created_at)=YEAR(CURRENT_DATE())
");

if($row = $resCurrentCustomers->fetch_assoc()){

    $currentMonthCustomers =
    $row['total'];
}

$resLastCustomers = $conn->query("
SELECT COUNT(*) as total
FROM customers
WHERE userID='$userId'
AND MONTH(created_at)=MONTH(CURRENT_DATE() - INTERVAL 1 MONTH)
AND YEAR(created_at)=YEAR(CURRENT_DATE() - INTERVAL 1 MONTH)
");

if($row = $resLastCustomers->fetch_assoc()){

    $lastMonthCustomers =
    $row['total'];
}

if($lastMonthCustomers > 0){

    $customerGrowth =
    (($currentMonthCustomers
    - $lastMonthCustomers)
    / $lastMonthCustomers) * 100;
}

/* ACTIVE CUSTOMER GROWTH */

$currentMonthActive = 0;
$lastMonthActive = 0;
$activeGrowth = 0;

$resCurrentActive = $conn->query("
SELECT COUNT(DISTINCT customerID) as total
FROM loans
WHERE status='active'
AND userID='$userId'
AND MONTH(loanDate)=MONTH(CURRENT_DATE())
AND YEAR(loanDate)=YEAR(CURRENT_DATE())
");

if($row = $resCurrentActive->fetch_assoc()){

    $currentMonthActive =
    $row['total'];
}

$resLastActive = $conn->query("
SELECT COUNT(DISTINCT customerID) as total
FROM loans
WHERE status='active'
AND userID='$userId'
AND MONTH(loanDate)=MONTH(CURRENT_DATE() - INTERVAL 1 MONTH)
AND YEAR(loanDate)=YEAR(CURRENT_DATE() - INTERVAL 1 MONTH)
");

if($row = $resLastActive->fetch_assoc()){

    $lastMonthActive =
    $row['total'];
}

if($lastMonthActive > 0){

    $activeGrowth =
    (($currentMonthActive
    - $lastMonthActive)
    / $lastMonthActive) * 100;
}

/* COLLECTION GROWTH */

$currentMonthCollection = 0;
$lastMonthCollection = 0;
$collectionGrowth = 0;

$resCollectionCurrent = $conn->query("
SELECT SUM(amount) as total
FROM loaninstallment
WHERE customerID IN (
    SELECT customerID
    FROM customers
    WHERE userID='$userId'
)
AND MONTH(date)=MONTH(CURRENT_DATE())
AND YEAR(date)=YEAR(CURRENT_DATE())
");

if($row = $resCollectionCurrent->fetch_assoc()){

    $currentMonthCollection =
    $row['total'] ?? 0;
}

$resCollectionLast = $conn->query("
SELECT SUM(amount) as total
FROM loaninstallment
WHERE customerID IN (
    SELECT customerID
    FROM customers
    WHERE userID='$userId'
)
AND MONTH(date)=MONTH(CURRENT_DATE() - INTERVAL 1 MONTH)
AND YEAR(date)=YEAR(CURRENT_DATE() - INTERVAL 1 MONTH)
");

if($row = $resCollectionLast->fetch_assoc()){

    $lastMonthCollection =
    $row['total'] ?? 0;
}

if($lastMonthCollection > 0){

    $collectionGrowth =
    (($currentMonthCollection
    - $lastMonthCollection)
    / $lastMonthCollection) * 100;
}

/* PENDING GROWTH */

$currentPending = 0;
$lastPending = 0;
$pendingGrowth = 0;

$resPendingCurrent = $conn->query("
SELECT SUM(remainingAmount) as total
FROM loans
WHERE userID='$userId'
AND status='active'
AND MONTH(loanDate)=MONTH(CURRENT_DATE())
AND YEAR(loanDate)=YEAR(CURRENT_DATE())
");

if($row = $resPendingCurrent->fetch_assoc()){

    $currentPending =
    $row['total'] ?? 0;
}

$resPendingLast = $conn->query("
SELECT SUM(remainingAmount) as total
FROM loans
WHERE userID='$userId'
AND status='active'
AND MONTH(loanDate)=MONTH(CURRENT_DATE() - INTERVAL 1 MONTH)
AND YEAR(loanDate)=YEAR(CURRENT_DATE() - INTERVAL 1 MONTH)
");

if($row = $resPendingLast->fetch_assoc()){

    $lastPending =
    $row['total'] ?? 0;
}

if($lastPending > 0){

    $pendingGrowth =
    (($currentPending
    - $lastPending)
    / $lastPending) * 100;
}

/* PENDING AMOUNT */

$pendingAmount = 0;

$resPending = $conn->query("
SELECT SUM(remainingAmount) as total
FROM loans
WHERE userID='$userId'
AND status='active'
");

if($rowPending = $resPending->fetch_assoc()){

    $pendingAmount =
    $rowPending['total'] ?? 0;
}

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

$newStmt->bind_param("i", $userId);
$newStmt->execute();

$newResult = $newStmt->get_result();

if($newRow = $newResult->fetch_assoc()){
    $newCustomers = $newRow['total'];
}

}


$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Total Customers</title>
    <link rel="stylesheet" href="customers.css?v=2" />
   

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
<main class="main-content">

<div class="topbar">

    <div>
        <h1>Total Customers</h1>
    </div>

    <div class="date-box">
        <?php echo date("d M Y, l"); ?>
    </div>

</div>

<!-- STATS -->

<div class="stats-grid">

    <div class="card blue">

        <h2>
            <?php echo $customerCount; ?>
        </h2>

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

        <h2>
            <?php echo $activeCustomers; ?>
        </h2>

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
            ₹<?php echo number_format($monthlyCollection); ?>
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

<!-- TABLE -->

<div id="printArea" class="table-box">

<h2 style="margin-bottom:20px;">
    Total Customers: <?php echo $customerCount; ?>
</h2>



    <div class="table-top">

        <div class="search-box">
            <input type="text" placeholder="Search Customer...">
        </div>

    <button
class="pdf-btn"
onclick="exportPDF()">

    Export PDF

</button>

    </div>

<?php if ($result->num_rows > 0): ?>

<table>

<thead>
<tr>
<th>#</th>
<th>Customer ID</th>
<th>Customer Name</th>
<th>Loan Date</th>
<th>Loan Amount</th>
<th>Total Paid</th>
<th>Remaining</th>
</tr>
</thead>

<tbody>

<?php 
$counter = $offset + 1;
while ($row = $result->fetch_assoc()):
?>

<tr>

<td><?php echo $counter++; ?></td>

<td><?php echo htmlspecialchars($row['customerID']); ?></td>

<td>
<a href="customer-details.php?id=<?php echo $row['id']; ?>">
<?php echo htmlspecialchars($row['customerFullName']); ?>
</a>
</td>

<td>
<?php 
if (!empty($row['loanDate'])) {
echo date("d/m/Y", strtotime($row['loanDate']));
} else {
echo "-";
}
?>
</td>

<td>₹ <?php echo htmlspecialchars($row['loanAmount'] ?? '0'); ?></td>

<td>₹ <?php echo htmlspecialchars($row['totalPaid'] ?? '0'); ?></td>

<td>₹ <?php echo htmlspecialchars($row['remainingAmount'] ?? '0'); ?></td>

</tr>

<?php endwhile; ?>

</tbody>

</table>

<div class="pagination-wrapper">

    <div class="pagination-info">

        Showing

        <?php echo $offset + 1; ?>

        to

        <?php
        echo min(
            $offset + $limit,
            $totalCustomers
        );
        ?>

        of

        <?php echo $totalCustomers; ?>

        entries

    </div>

    <div class="pagination">

        <!-- PREVIOUS -->

        <?php if($page > 1): ?>

        <a
        href="?page=<?php echo $page - 1; ?>"
        class="page-btn">

            ‹

        </a>

        <?php endif; ?>

        <!-- PAGE NUMBERS -->

        <?php for($i=1; $i <= $totalPages; $i++): ?>

        <a
        href="?page=<?php echo $i; ?>"
        class="page-btn
        <?php
        if($i == $page)
        echo 'active';
        ?>">

            <?php echo $i; ?>

        </a>

        <?php endfor; ?>

        <!-- NEXT -->

        <?php if($page < $totalPages): ?>

        <a
        href="?page=<?php echo $page + 1; ?>"
        class="page-btn">

            ›

        </a>

        <?php endif; ?>

    </div>

</div>

<?php else: ?>

<p>No customers found.</p>

<?php endif; ?>

</div>
<footer class="footer">
   © 2025 RinSathi. All Rights Reserved.
</footer>

</main>

    </div>
    <script>

<?php if(isset($_GET['export'])): ?>

window.onload = function(){

    window.print();

    window.onafterprint = function(){

        window.location.href =
        "totalcustomers.php";
    };
};

<?php endif; ?>
function exportPDF(){

    window.location.href =
    "totalcustomers.php?export=1";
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
