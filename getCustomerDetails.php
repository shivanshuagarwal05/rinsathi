<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

if (isset($_GET['customerID'])) {

    $userID = $_SESSION['user_id'];
    $customerID = trim($_GET['customerID']);

    $stmt = $conn->prepare("SELECT * FROM customers WHERE customerID=? AND userID=?");
$stmt->bind_param("si", $customerID, $userID);
$stmt->execute();

$result = $stmt->get_result();


    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        echo json_encode([
            "customerFullName" => $row["customerFullName"],
            "customerFatherName" => $row["customerFatherName"],
            "customerAddress" => $row["customerAddress"],
            "customerDOB" => $row["customerDOB"],
            "customerAadhar" => $row["customerAadhar"],
            "customerMobile" => $row["customerMobile"],
            "customerPhoto" => $row["customerPhoto"]
        ]);
    } else {
        echo json_encode(["error" => "No record found"]);
    }
}
?>