<?php
session_start();
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Please login first'); window.location='index.html';</script>";
    exit;
}

$userID = $_SESSION['user_id'];

/* 🔥 CUSTOMER ID GENERATE */
$stmt = $conn->prepare("SELECT customerID FROM customers WHERE userID=? ORDER BY CAST(customerID AS UNSIGNED) DESC LIMIT 1");
$stmt->bind_param("i", $userID);
$stmt->execute();
$result = $stmt->get_result();


if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $newID = (int)$row['customerID'] + 1;
} else {
    $newID = 1;
}

$generatedID = str_pad($newID, 3, "0", STR_PAD_LEFT);


/* 🔥 FORM SUBMIT */
    if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (!isset($_POST['csrf']) || $_POST['csrf'] !== $_SESSION['csrf']) {
        die("Invalid CSRF token ❌");
    }

    // बाकी code चलता रहेगा


    $customerID = $generatedID;

    $customerFullName = trim($_POST['customerFullName']);
    $customerFatherName = trim($_POST['customerFatherName']);
    $customerAddress = trim($_POST['customerAddress']);
    $dobInput = trim($_POST['customerDOB']);
$dateObj = DateTime::createFromFormat('d/m/Y', $dobInput);

if ($dateObj) {
    $customerDOB = $dateObj->format('Y-m-d');
} else {
    echo "<script>alert('Invalid Customer DOB'); window.history.back();</script>";
    exit;
}
    $customerAadhar = str_replace(' ', '', $_POST['customerAadhar']);
    $customerMobile = trim($_POST['customerMobile']);

    $witnessFullName = trim($_POST['witnessFullName']);
    $witnessFatherName = trim($_POST['witnessFatherName']);
    $witnessAddress = trim($_POST['witnessAddress']);
  $witnessDobInput = trim($_POST['witnessDOB']);
$dateObj = DateTime::createFromFormat('d/m/Y', $witnessDobInput);

if ($dateObj) {
    $witnessDOB = $dateObj->format('Y-m-d');
} else {
    echo "<script>alert('Invalid Witness DOB'); window.history.back();</script>";
    exit;
}
$witnessAadhar = str_replace(' ', '', $_POST['witnessAadhar']);
    $witnessMobile = trim($_POST['witnessMobile']);

$loanDate = null;


if (!empty($_POST['loanDate'])) {
    $inputDate = trim($_POST['loanDate']); // dd/mm/yyyy

    $dateObj = DateTime::createFromFormat('d/m/Y', $inputDate);

    if ($dateObj) {
        $loanDate = $dateObj->format('Y-m-d'); // final safe format
    } else {
        echo "<script>alert('Invalid Loan Date'); window.history.back();</script>";
exit;
    }
}
    $loanAmount = isset($_POST['loanAmount']) ? floatval($_POST['loanAmount']) : 0;
    if ($loanAmount <= 0) {
    echo "<script>alert('Invalid Loan Amount'); window.history.back();</script>";
    exit;
}
    $givenAmount = isset($_POST['givenAmount']) ? floatval($_POST['givenAmount']) : 0;
    $customerPayAmount = isset($_POST['customerPayAmount']) ? floatval($_POST['customerPayAmount']) : 0;

   /* ❌ EMPTY VALIDATION */
if (
    empty($customerFullName) ||
    empty($customerFatherName) ||
    empty($customerAddress) ||
    empty($customerDOB) ||
    empty($customerAadhar) ||
    empty($customerMobile) ||
    empty($witnessFullName) ||
    empty($witnessFatherName)
) {
    echo "<script>alert('Please fill all required fields ❌'); window.history.back();</script>";
    exit;
}
// ✅ Aadhar validation (number + 12 digit)
if (!ctype_digit($customerAadhar) || strlen($customerAadhar) != 12) {
    echo "<script>alert('Invalid Aadhar ❌'); window.history.back();</script>";
    exit;
}

