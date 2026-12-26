<?php

session_start();

if(
    !isset($_SESSION['user_id'])
    || $_SESSION['role'] != 'admin'
){
    header("Location: index.php");
    exit;
}

require_once("db.php");
require_once("config.php");

require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';
require 'phpmailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;

// FORM SUBMIT

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = trim($_POST['full_name']);

    $village = trim($_POST['village']);

    $email = trim($_POST['email']);

    $username = trim($_POST['username']);

    $emailReminder =
(int)$_POST['email_reminder_enabled'];

    // AUTO PASSWORD

    $plainPassword =
    rand(100000,999999);

    // HASH PASSWORD

    $password =
    password_hash(
        $plainPassword,
        PASSWORD_DEFAULT
    );

    // CHECK DUPLICATE

    $check = $conn->prepare("
    SELECT id FROM users
    WHERE username=? OR email=?
    ");

    $check->bind_param(
        "ss",
        $username,
        $email
    );

    $check->execute();

    $res = $check->get_result();

    if ($res->num_rows > 0) {

        echo "<script>
        alert('Username or Email already exists');
        </script>";

    } else {

        // INSERT USER

        $stmt = $conn->prepare("
       INSERT INTO users
(
full_name,
village,
email,
username,
password,
first_login,
email_reminder_enabled
)
VALUES
(
?, ?, ?, ?, ?, 1, ?
)
        ");

    $stmt->bind_param(
    "sssssi",
    $full_name,
    $village,
    $email,
    $username,
    $password,
    $emailReminder
);  

        if ($stmt->execute()) {

            // SEND EMAIL

            $mail = new PHPMailer(true);

            $mail->isSMTP();

            $mail->Host = 'smtp.gmail.com';

            $mail->SMTPAuth = true;

            $mail->Username = MAIL_USER;

            $mail->Password = MAIL_PASS;

            $mail->SMTPSecure = 'tls';

            $mail->Port = 587;

            $mail->setFrom(
                MAIL_USER,
                'MicroFinance'
            );

            $mail->addAddress(
                $email,
                $full_name
            );

            $mail->isHTML(true);

            $mail->Subject =
            "Your Login Details";

            $mail->Body = "

            <h2>Welcome $full_name 👋</h2>

            <p>Your account has been created successfully.</p>

            <h3>Login Details:</h3>

            <p><strong>Username:</strong> $username</p>

            <p><strong>Password:</strong> $plainPassword</p>

            <br>

            <p>
            Please change your password after first login.
            </p>

            ";

            $mail->send();

            echo "<script>
            alert('User created and email sent');
            window.location='create_user.php';
            </script>";

        } else {

            echo "<script>
            alert('Error creating user');
            </script>";
        }
    }
}

?>

<!DOCTYPE html>

<html>

<head>

<title>Create User</title>

<style>

body{
    font-family:Arial;
    background:#f4f7fb;
    padding:30px;
}

.form-box{

    max-width:400px;

    background:white;

    padding:30px;

    border-radius:15px;

    margin:auto;
}

input{

    width:100%;

    padding:12px;

    margin-bottom:15px;
}

button{

    width:100%;

    padding:12px;

    border:none;

    background:#2563eb;

    color:white;

    cursor:pointer;
}

</style>

</head>

<body>

<div class="form-box">

<h2>Create User</h2>

<form method="POST">

<input
type="text"
name="full_name"
placeholder="Full Name"
required>

<input
type="text"
name="village"
placeholder="Village"
required>

<input
type="email"
name="email"
placeholder="Email"
required>

<input
type="text"
name="username"
placeholder="Username"
required>

<label>Email Reminder</label>

<select name="email_reminder_enabled">

    <option value="1">
        Yes
    </option>

    <option value="0">
        No
    </option>

</select>

<br><br>

<button type="submit">

Create User

</button>

</form>

</div>

</body>

</html>