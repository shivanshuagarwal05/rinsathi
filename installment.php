<?php
header("Content-Type: application/json");
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status"=>"unauthorized"]);
    exit;
}

$userID = $_SESSION['user_id'];
require_once("db.php");

$data = json_decode(file_get_contents("php://input"), true);

$customerID = $data["customerID"];
$loanID = (int)$data["loan_id"];
$installments = $data["installments"];

$conn->begin_transaction();

try {

// 🔥 Loan fetch
$stmtLoan = $conn->prepare("
SELECT * FROM loans WHERE loan_id=? AND userID=?
");
$stmtLoan->bind_param("ii", $loanID, $userID);
$stmtLoan->execute();
$loanRes = $stmtLoan->get_result();

if ($loanRes->num_rows == 0) {
    $conn->rollback();
    echo json_encode(["status" => "error", "message" => "Loan not found"]);
    exit;
}

$loan = $loanRes->fetch_assoc();

if ($loan['userID'] != $userID) {
    $conn->rollback();
    echo json_encode([
        "status"=>"error",
        "message"=>"Unauthorized"
    ]);
    exit;
}

$customerPayAmount = $loan['payAmount'];

$loanDate = $loan['loanDate'];


// 🔥 Loop installments
foreach ($installments as $inst) {

    $month = (int)$inst["month"];
    $amount = (float)$inst["amount"];


    $date = null;
    if (!empty($inst["date"])) {
        $parts = explode("/", $inst["date"]);
        if (count($parts) === 3) {
            $date = $parts[2] . "-" . $parts[1] . "-" . $parts[0];
        }
    }


    if ($amount > 0 && !empty($date)) {

    if (strtotime($date) < strtotime($loanDate)) {

    $conn->rollback();

    echo json_encode([
        "status" => "error",
        "message" => "Installment date cannot be before loan date"
    ]);

    exit;
}

    
    $stmtLog = $conn->prepare("
INSERT INTO activity_logs
(userID, activity_title, activity_message)
VALUES (?, ?, ?)
");

$activityTitle = "Payment received";

$monthName = date("F", mktime(0, 0, 0, $month, 10));

$formattedDate = date("d/m/Y", strtotime($date));

$activityMessage =
"₹$amount added | Month: $monthName | Customer ID $customerID | Date $formattedDate";

$stmtLog->bind_param(
    "iss",
    $userID,
    $activityTitle,
    $activityMessage
);

$stmtLog->execute();

        // 🔥 Check existing
        $stmtCheck = $conn->prepare("
            SELECT id FROM loaninstallment 
            WHERE loan_id=? AND month=?
        ");
        $stmtCheck->bind_param("ii", $loanID, $month);
        $stmtCheck->execute();
        $checkRes = $stmtCheck->get_result();

        

        if ($checkRes->num_rows > 0) {

            // 🔥 UPDATE
            $stmtUpdate = $conn->prepare("
                UPDATE loaninstallment 
                SET amount=?, date=? 
                WHERE loan_id=? AND month=?
            ");
            $stmtUpdate->bind_param("dsii", $amount, $date, $loanID, $month);
            $stmtUpdate->execute();

        } else {

            // 🔥 INSERT
            $stmtInsert = $conn->prepare("
                INSERT INTO loaninstallment 
                (customerID, loan_id, month, amount, date) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmtInsert->bind_param("siids", $customerID, $loanID, $month, $amount, $date);
            $stmtInsert->execute();
        }
    }
}

// 🔥 TOTAL PAID
$stmtPaid = $conn->prepare("
    SELECT SUM(amount) AS totalPaid 
    FROM loaninstallment 
    WHERE loan_id=?
");
$stmtPaid->bind_param("i", $loanID);
$stmtPaid->execute();
$paidRes = $stmtPaid->get_result();
$row = $paidRes->fetch_assoc();
$totalPaid = (float)$row["totalPaid"];

// 🔥 REMAINING
$remainingBalance = $customerPayAmount - $totalPaid;
if ($remainingBalance < 0) $remainingBalance = 0;

// 🔥 UPDATE LOAN
$stmtUpdateLoan = $conn->prepare("
    UPDATE loans SET remainingAmount=? WHERE loan_id=?
");
$stmtUpdateLoan->bind_param("di", $remainingBalance, $loanID);
$stmtUpdateLoan->execute();
$status =
($remainingBalance <= 0.00)
? 'closed'
: 'active';

$stmtStatus = $conn->prepare("
UPDATE loans
SET status=?
WHERE loan_id=?
");

$stmtStatus->bind_param(
"si",
$status,
$loanID
);

if (!$stmtStatus->execute()) {

    die($stmtStatus->error);
}
$conn->commit();

echo json_encode([
    "status" => "success",
    "message" => "Installments saved successfully",
    "totalPaid" => $totalPaid,
    "remainingBalance" => $remainingBalance
]);
} catch (Exception $e) {

    $conn->rollback();

    // ✅ Error log (important)
    error_log($e->getMessage());

    echo json_encode([
        "status" => "error",
        "message" => "Transaction failed"
    ]);
}
?>