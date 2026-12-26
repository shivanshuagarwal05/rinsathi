<?php
session_start(); // 🔑 Session start karo sabse pehle

ini_set('session.cookie_httponly', 1);

if(isset($_SERVER['HTTPS'])){
    ini_set('session.cookie_secure', 1);
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}

require_once("db.php");

if (isset($_SESSION['lock_time'])) {
    $elapsed = time() - $_SESSION['lock_time'];

    if ($elapsed < 300) { // 5 minutes
        echo "<script>alert('Too many attempts! Try again after 5 minutes'); window.history.back();</script>";
        exit;
    } else {
        $_SESSION['login_attempts'] = 0;
        unset($_SESSION['lock_time']);
    }
}

if ($conn->connect_error) {
    echo "<script>alert('Database connection failed'); window.history.back();</script>";
    $conn->close();
exit;
}

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    exit;
}
    
    if ($_SESSION['login_attempts'] >= 5) {
    $_SESSION['lock_time'] = time();
    echo "<script>alert('Too many attempts! Locked for 5 minutes'); window.history.back();</script>";
    $conn->close();
    exit;
}
    $username = trim($_POST['username']);
    $password = $_POST['password'];

if ($username === '' || $password === '') {
    header("Location: login_form.php?error=empty");
exit;
    $conn->close();
    exit;
}

    // Query to get the user data from the database
    $stmt = $conn->prepare("SELECT * FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
    

    if ($result->num_rows > 0) {
        // User found, verify password
        $row = $result->fetch_assoc();
        if (password_verify($password, $row['password'])) {
            $_SESSION['login_attempts'] = 0;   // 🔥 RESET

        session_regenerate_id(true); // 🔥 security
            // ✅ Login successful, set session
            $_SESSION['user_id'] = $row['id']; // Assuming 'id' is primary key in users table

            $_SESSION['user_first_name'] = $row['full_name']; // Assuming you have this column
            $_SESSION['role'] = $row['role'];
            
// 🔥 FIRST LOGIN CHECK
if ($row['first_login'] == 1) {
    header("Location: change_password.php");
    exit;
}
            // ✅ Redirect to after login page
            header("Location: afterlogin.php");
            $conn->close();
            exit;
        }else {
    $_SESSION['login_attempts']++;   // 🔥 ADD
    header("Location: login_form.php?error=password");
exit;
    $conn->close();
    exit;
}
    } else {
    $_SESSION['login_attempts']++;   // 🔥 ADD
    header("Location: login_form.php?error=user");
exit;
    $conn->close();
    exit;
}

    $conn->close();
}
?>
