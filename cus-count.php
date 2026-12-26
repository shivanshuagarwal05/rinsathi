<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    echo "Not logged in";
    exit;
}


require_once("db.php");

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM customers WHERE userID=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
  $row = $result->fetch_assoc();
  echo $row['total'];
} else {
  echo "0";
}

$conn->close();
?>
