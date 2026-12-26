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

// उपयोगकर्ता का पहला नाम प्राप्त करें (users टेबल से)
$sql_user = "SELECT full_name FROM users WHERE id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $userId);
$stmt_user->execute();
$user_result = $stmt_user->get_result();
$user_row = $user_result->fetch_assoc();
$userFirstName = $user_row['full_name'];  // उपयोगकर्ता का पहला नाम

// ग्राहक ID प्राप्त करें (URL से)
$customerId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// ग्राहक विवरण प्राप्त करें
$sql = "SELECT * FROM customers WHERE id = ? AND userID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $customerId, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $customer = $result->fetch_assoc();

    // 🔥 ACTIVE LOAN FETCH (ADD THIS)
$getLoan = $conn->prepare("SELECT * FROM loans 
WHERE customerID=? AND userID=? AND status='active' 
ORDER BY loan_id DESC LIMIT 1");

$getLoan->bind_param("si", $customer['customerID'], $userId);
$getLoan->execute();
$loanData = $getLoan->get_result()->fetch_assoc();
// CUSTOMER DOB FORMAT

$customerDOBFormatted = "";

if (
    !empty($customer['customerDOB']) &&
    $customer['customerDOB'] != '0000-00-00' &&
    strtotime($customer['customerDOB'])
) {
    $customerDOBFormatted =
        date("d/m/Y", strtotime($customer['customerDOB']));
}

// WITNESS DOB FORMAT

$witnessDOBFormatted = "";

if (
    !empty($customer['witnessDOB']) &&
    $customer['witnessDOB'] != '0000-00-00' &&
    strtotime($customer['witnessDOB'])
) {
    $witnessDOBFormatted =
        date("d/m/Y", strtotime($customer['witnessDOB']));
}

// LOAN DATE FORMAT

$formattedLoanDate = "";

if (
    !empty($loanData['loanDate']) &&
    $loanData['loanDate'] != '0000-00-00' &&
    strtotime($loanData['loanDate'])
) {
    $formattedLoanDate =
        date("d/m/Y", strtotime($loanData['loanDate']));
}

// CUSTOMER PHOTO PATH

$photoPath = htmlspecialchars($customer['customerPhoto']);

if (strpos($photoPath, 'uploads/') !== false) {
    $finalPath = $photoPath;
} else {
    $finalPath = 'uploads/' . $photoPath;
}
} else {
    echo "<script>alert('Customer not found'); window.location='afterlogin.php';</script>";
    exit;
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Customer Details</title>
    <link rel="stylesheet" href="customer-details.css?v=2" />
</head>
<body>
    <!-- MOBILE MENU BUTTON -->
<div class="mobile-menu-btn" onclick="toggleSidebar()">
  ☰
</div>

<!-- OVERLAY -->
<div class="overlay" id="overlay" onclick="closeSidebar()"></div>
    <?php if (isset($_GET['updated']) && $_GET['updated'] == 1): ?>
<script>
    alert("✅ Customer and Installments updated successfully!");
</script>
<?php endif; ?>

    <div class="container">
        <nav class="sidebar" id="sidebar">
           <div class="logo">

    <img
    src="./assests/images/logof.png"
    alt="RinSathi Logo"
    class="sidebar-logo">

</div>
            <ul>
                <li><a href="afterlogin.php">Back to Dashboard</a></li>
            </ul>
        </nav>

   
<main class="main-content">

<!-- TOPBAR -->

<div class="topbar">

    <div>
        <h1>Welcome, <?php echo htmlspecialchars($userFirstName); ?> 👋</h1>

    </div>

    <div class="date-box">
        <?php echo date("d M Y, l"); ?>
    </div>

</div>

<!-- CUSTOMER HEADER -->

<div class="customer-header">

    <div>
        <h2>Customer Details</h2>

        <p>
            Customer:
            <strong>
                <?php echo htmlspecialchars($customer['customerFullName']); ?>
            </strong>

            |

            Customer ID:
            <strong>
                <?php echo htmlspecialchars($customer['customerID']); ?>
            </strong>
        </p>
    </div>

    <a href="edit_customer.php?id=<?php echo $customerId; ?>" class="edit-btn">
        ✏️ Edit Customer
    </a>

</div>

<!-- INFO GRID -->

<div class="info-grid">

    <!-- CUSTOMER INFO -->

    <div class="info-card">

        <h3>Customer Information</h3>

        <div class="info-row">
            <span>Full Name</span>
            <strong><?php echo htmlspecialchars($customer['customerFullName']); ?></strong>
        </div>

        <div class="info-row">
            <span>Father's Name</span>
            <strong><?php echo htmlspecialchars($customer['customerFatherName']); ?></strong>
        </div>

        <div class="info-row">
            <span>Address</span>
            <strong><?php echo htmlspecialchars($customer['customerAddress']); ?></strong>
        </div>

        <div class="info-row">
            <span>Date of Birth</span>
            <strong><?php echo $customerDOBFormatted; ?></strong>
        </div>

        <div class="info-row">
            <span>Aadhar Number</span>
            <strong><?php echo htmlspecialchars($customer['customerAadhar']); ?></strong>
        </div>

        <div class="info-row">
            <span>Mobile Number</span>
            <strong><?php echo htmlspecialchars($customer['customerMobile']); ?></strong>
        </div>

    </div>

    <!-- PHOTO -->

    <div class="photo-card">

        <h3>Customer Photo</h3>

        <?php
        if (!empty($finalPath)) {
            echo "<img src='{$finalPath}' class='customer-photo'>";
        } else {
            echo "<p>No Photo Available</p>";
        }
        ?>

    </div>

    <!-- LOAN -->

    <div class="loan-card">

        <h3>Loan Details</h3>

        <div class="info-row">
            <span>Loan Date</span>
            <strong><?php echo $formattedLoanDate; ?></strong>
        </div>

        <div class="info-row">
            <span>Loan Amount</span>
            <strong>
                ₹<?php echo number_format($loanData['loanAmount'] ?? 0, 2); ?>
            </strong>
        </div>

        <div class="info-row">
            <span>Given Amount</span>
            <strong>
                ₹<?php echo number_format($loanData['givenAmount'] ?? 0, 2); ?>
            </strong>
        </div>

        <div class="amount-box">

            <p>Amount To Pay</p>

            <h2>
                ₹<?php echo number_format($loanData['payAmount'] ?? 0, 2); ?>
            </h2>

        </div>

    </div>

</div>

<!-- WITNESS -->

<div class="witness-card">

    <h3>Witness Details</h3>

    <div class="witness-grid">

        <div class="info-row">
            <span>Witness Full Name</span>
            <strong><?php echo htmlspecialchars($customer['witnessFullName']); ?></strong>
        </div>

        <div class="info-row">
            <span>Witness Father's Name</span>
            <strong><?php echo htmlspecialchars($customer['witnessFatherName']); ?></strong>
        </div>

        <div class="info-row">
            <span>Witness Address</span>
            <strong><?php echo htmlspecialchars($customer['witnessAddress']); ?></strong>
        </div>

        <div class="info-row">
            <span>Witness Date of Birth</span>
            <strong><?php echo $witnessDOBFormatted; ?></strong>
        </div>

        <div class="info-row">
            <span>Witness Aadhar Number</span>
            <strong><?php echo htmlspecialchars($customer['witnessAadhar']); ?></strong>
        </div>

        <div class="info-row">
            <span>Witness Mobile Number</span>
            <strong><?php echo htmlspecialchars($customer['witnessMobile']); ?></strong>
        </div>

    </div>

</div>

<!-- FOOTER -->

<footer class="footer">
   © 2025 RinSathi. All Rights Reserved.
</footer>

</main>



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

    menuBtn.style.display = "none";

  } else {

    menuBtn.style.display = "flex";
  }

  lastScrollTop = currentScroll <= 0
  ? 0
  : currentScroll;

});

</script>

</body>
</html>
