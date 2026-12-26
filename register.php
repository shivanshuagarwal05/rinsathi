<?php

require_once("db.php");

if ($conn->connect_error) {
    echo "<script>alert('Database connection failed');</script>";
exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = trim($_POST['name']);
    $village = trim($_POST['village']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $raw_password = $_POST['password'];

    // ✅ Empty check
    if(empty($full_name) || empty($email) || empty($username) || empty($raw_password)){
        echo "<script>alert('All fields are required'); window.history.back();</script>";
exit;
    }

    // ✅ Email validation
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        echo "<script>alert('Invalid email'); window.history.back();</script>";
exit;
    }

    // ✅ Password length
    if(strlen($raw_password) < 6){
       echo "<script>alert('Password must be at least 6 characters'); window.history.back();</script>";
exit;
    }

    $password = password_hash($raw_password, PASSWORD_DEFAULT);

    // ✅ Duplicate check
    $check = $conn->prepare("SELECT id FROM users WHERE username=? OR email=?");
    $check->bind_param("ss", $username, $email);
    $check->execute();
    $res = $check->get_result();

    if($res->num_rows > 0){
        echo "<script>alert('Username or Email already exists'); window.history.back();</script>";
exit;
    }
    $check->close();

    // ✅ Insert
    $stmt = $conn->prepare("INSERT INTO users (full_name, village, email, username, password, first_login) VALUES (?, ?, ?, ?, ?, 1)");
    $stmt->bind_param("sssss", $full_name, $village, $email, $username, $password);

    if ($stmt->execute()) {
        echo "<script>alert('Registration successful'); window.location='index.html';</script>";
exit;
    } else {
        echo "<script>alert('Something went wrong. Please try again'); window.history.back();</script>";
exit;
    }

    $stmt->close();
    $conn->close();
}
?>