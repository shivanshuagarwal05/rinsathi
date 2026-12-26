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

$aadhar = str_replace(' ', '', $_GET['aadhar'] ?? '');

if (empty($aadhar)) {

    echo json_encode([
        "status" => "empty"
    ]);

    exit;
}

$stmt = $conn->prepare("
SELECT customerID, customerFullName
FROM customers
WHERE witnessAadhar = ?
AND userID = ?
");

$stmt->bind_param("si", $aadhar, $userID);

$stmt->execute();

$result = $stmt->get_result();

$customers = [];

while ($row = $result->fetch_assoc()) {

    $customers[] = $row;
}

if (count($customers) > 0) {

    echo json_encode([

        "status" => "found",

        "count" => count($customers),

        "customers" => $customers
    ]);

} else {

    echo json_encode([

        "status" => "not_found"
    ]);
}
?>