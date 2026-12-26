<?php
session_start();
require_once("db.php");

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "unauthorized"]);
    exit;
}

$userID = $_SESSION['user_id'];

$customerID = $_GET['customerID'] ?? '';

if (empty($customerID)) {
    echo json_encode([]);
    exit;
}

$loans = [];

// 🔥 SAFE LOAN FETCH (with user check)
$stmt = $conn->prepare("
SELECT * FROM loans 
WHERE customerID=? AND userID=? AND status='closed' 
ORDER BY loan_id DESC
");

$stmt->bind_param("si", $customerID, $userID);
$stmt->execute();
$loanRes = $stmt->get_result();

while ($loan = $loanRes->fetch_assoc()) {

    $loan_id = $loan['loan_id'];

    // 🔥 SAFE INSTALLMENT FETCH
    $stmt2 = $conn->prepare("
        SELECT month, amount, date 
        FROM loaninstallment 
        WHERE loan_id=? 
        ORDER BY month ASC
    ");
    $stmt2->bind_param("i", $loan_id);
    $stmt2->execute();
    $instRes = $stmt2->get_result();

    $installments = [];
    $totalPaid = 0;

    while ($inst = $instRes->fetch_assoc()) {

        $formattedDate = "";

        if (!empty($inst["date"]) && $inst["date"] != '0000-00-00' && strtotime($inst["date"])) {
            $formattedDate = date("d/m/Y", strtotime($inst["date"]));
        }

        $installments[] = [
            "month" => (int)$inst["month"],
            "amount" => (float)$inst["amount"],
            "date" => $formattedDate
        ];

        $totalPaid += $inst['amount'];
    }

    // 🔥 LOAN DATE FORMAT
    $loanDateFormatted = "";
    if (!empty($loan["loanDate"]) && $loan["loanDate"] != '0000-00-00' && strtotime($loan["loanDate"])) {
        $loanDateFormatted = date("d/m/Y", strtotime($loan["loanDate"]));
    }

    $loans[] = [
        "loanAmount" => $loan['loanAmount'],
        "loanDate" => $loanDateFormatted,
        "totalPaid" => $totalPaid,
        "remaining" => $loan['remainingAmount'],
        "installments" => $installments
    ];
}

echo json_encode($loans);
?>