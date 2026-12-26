<?php

session_start();
require_once("db.php");

if (!isset($_SESSION['user_id'])) {

    echo json_encode([
        "status" => "unauthorized"
    ]);

    exit;
}

$userID = $_SESSION['user_id'];

$aadhar =
str_replace(' ', '', $_GET['aadhar'] ?? '');

if (empty($aadhar)) {

    echo json_encode([
        "status" => "empty"
    ]);

    exit;
}

$stmt = $conn->prepare("
SELECT customerID, customerFullName
FROM customers
WHERE customerAadhar = ?
AND userID = ?
LIMIT 1
");

$stmt->bind_param("si", $aadhar, $userID);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {

    $customer = $result->fetch_assoc();

    echo json_encode([

        "status" => "found",

        "customer" => $customer
    ]);

} else {

    echo json_encode([

        "status" => "not_found"
    ]);
}
?>