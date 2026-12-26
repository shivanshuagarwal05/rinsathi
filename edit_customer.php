<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit;
}

$userFirstName = $_SESSION['user_first_name'] ?? 'User';

$userId = $_SESSION['user_id'];
$customerId = $_GET['id'];

require_once("db.php");
// 🔥 OLD DATA FETCH (VERY IMPORTANT)
$getOld = $conn->prepare("SELECT * FROM customers WHERE id=? AND userID=?");
$getOld->bind_param("ii", $customerId, $userId);
$getOld->execute();
$oldData = $getOld->get_result()->fetch_assoc();
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Submit hone par update karna
if ($_SERVER["REQUEST_METHOD"] === "POST"){

$conn->begin_transaction();

    try {
$fullName = trim($_POST['customerFullName']);
$fatherName = trim($_POST['customerFatherName']);
$address = trim($_POST['customerAddress']);

$dob = null;
if (!empty($_POST['customerDOB'])) {
    $dateObj = DateTime::createFromFormat('d/m/Y', $_POST['customerDOB']);
    $dob = $dateObj ? $dateObj->format('Y-m-d') : null;
}

$aadhar = trim($_POST['customerAadhar']);
$mobile = trim($_POST['customerMobile']);
$loanAmount = $_POST['loanAmount'];
    // Auto-calculate
    $givenAmount = $loanAmount - ($loanAmount * 0.10);
    $customerPayAmount = ($loanAmount / 10) * 12;

  $loanDate = null;

if (!empty($_POST['loanDate'])) {
    $dateObj = DateTime::createFromFormat('d/m/Y', $_POST['loanDate']);
    $loanDate = $dateObj ? $dateObj->format('Y-m-d') : null;
}


   $witnessName = !empty($_POST['witnessFullName']) ? $_POST['witnessFullName'] : $oldData['witnessFullName'];

$witnessFatherName = !empty($_POST['witnessFatherName']) ? $_POST['witnessFatherName'] : $oldData['witnessFatherName'];

$witnessAddress = !empty($_POST['witnessAddress']) ? $_POST['witnessAddress'] : $oldData['witnessAddress'];

$witnessDOB = $oldData['witnessDOB'];

if (!empty($_POST['witnessDOB'])) {
    $dateObj = DateTime::createFromFormat('d/m/Y', $_POST['witnessDOB']);
    $witnessDOB = $dateObj ? $dateObj->format('Y-m-d') : $oldData['witnessDOB'];
}

$witnessAadhar = !empty($_POST['witnessAadhar']) ? $_POST['witnessAadhar'] : $oldData['witnessAadhar'];

$witnessMobile = !empty($_POST['witnessMobile']) ? $_POST['witnessMobile'] : $oldData['witnessMobile'];

    $sql = "UPDATE customers SET 
        customerFullName = ?, 
        customerFatherName = ?, 
        customerAddress = ?, 
        customerDOB = ?, 
        customerAadhar = ?, 
        customerMobile = ?,
        witnessFullName = ?,
        witnessFatherName = ?,
        witnessAddress = ?,
        witnessDOB = ?,
        witnessAadhar = ?,
        witnessMobile = ?
        WHERE id = ? AND userID = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
    "ssssssssssssii",
    $fullName, $fatherName, $address, $dob, $aadhar, $mobile,
    $witnessName, $witnessFatherName, $witnessAddress, $witnessDOB, $witnessAadhar, $witnessMobile,
    $customerId, $userId
);
    $stmt->execute();

    // 🔥 GET CUSTOMER UNIQUE ID
    $cust = $conn->prepare("SELECT customerID FROM customers WHERE id = ? AND userID = ?");
    $cust->bind_param("ii", $customerId, $userId);
    $cust->execute();
    $result = $cust->get_result();
    $row = $result->fetch_assoc();
    $customerUniqueID = $row['customerID'];

    // 🔥 ACTIVE LOAN FETCH
  $getLoan = $conn->prepare("SELECT loan_id FROM loans 
WHERE customerID=? AND userID=? AND status='active' 
ORDER BY loan_id DESC LIMIT 1");

$getLoan->bind_param("si", $customerUniqueID, $userId);
$getLoan->execute();
$resLoan = $getLoan->get_result()->fetch_assoc();

$loan_id = $resLoan['loan_id'] ?? 0;
// 🔥 LOAN DATE UPDATE (FINAL)
if ($loan_id != 0) {

    

    $updateLoan = $conn->prepare("
   UPDATE loans SET
loanAmount=?,
givenAmount=?,
payAmount=?,
loanDate=?
WHERE loan_id=?
    ");

    $updateLoan->bind_param(
        "dddsi",
        $loanAmount,
        $givenAmount,
        $customerPayAmount,
        $loanDate,
        $loan_id
    );

    $updateLoan->execute();
}
$loanData = [];

if ($loan_id != 0) {
    $loanDataQ = $conn->prepare("SELECT * FROM loans WHERE loan_id=?");
    $loanDataQ->bind_param("i", $loan_id);
    $loanDataQ->execute();
    $loanData = $loanDataQ->get_result()->fetch_assoc();
}

    // 🔥 INSTALLMENT UPDATE (loan_id based)
    if (isset($_POST['installment']) && is_array($_POST['installment'])) {

        foreach ($_POST['installment'] as $month => $data) {
            $amount = floatval($data['amount']);
            if (!empty($data['date'])) {

    $parts = explode("/", $data['date']); // dd/mm/yyyy

    if (count($parts) === 3) {
        $date = $parts[2] . "-" . $parts[1] . "-" . $parts[0]; // yyyy-mm-dd
    } else {
        $date = null;
    }

} else {
    $date = null;
}

            if ($amount > 0 && !empty($date)) {

            if (strtotime($date) < strtotime($loanDate)) {

    throw new Exception(
        "Installment date cannot be before loan date"
    );
}

                $check = $conn->prepare("SELECT id FROM loaninstallment WHERE loan_id = ? AND month = ?");
                $check->bind_param("ii", $loan_id, $month);
                $check->execute();
                $check->store_result();

                if ($check->num_rows > 0) {
                    $update = $conn->prepare("UPDATE loaninstallment SET amount=?, date=? WHERE loan_id=? AND month=?");
                    $update->bind_param("dsii", $amount, $date, $loan_id, $month);
                    $update->execute();
                } else {
                    $insert = $conn->prepare("INSERT INTO loaninstallment (customerID, loan_id, month, amount, date) VALUES (?, ?, ?, ?, ?)");
                    $insert->bind_param("siids", $customerUniqueID, $loan_id, $month, $amount, $date);
                    $insert->execute();
                }
            }
        }
    }
    $totalPaid = 0;

$getPaid = $conn->prepare("
SELECT SUM(amount) as totalPaid
FROM loaninstallment
WHERE loan_id=?
");

$getPaid->bind_param("i", $loan_id);

$getPaid->execute();

$paidRow = $getPaid->get_result()->fetch_assoc();

$totalPaid = $paidRow['totalPaid'] ?? 0;

$remainingAmount =
$customerPayAmount - $totalPaid;
$updateRemaining = $conn->prepare("
UPDATE loans
SET remainingAmount=?
WHERE loan_id=?
");

$updateRemaining->bind_param(
    "di",
    $remainingAmount,
    $loan_id
);

$updateRemaining->execute();
$conn->commit();

echo "<script>alert('🔄Customer updated successfully!'); window.location.href='customer-details.php?id=$customerId';</script>";
exit;

} catch (Exception $e) {

    $conn->rollback();

    // ✅ Error log (important)
    error_log($e->getMessage());
    
    echo "<script>
alert('".$e->getMessage()."');
window.history.back();
</script>";
}

}
// Existing data fetch
$sql = "SELECT * FROM customers WHERE id = ? AND userID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $customerId, $userId);
$stmt->execute();
$result = $stmt->get_result();
$customer = $result->fetch_assoc();

// 🔥 ACTIVE LOAN FETCH
$getLoan = $conn->prepare("SELECT loan_id FROM loans 
WHERE customerID=? AND userID=? AND status='active' 
ORDER BY loan_id DESC LIMIT 1");

$getLoan->bind_param("si", $customer['customerID'], $userId);
$getLoan->execute();
$resLoan = $getLoan->get_result()->fetch_assoc();

$loan_id = $resLoan['loan_id'] ?? 0;
$loanData = [];

if ($loan_id != 0) {
    $loanDataQ = $conn->prepare("SELECT * FROM loans WHERE loan_id=?");
    $loanDataQ->bind_param("i", $loan_id);
    $loanDataQ->execute();
    $loanData = $loanDataQ->get_result()->fetch_assoc();
}

// 🔥 INSTALLMENTS FETCH (active loan)
$installments = [];

$sqlInst = "SELECT * FROM loaninstallment WHERE loan_id = ?";
$stmtInst = $conn->prepare($sqlInst);
$stmtInst->bind_param("i", $loan_id);
$stmtInst->execute();
$resultInst = $stmtInst->get_result();

while ($row = $resultInst->fetch_assoc()) {
    $installments[(int)$row['month']] = [
        'amount' => $row['amount'],
        'date' => $row['date']
    ];
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Customer</title>
   <link rel="stylesheet" href="edit_customer.css?v=10" />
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

 <div class="sidebar" id="sidebar">

    <div class="logo">

        <img
        src="./assests/images/logof.png"
        alt="RinSathi Logo"
        class="sidebar-logo">

    </div>

    <ul class="menu">
        <li>
            <a href="afterlogin.php">
                Back to Dashboard
            </a>
        </li>
    </ul>

</div>

<!-- MAIN -->

<div class="main-content">

<div class="topbar">

<div>
<h1>Edit Customer</h1>
</div>

<div class="date-box">
<?php echo date("d M Y, l"); ?>
</div>

</div>

<div class="main-card">

<div class="card-title">
<h2>👤 Edit Customer Details</h2>
</div>

<form method="POST">

<div class="form-grid">
    <div class="info-card">
<h3>👤 Customer Details</h3>
    <label>Full Name:
        <input type="text" name="customerFullName" value="<?= htmlspecialchars($customer['customerFullName']); ?>" required>
    </label>
    <label>Father's Name:
        <input type="text" name="customerFatherName" value="<?= htmlspecialchars($customer['customerFatherName']); ?>" required>
    </label>
    <label>Address:
        <textarea name="customerAddress" rows="3"><?= htmlspecialchars($customer['customerAddress']); ?></textarea>
    </label>
    <label>Date of Birth:
        <input type="text" name="customerDOB" 
value="<?= ($customer['customerDOB'] != '0000-00-00') ? date('d/m/Y', strtotime($customer['customerDOB'])) : ''; ?>" required>
    </label>
    <label>Aadhar Number:
        <input type="text" name="customerAadhar" value="<?= htmlspecialchars($customer['customerAadhar']); ?>" required>
    </label>
    <label>Mobile Number:
        <input type="text" name="customerMobile" value="<?= htmlspecialchars($customer['customerMobile']); ?>" required>
    </label>

    </div>

<div class="info-card">
<h3>👥 Witness Details</h3>

<label>Witness Full Name:
  <input type="text" name="witnessFullName" 
    value="<?= htmlspecialchars($customer['witnessFullName']); ?>">
</label>

<label>Witness Father Name:
  <input type="text" name="witnessFatherName" 
    value="<?= htmlspecialchars($customer['witnessFatherName']); ?>">
</label>

<label>Witness Address:
  <textarea name="witnessAddress"><?= htmlspecialchars($customer['witnessAddress']); ?></textarea>
</label>

<label>Witness DOB:
<input type="text" name="witnessDOB" 
value="<?= (!empty($customer['witnessDOB']) && $customer['witnessDOB'] != '0000-00-00' && strtotime($customer['witnessDOB'])) ? date('d/m/Y', strtotime($customer['witnessDOB'])) : ''; ?>">
</label>

<label>Witness Aadhar:
  <input type="text" name="witnessAadhar" 
    value="<?= htmlspecialchars($customer['witnessAadhar']); ?>">
</label>

<label>Witness Mobile:
  <input type="text" name="witnessMobile" 
    value="<?= htmlspecialchars($customer['witnessMobile']); ?>">
</label>

    </div>

<div class="info-card">
<h3>💰 Loan Details</h3>
    <label>Loan Amount:
        <input type="number" step="0.01" name="loanAmount" value="<?= htmlspecialchars($loanData['loanAmount'] ?? 0); ?>" required>
    </label>
    <label>Given Amount:
        <input type="number" step="0.01" name="givenAmount" value="<?= htmlspecialchars($loanData['givenAmount'] ?? 0); ?>" readonly>
    </label>
    <label>Customer Pay Amount:
        <input type="number" step="0.01" name="customerPayAmount" value="<?= htmlspecialchars($loanData['payAmount'] ?? 0); ?>"
 readonly>
    </label>
    <label>Loan Date:
        <input type="text" name="loanDate" 
value="<?= (!empty($loanData['loanDate']) && strtotime($loanData['loanDate'])) ? date('d/m/Y', strtotime($loanData['loanDate'])) : ''; ?>" required>
    </label>

    <button type="button" onclick="openNewLoanForm()">➕ Add New Loan</button>
<button type="button" onclick="toggleHistory()">📜 Loan History</button>

</div>

</div>

<div class="table-card">

<h3>📅 Loan Installments</h3>
    <table>
        <thead>
            <tr><th>Month</th><th>Amount</th><th>Date</th></tr>
        </thead>
        <tbody>
       <?php
$months = [
  4=>"April", 5=>"May", 6=>"June", 7=>"July",
  8=>"August", 9=>"September", 10=>"October",
  11=>"November", 12=>"December",
  1=>"January", 2=>"February", 3=>"March"
];
?>

<?php foreach ($months as $num => $name): 
    $amt = isset($installments[$num]) ? $installments[$num]['amount'] : '';
    $dt  = isset($installments[$num]) ? $installments[$num]['date'] : '';
?>

<tr>
    <td data-label="Month"><?= $name; ?></td>

    <td data-label="Amount">
        <input type="number" name="installment[<?= $num; ?>][amount]" 
        value="<?= htmlspecialchars($amt); ?>">
    </td>

    <td data-label="Date">
        <input type="text" name="installment[<?= $num; ?>][date]" 
        placeholder="dd/mm/yyyy"
        value="<?= (!empty($dt) && $dt != '0000-00-00' && strtotime($dt)) ? date('d/m/Y', strtotime($dt)) : ''; ?>">
    </td>
</tr>

<?php endforeach; ?>
        </tbody>
    </table>
    <div id="newLoanForm" style="display:none; margin-top:10px;">
    <input type="number" id="newLoanAmount" placeholder="Loan Amount">
      <input type="text" id="newLoanDate" placeholder="dd/mm/yyyy">
    <button type="button" onclick="submitNewLoan()">Submit</button>
</div>

<div id="loanHistory" style="display:none;">
    <h3>Loan History</h3>
    <div id="historyContent"></div>
</div>

    <div class="save-wrapper">
<button type="submit" class="save-btn">
💾 Save Changes
</button>

</div>

</form>

</div>

</div>

</div>

<script>
function openNewLoanForm(){
    const form = document.getElementById("newLoanForm");
    form.style.display = (form.style.display === "none") ? "block" : "none";
}

function toggleHistory(){
    let x=document.getElementById("loanHistory");
    x.style.display = (x.style.display==="none")?"block":"none";
    loadLoanHistory();
}

function submitNewLoan(){
    fetch("add_new_loan.php",{
        method:"POST",
        headers:{"Content-Type":"application/json"},
        body:JSON.stringify({
            customerID:"<?= $customer['customerID']?>",
            loanAmount:document.getElementById("newLoanAmount").value,
            loanDate:document.getElementById("newLoanDate").value
        })
    })
    .then(r=>r.json())
    .then(d=>{
        alert(d.message);
        location.reload();
    });
}

function loadLoanHistory(){
    fetch("loan_history.php?customerID=<?= $customer['customerID']?>")
    .then(r=>r.json())
    .then(data=>{
        let html="";
        data.forEach(l=>{
            const months = {
  4:"April",5:"May",6:"June",7:"July",8:"August",
  9:"September",10:"October",11:"November",12:"December",
  1:"January",2:"February",3:"March"
};

html+=`<h4>Loan ₹${l.loanAmount}</h4>`;

html+=`<p><strong>Total Paid:</strong> ₹${l.totalPaid}</p>`;
html+=`<p><strong>Remaining:</strong> ₹${l.remaining}</p>`;

html+=`<table class="loan-history-table">
<tr><th>Month</th><th>Amount</th><th>Date</th></tr>`;

l.installments.forEach(i=>{
html+=`<tr>
<td data-label="Month">${months[i.month]}</td>
<td data-label="Amount">${i.amount}</td>
<td data-label="Date">${i.date}</td>
</tr>`;
});

html+=`</table><br>`;
            
        });
        document.getElementById("historyContent").innerHTML=html;
    });
}

document.addEventListener("DOMContentLoaded", function () {
    const loanAmountInput = document.querySelector('input[name="loanAmount"]');
    const givenAmountInput = document.querySelector('input[name="givenAmount"]');
    const customerPayAmountInput = document.querySelector('input[name="customerPayAmount"]');

    function updateLoanFields() {
        const loanAmount = parseFloat(loanAmountInput.value);
        if (!isNaN(loanAmount)) {
            const givenAmount = loanAmount - (loanAmount * 0.10);
            const customerPayAmount = (loanAmount / 10) * 12;

            givenAmountInput.value = givenAmount.toFixed(2);
            customerPayAmountInput.value = customerPayAmount.toFixed(2);
        } else {
            givenAmountInput.value = '';
            customerPayAmountInput.value = '';
        }
    }

    loanAmountInput.addEventListener("input", updateLoanFields);
});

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