// ✅ Mobile validation (number + 10 digit)
if (!ctype_digit($customerMobile) || strlen($customerMobile) != 10) {
    echo "<script>alert('Invalid Mobile ❌'); window.history.back();</script>";
    exit;
}

if (!empty($witnessAadhar) && (!ctype_digit($witnessAadhar) || strlen($witnessAadhar) != 12)) {
    echo "<script>alert('Invalid Witness Aadhar ❌'); window.history.back();</script>";
    exit;
}

if (!empty($witnessMobile) && (!ctype_digit($witnessMobile) || strlen($witnessMobile) != 10)) {
    echo "<script>alert('Invalid Witness Mobile ❌'); window.history.back();</script>";
    exit;
}

    /* ❌ PHOTO CHECK */
    if (!isset($_FILES['customerPhoto']) || $_FILES['customerPhoto']['error'] != 0) {
        echo "<script>alert('Customer photo required ❌'); window.history.back();</script>";
        exit;
    }

    /* ❌ SAME AADHAR */
    if ($customerAadhar == $witnessAadhar && !empty($witnessAadhar)) {
        echo "<script>alert('Customer & Witness Aadhar same ❌'); window.history.back();</script>";
        exit;
    }

    /* ❌ DUPLICATE AADHAR */
   $stmtCheck = $conn->prepare("
SELECT id FROM customers WHERE userID=? AND customerAadhar=?
");
$stmtCheck->bind_param("is", $userID, $customerAadhar);
$stmtCheck->execute();
$resultAadhar = $stmtCheck->get_result();

    if ($resultAadhar->num_rows > 0) {

    if (!isset($_POST['fromWitness']) || $_POST['fromWitness'] != "1") {
        echo "<script>alert('Aadhar already exists ❌'); window.history.back();</script>";
        exit;
    }

}

    /* 📸 Upload */
    $target_dir = "uploads/";

    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $file = $_FILES['customerPhoto'];

$allowed = ['jpg','jpeg','png'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

// ✅ Extension check
if(!in_array($ext, $allowed)){
    echo "<script>alert('Only JPG, JPEG, PNG allowed'); window.history.back();</script>";
exit;
}

// ✅ Size check
if($file['size'] > 10 * 1024 * 1024){
    echo "<script>alert('Max 10MB allowed.'); window.history.back();</script>";
exit;
}

// ✅ Image check
if(!getimagesize($file['tmp_name'])){
    echo "<script>alert('File is not image.'); window.history.back();</script>";
exit;
}

// ✅ Upload
$newName = uniqid() . "." . $ext;
$target_file = "uploads/" . $newName;

if(!move_uploaded_file($file['tmp_name'], $target_file)){
    echo "<script>alert('Upload failed.'); window.history.back();</script>";
exit;
}

$customerPhoto = $target_file;
/* 📸 RECEIPT PHOTO UPLOAD */
$receiptPhoto = "";

if (isset($_FILES['receiptPhoto']) && $_FILES['receiptPhoto']['error'] == 0) {

    $file = $_FILES['receiptPhoto'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if(!in_array($ext, ['jpg','jpeg','png'])){
        echo "<script>alert('Receipt: Only JPG, JPEG, PNG allowed'); window.history.back();</script>";
exit;
    }

    if($file['size'] > 10 * 1024 * 1024){
        echo "<script>alert('Receipt: Max 10MB allowed'); window.history.back();</script>";
exit;
    }

    if(!getimagesize($file['tmp_name'])){
        echo "<script>alert('Receipt is not image.'); window.history.back();</script>";
exit;
    }

    $newName = uniqid() . "_receipt." . $ext;
    $path = "uploads/" . $newName;

    if(move_uploaded_file($file['tmp_name'], $path)){
        $receiptPhoto = $path;
    }
}

/* 📸 WITNESS PHOTO UPLOAD */
$witnessPhoto = "";

if (isset($_FILES['witnessPhoto']) && $_FILES['witnessPhoto']['error'] == 0) {

    $file = $_FILES['witnessPhoto'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if(!in_array($ext, ['jpg','jpeg','png'])){
       echo "<script>alert('Witness: Only JPG, JPEG, PNG allowed'); window.history.back();</script>";
exit;
    }

    if($file['size'] > 10 * 1024 * 1024){
        echo "<script>alert('Witness: Max 10MB allowed'); window.history.back();</script>";
exit;
    }

    if(!getimagesize($file['tmp_name'])){
        echo "<script>alert('Witness file is not image.'); window.history.back();</script>";
exit;
    }

    $newName = uniqid() . "_witness." . $ext;
    $path = "uploads/" . $newName;

    if(move_uploaded_file($file['tmp_name'], $path)){
        $witnessPhoto = $path;
    }
}

    $conn->begin_transaction();

try {

    /* 💾 INSERT */
    $stmt = $conn->prepare("INSERT INTO customers (
    customerID, customerFullName, customerFatherName, customerAddress, customerDOB,
    customerAadhar, customerMobile, customerPhoto, receiptPhoto, witnessPhoto,
    witnessFullName, witnessFatherName, witnessAddress, witnessDOB, witnessAadhar, witnessMobile,
    loanDate, loanAmount, givenAmount, customerPayAmount, userID
) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

$stmt->bind_param("ssssssssssssssssssssi",
    $customerID, $customerFullName, $customerFatherName, $customerAddress, $customerDOB,
    $customerAadhar, $customerMobile, $customerPhoto, $receiptPhoto, $witnessPhoto,
    $witnessFullName, $witnessFatherName, $witnessAddress, $witnessDOB, $witnessAadhar, $witnessMobile,
    $loanDate, $loanAmount, $givenAmount, $customerPayAmount, $userID
);


$stmt2 = $conn->prepare("INSERT INTO loans 
(customerID, userID, loanAmount, givenAmount, payAmount, remainingAmount, loanDate, status)
VALUES (?,?,?,?,?,?,?,?)");

$status = "active";
$payAmount = $customerPayAmount;
$remainingAmount = $customerPayAmount;

$stmt2->bind_param("siddddss",
    $customerID, 
    $userID, 
    $loanAmount, 
    $givenAmount, 
    $payAmount, 
    $remainingAmount,
    $loanDate,   // string
    $status      // string
);
if ($stmt->execute()) {

$activityTitle = "New customer added";

$activityMessage =
"Customer $customerFullName added successfully";

$stmtLog = $conn->prepare("
INSERT INTO activity_logs
(userID, activity_title, activity_message)
VALUES (?, ?, ?)
");

$stmtLog->bind_param(
    "iss",
    $userID,
    $activityTitle,
    $activityMessage
);

$stmtLog->execute();

    if (!$stmt2->execute()) {
        throw new Exception("Loan insert failed");
    }

    $conn->commit();

      // ✅ CSRF token remove करो
    unset($_SESSION['csrf']);


    echo "
<h2 style='color:green;'>Customer Added Successfully!</h2>
<p><b>Customer ID:</b> $customerID</p>
<p>Redirecting...</p>

<script>
setTimeout(function() {
    window.location.href = 'afterlogin.php';
}, 2000);
</script>
";

exit;

} else {
    throw new Exception("Customer insert failed");
}

} catch (Exception $e) {

    $conn->rollback();

    // ✅ Error log (important)
    error_log($e->getMessage());

    echo "<script>alert('Error'); window.history.back();</script>";
}
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add Customer</title>
  <link rel="stylesheet" href="addcusdetail.css?v=2">
</head>

<body>
    <!-- MOBILE MENU BUTTON -->
<div class="mobile-menu-btn" onclick="toggleSidebar()">
  ☰
</div>

<!-- OVERLAY -->
<div class="overlay" id="overlay" onclick="closeSidebar()"></div>
<div class="container">

<div class="sidebar" id="sidebar">

<div class="logo">

  <img
  src="./assests/images/logof.png"
  alt="RinSathi Logo"
  class="sidebar-logo">

</div>

<ul>
  
  <li><a href="afterlogin.php">Back to Dashboard</a></li>
</ul>
</div>

<div class="main-content">

<div class="topbar">

  <div>
    <h1>Add New Customer</h1>
  </div>

  <div class="topbar-right">
    <div class="date-box">
      📅 <?php echo date("d M Y, l"); ?>
    </div>
  </div>

</div>

<form method="post" enctype="multipart/form-data">
    <input type="hidden" id="fromWitness" name="fromWitness" value="0">

<!-- 🔷 BOX 1 -->
<div class="form-card">

<h2>Fetch Customer from Existing Witness</h2>
<div class="fetch-row">

<input type="text"
id="searchCustomerID"
placeholder="Enter Customer ID">

<button type="button"
class="fetch-btn"
onclick="fetchCustomerFromWitness()">
Fetch
</button>

</div>

<hr>

<h2>Customer Details</h2>

<div class="customer-id">
  Customer ID: <?php echo $generatedID; ?>
</div>

<div class="form-grid">

<input
type="hidden"
name="customerID"
value="<?php echo $generatedID; ?>"
>

<div class="input-group">
<label>Full Name</label>
<input type="text"
id="customerFullName"
name="customerFullName"
placeholder="Full Name"
required>
</div>
<div class="input-group">
<label>Customer Father Name</label>
<input type="text"
id="customerFatherName"
name="customerFatherName"
placeholder="Full Name"
required>
</div>
<div class="input-group">
<label>Address</label>

<textarea
id="customerAddress"
name="customerAddress"
placeholder="Address"
required></textarea>

</div>
<div class="input-group">
<label>Customer DOB</label>
<input
type="text"
id="customerDOB"
name="customerDOB"
placeholder="dd/mm/yyyy"
maxlength="10"
oninput="formatDateInput(this)"
required>
</div>
<div class="input-group">
<label>Customer Aadhar</label>
<input type="text"
id="customerAadhar"
name="customerAadhar"
placeholder="Aadhar"
oninput="formatAadhar(this)"
required>
</div>
<div class="input-group">
<label>Mobile Number</label>
<input type="text"
id="customerMobile"
name="customerMobile"
placeholder="Mobile Number"
oninput="formatMobile(this)"
required>
</div>
<div class="input-group">
<label>Customer Photo</label>
<input type="file"
name="customerPhoto"
id="customerPhoto"
accept="image/png,image/jpeg"
onchange="handleUpload(event)"
required>
</div>

<div class="input-group">
<label>Receipt Photo</label>
<input type="file"
name="receiptPhoto"
accept="image/png,image/jpeg"
onchange="handleUpload(event)">
</div>

</div>

<div class="preview-wrapper">

<a id="previewLink" href="#" target="_blank">
  <img id="preview" src="" alt="Image Preview" 
      class="preview-image"
style="display:none;">
</a>

    

<a id="receiptLink" href="#" target="_blank">
  <img id="receiptPreview" src="" alt="Receipt Preview" 
       class="preview-image"
style="display:none;">
</a>

</div>

<!-- LIVE WITNESS CHECK -->

<div id="witnessCheckBox" style="display:none; margin-bottom:15px;">

    <div id="witnessCheckMessage"
    style="
    background:#fff3cd;
    color:#856404;
    padding:14px;
    border-radius:10px;
    font-weight:600;
    border:1px solid #ffe69c;
    ">
    </div>

</div>

<!-- 🔷 BOX 2 -->
<div class="form-card">

<h2>Fetch Witness from Existing Customer</h2>
<div class="fetch-row">

<input type="text"
id="searchWitnessCustomerID"
placeholder="Enter Customer ID">

<button type="button"
class="fetch-btn"
onclick="fetchWitnessFromCustomer()">
Fetch
</button>

</div>

<hr>

<h2>Witness Details</h2>

<div class="form-grid">

<div class="input-group">
<label>Witness Full Name</label>
<input type="text"
id="witnessFullName"
name="witnessFullName"
placeholder="Full Name"
required>
</div>
<div class="input-group">
<label>Witness Father Name</label>
<input type="text"
id="witnessFatherName"
name="witnessFatherName"
placeholder="Father's Full Name"
required>
</div>
<div class="input-group">
<label>Address</label>

<textarea
id="witnessAddress"
name="witnessAddress"
placeholder="Address"
required></textarea>

</div>
<div class="input-group">
<label>Witness DOB</label>
<input
type="text"
id="witnessDOB"
name="witnessDOB"
placeholder="dd/mm/yyyy"
maxlength="10"
oninput="formatDateInput(this)"
required>
</div>
<div class="input-group">
<label>Witness Aadhar</label>
<input type="text"
id="witnessAadhar"
name="witnessAadhar"
placeholder="Aadhar"
oninput="formatAadhar(this)"
required>
</div>
<div class="input-group">
<label>Mobile Number</label>
<input type="text"
id="witnessMobile"
name="witnessMobile"
placeholder="Mobile Number"
oninput="formatMobile(this)"
required>
</div>
<div class="input-group">
<label>Witness Photo</label>

<input type="file"
name="witnessPhoto"
onchange="handleUpload(event)">

</div>

<!-- LIVE CUSTOMER CHECK -->

<div id="customerCheckBox"
style="display:none; margin-top:15px;">

    <div id="customerCheckMessage"
    style="
    background:#d1e7dd;
    color:#0f5132;
    padding:14px;
    border-radius:10px;
    font-weight:600;
    border:1px solid #badbcc;
    ">
    </div>

</div>

</div>
<div class="preview-wrapper">
<a id="witnessLink" href="#" target="_blank">
  <img id="witnessPreview" src="" alt="Witness Preview"
       class="preview-image"
style="display:none;">
</a>

</div>
</div>

</div>

<!-- 🔷 LOAN (UNCHANGED) -->
<div class="form-card">

<h2>Loan Details</h2>

<div class="form-grid">

<div class="input-group">
<label>Loan Date</label>
<input
type="text"
name="loanDate"
placeholder="dd/mm/yyyy"
maxlength="10"
oninput="formatDateInput(this)"
required>
</div>

<div class="input-group">
<label>Loan Amount</label>
<input type="number"
id="loanAmount"
name="loanAmount"
oninput="calculateAmounts()"
required>
</div>

<div class="input-group">
<label>Given Amount</label>
<input type="text"
id="givenAmount"
name="givenAmount"
readonly>
</div>

<div class="input-group">
<label>Customer Pay Amount</label>
<input type="text"
id="customerPayAmount"
name="customerPayAmount"
readonly>
</div>

</div>

</div>

<button type="submit" class="submit-btn">Add Customer</button>

<input type="hidden" name="csrf" value="<?php echo $_SESSION['csrf']; ?>">

</form>
</div>
</div>

<script>
    function formatDateInput(input){

    let value =
    input.value.replace(/\D/g,'');

    if(value.length > 8){
        value = value.substring(0,8);
    }

    if(value.length > 4){

        value =
        value.substring(0,2) + "/" +
        value.substring(2,4) + "/" +
        value.substring(4);

    }
    else if(value.length > 2){

        value =
        value.substring(0,2) + "/" +
        value.substring(2);
    }

    input.value = value;
}
function handleUpload(event) {
    const file = event.target.files[0];
    if (!file) return;

    compressImage(file, function(compressedBlob) {

        // 🔥 नया file बनाओ
        const newFile = new File([compressedBlob], file.name, {
            type: "image/jpeg"
        });

        // 🔥 input में replace करो
        const dataTransfer = new DataTransfer();
        dataTransfer.items.add(newFile);
        event.target.files = dataTransfer.files;

        // 🔥 preview भी दिखाओ
        const name = event.target.name;

if (name === "customerPhoto") {
    previewImage(event);
}
else if (name === "receiptPhoto") {
    previewReceipt(event);
}
else if (name === "witnessPhoto") {
    previewWitness(event);
}
    });
}
function compressImage(file, callback) {
    const reader = new FileReader();

    reader.onload = function (e) {
        const img = new Image();
        img.src = e.target.result;

        img.onload = function () {
            const canvas = document.createElement("canvas");

            let width = img.width;
            let height = img.height;

            const maxWidth = 800;

            if (width > maxWidth) {
                height = height * (maxWidth / width);
                width = maxWidth;
            }

            canvas.width = width;
            canvas.height = height;

            const ctx = canvas.getContext("2d");
            ctx.drawImage(img, 0, 0, width, height);

            let quality = 0.9;

            function compressLoop() {
                canvas.toBlob(function(blob) {

                    // 🔥 जब तक 2MB से बड़ा है, compress करते रहो
                    if (blob.size > 2 * 1024 * 1024 && quality > 0.3) {
                        quality -= 0.1;
                        compressLoop();
                    } else {
                        callback(blob);
                    }

                }, "image/jpeg", quality);
            }

            compressLoop();
        };
    };

    reader.readAsDataURL(file);
}
function previewImage(event) {
    const file = event.target.files[0];
    const preview = document.getElementById("preview");
    const link = document.getElementById("previewLink");

    if (file) {
        const url = URL.createObjectURL(file);
        preview.src = url;
        link.href = url;   // 🔥 important
        preview.style.display = "block";
    }
}
function fetchCustomerFromWitness() {

  document.getElementById("fromWitness").value = "1"; // 🔥 ADD THIS

  let id = document.getElementById("searchCustomerID").value;

  fetch("getWitnessDetails.php?witnessID=" + id)
  .then(r=>r.json()).then(d=>{
    if(d.witnessFullName){
      customerFullName.value=d.witnessFullName;
      customerFatherName.value=d.witnessFatherName;
      customerAddress.value=d.witnessAddress;
      customerDOB.value = formatDateToDDMMYYYY(d.witnessDOB);
      customerAadhar.value = formatAadharValue(d.witnessAadhar);
      customerAadhar.dispatchEvent(
new Event("input")
);
      customerMobile.value = formatMobileValue(d.witnessMobile);
    }

    if (d.witnessPhoto) {
        const preview = document.getElementById("preview");
        const link = document.getElementById("previewLink");

        preview.src = d.witnessPhoto;
        link.href = d.witnessPhoto;
        preview.style.display = "block";
    }
  });
}

function fetchWitnessFromCustomer() {

  let id = document.getElementById("searchWitnessCustomerID").value;

  fetch("getCustomerDetails.php?customerID=" + id)
  .then(r=>r.json()).then(d=>{
    if(d.customerFullName){
      witnessFullName.value=d.customerFullName;
      witnessFatherName.value=d.customerFatherName;
      witnessAddress.value=d.customerAddress;
      witnessDOB.value = formatDateToDDMMYYYY(d.customerDOB);
      witnessAadhar.value = formatAadharValue(d.customerAadhar);
      witnessAadhar.dispatchEvent(
new Event("input")
);
      witnessMobile.value = formatMobileValue(d.customerMobile);
    }

    if (d.customerPhoto) {
        const preview = document.getElementById("witnessPreview");
        const link = document.getElementById("witnessLink");

        preview.src = d.customerPhoto;
        link.href = d.customerPhoto;
        preview.style.display = "block";
    } else {
        document.getElementById("witnessPreview").style.display = "none";
    }
  });
}

function calculateAmounts(){

  let l = parseFloat(loanAmount.value) || 0;

  givenAmount.value = (l * 0.9).toFixed(2);

  customerPayAmount.value = ((l / 10) * 12).toFixed(2);
}
function formatAadharValue(value) {
    value = value.replace(/\D/g, "");
    value = value.substring(0, 12);

    let formatted = value.match(/.{1,4}/g);
    return formatted ? formatted.join(" ") : value;
}

function formatAadhar(input) {
    input.value = formatAadharValue(input.value);
}
function formatDateToDDMMYYYY(dateStr) {
    if (!dateStr) return "";

    let parts = dateStr.split("-");
    return parts[2] + "/" + parts[1] + "/" + parts[0];
}
function formatMobile(input) {
    let value = input.value.replace(/\D/g, ""); // sirf digits
    value = value.substring(0, 10); // max 10 digit
    input.value = value;
}
function formatMobileValue(value) {
    value = value.replace(/\D/g, "");
    return value.substring(0, 10);
}
function previewReceipt(event) {
    const file = event.target.files[0];
    const preview = document.getElementById("receiptPreview");
    const link = document.getElementById("receiptLink");

    if (file) {
        const url = URL.createObjectURL(file);
        preview.src = url;
        link.href = url;   // 🔥 important
        preview.style.display = "block";
    }
}
function previewWitness(event) {
    const file = event.target.files[0];
    const preview = document.getElementById("witnessPreview");
    const link = document.getElementById("witnessLink");

    if (file) {
        const url = URL.createObjectURL(file);
        preview.src = url;
        link.href = url;
        preview.style.display = "block";
    }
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

    menuBtn.style.display = "none";

  } else {

    menuBtn.style.display = "flex";
  }

  lastScrollTop = currentScroll <= 0
  ? 0
  : currentScroll;

});

document
.getElementById("customerAadhar")
.addEventListener("input", function () {

    const aadhar =
    this.value.replace(/\s/g, '');

    if (aadhar.length !== 12) {

        document
        .getElementById("witnessCheckBox")
        .style.display = "none";

        return;
    }

    fetch("check_witness.php?aadhar=" + aadhar)

    .then(res => res.json())

    .then(data => {

        const box =
        document.getElementById("witnessCheckBox");

        const msg =
        document.getElementById("witnessCheckMessage");

        box.style.display = "block";

        if (data.status === "found") {

            let html =
            `⚠ This customer is already witness for ${data.count} customer(s)<br><br>`;

            data.customers.forEach(c => {

                html += `
                ${c.customerID} - ${c.customerFullName}<br>
                `;
            });

            msg.innerHTML = html;

        } else {

            msg.innerHTML =
            "✅ This customer is not witness for anyone";
        }

    });

});
document
.getElementById("witnessAadhar")
.addEventListener("input", function () {

    const aadhar =
    this.value.replace(/\s/g, '');

    if (aadhar.length !== 12) {

        document
        .getElementById("customerCheckBox")
        .style.display = "none";

        return;
    }

    fetch("check_customer.php?aadhar=" + aadhar)

    .then(res => res.json())

    .then(data => {

        const box =
        document.getElementById("customerCheckBox");

        const msg =
        document.getElementById("customerCheckMessage");

        box.style.display = "block";

        // already customer

        if (data.status === "found") {

            msg.style.background = "#d1e7dd";
            msg.style.color = "#0f5132";
            msg.style.border = "1px solid #badbcc";

            msg.innerHTML = `
            ✅ This witness is already customer<br><br>

            Customer ID:
            ${data.customer.customerID}<br>

            Name:
            ${data.customer.customerFullName}
            `;
        }

        // not customer

        else {

            msg.style.background = "#fff3cd";
            msg.style.color = "#856404";
            msg.style.border = "1px solid #ffe69c";

            msg.innerHTML =
            "⚠ This witness is not registered as customer";
        }

    });

});

</script>


</body>
</html>