<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

if (isset($_GET['witnessID'])) {

    $userID = $_SESSION['user_id'];
    $witnessID = trim($_GET['witnessID']);

    $stmt = $conn->prepare("SELECT * FROM customers WHERE customerID=? AND userID=?");
    $stmt->bind_param("si", $witnessID, $userID); // ✅ correct variable
    $stmt->execute();

    $result = $stmt->get_result(); // ✅ only this (no query)

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        echo json_encode([
            "witnessFullName" => $row["witnessFullName"],
            "witnessFatherName" => $row["witnessFatherName"],
            "witnessAddress" => $row["witnessAddress"],
            "witnessDOB" => $row["witnessDOB"],
            "witnessAadhar" => $row["witnessAadhar"],
            "witnessMobile" => $row["witnessMobile"],
            "witnessPhoto" => $row["witnessPhoto"],
        ]);
    } else {
        echo json_encode(["error" => "No record found"]);
    }
}
?>