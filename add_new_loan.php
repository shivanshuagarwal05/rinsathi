<?php
session_start();
require_once("db.php");

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "unauthorized"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$customerID = $data['customerID'];
$newLoanAmount = floatval($data['loanAmount']);
if ($newLoanAmount <= 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid loan amount"
    ]);
    exit;
}
$loanDate = null;

if (!empty($data['loanDate'])) {
    $dateObj = DateTime::createFromFormat('d/m/Y', $data['loanDate']);
    $loanDate = $dateObj ? $dateObj->format('Y-m-d') : null;
}

$userID = $_SESSION['user_id'];

$conn->begin_transaction();

try {

// 🔥 STEP 1: LAST LOAN FETCH (status ignore)
$loanQuery = $conn->prepare("SELECT * FROM loans 
WHERE customerID = ? AND userID = ? AND status='active' 
ORDER BY loanDate DESC LIMIT 1");
$loanQuery->bind_param("si", $customerID, $userID);
$loanQuery->execute();
$result = $loanQuery->get_result();

$oldRemaining = 0;
$oldLoanId = null;

if ($result->num_rows > 0) {
    $loan = $result->fetch_assoc();
    $oldLoanId = $loan['loan_id'];

    // 🔥 total paid calculate
    $paidQuery = $conn->prepare("SELECT SUM(amount) as totalPaid FROM loaninstallment WHERE loan_id = ?");
    $paidQuery->bind_param("i", $oldLoanId);
    $paidQuery->execute();
    $paidResult = $paidQuery->get_result()->fetch_assoc();

    $totalPaid = floatval($paidResult['totalPaid']);
    $oldRemaining = $loan['payAmount'] - $totalPaid;

    if ($oldRemaining < 0) $oldRemaining = 0;

    // 🔥 OLD LOAN CLOSE
    $close = $conn->prepare("UPDATE loans 
                             SET status='closed', remainingAmount=? 
                             WHERE loan_id=?");
    $close->bind_param("di", $oldRemaining, $oldLoanId);
    $close->execute();
}


// 🔥 STEP 3: New loan calculation
$givenAmount = $newLoanAmount * 0.9;
$payAmount = ($newLoanAmount / 10) * 12;

// 👉 adjust old remaining
$finalGiven = $givenAmount - $oldRemaining;

// ✅ negative protection
if ($finalGiven < 0) {
    $finalGiven = 0;
}

// 🔥 STEP 4: New loan insert (ACTIVE)
$insert = $conn->prepare("INSERT INTO loans 
(customerID, userID, loanAmount, givenAmount, payAmount, remainingAmount, loanDate, status)
VALUES (?, ?, ?, ?, ?, ?, ?, 'active')");

$insert->bind_param("sidddds", 
    $customerID, $userID, 
    $newLoanAmount, 
    $finalGiven, 
    $payAmount, 
    $payAmount, 
    $loanDate
);

$insert->execute();

$conn->commit();


echo json_encode([
    "status" => "success",
    "message" => "✅ New loan added successfully",
    "oldRemaining" => $oldRemaining,
    "finalGiven" => $finalGiven
]);
}catch (Exception $e) {

    $conn->rollback();

    // ✅ Error log (important)
    error_log($e->getMessage());

    echo json_encode([
        "status" => "error",
        "message" => "Transaction failed"
    ]);
}
?>