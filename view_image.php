<?php
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    http_response_code(403);
    exit("Login required");
}

require_once("db.php");

if (!isset($_GET['id']) || !isset($_GET['type'])) {
    exit("Invalid request");
}

$id = intval($_GET['id']);
$type = $_GET['type'];
$userID = $_SESSION['user_id'];

// ✅ allowed types
$allowed = ["customer", "witness", "receipt"];
if (!in_array($type, $allowed)) {
    exit("Invalid type");
}

// column select
$column = "";
if ($type == "customer") $column = "customerPhoto";
if ($type == "witness") $column = "witnessPhoto";
if ($type == "receipt") $column = "receiptPhoto";

// DB check
$stmt = $conn->prepare("SELECT $column FROM customers WHERE id=? AND userID=?");
$stmt->bind_param("ii", $id, $userID);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows !== 1) {
    exit("Not found");
}

$row = $res->fetch_assoc();
$file = $row[$column];

// ✅ empty check
if (empty($file)) {
    exit("No image");
}

$path = $file;

if (!file_exists($path)) {
    exit("File not found");
}

// image show
$mime = mime_content_type($path);
header("Content-Type: $mime");

readfile($path);
exit;
?>