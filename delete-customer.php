<?php
include 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status"=>"unauthorized"]);
    exit;
}

$userID = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["customerID"])) {

    $customerID = $_POST["customerID"];

    $check = $conn->prepare("
SELECT customerID FROM customers WHERE customerID=? AND userID=?
");
$check->bind_param("si", $customerID, $userID);
$check->execute();
$res = $check->get_result();

if ($res->num_rows === 0) {
    echo json_encode([
        "status"=>"error",
        "message"=>"Unauthorized"
    ]);
    exit;
}

    // 🔥 1. DELETE INSTALLMENTS
    $stmt1 = $conn->prepare("
DELETE FROM loaninstallment 
WHERE customerID=? 
AND customerID IN (
    SELECT customerID FROM customers WHERE userID=?
)
");
$stmt1->bind_param("si", $customerID, $userID);
$stmt1->execute(); 

    // 🔥 2. DELETE LOANS (IMPORTANT)
    $stmtLoan = $conn->prepare("
DELETE FROM loans WHERE customerID=? AND userID=?
");
$stmtLoan->bind_param("si", $customerID, $userID);
    $stmtLoan->execute();

$stmt2 = $conn->prepare("DELETE FROM customers WHERE customerID = ? AND userID = ?");
$stmt2->bind_param("si", $customerID, $userID);

    if ($stmt2->execute()) {
        echo json_encode([
            "status" => "success",
            "message" => "Customer deleted successfully."
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Error deleting customer: " . $conn->error
        ]);
    }

    $stmt1->close();
    $stmtLoan->close();
    $stmt2->close();

} else {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid request."
    ]);
}

$conn->close();
?>