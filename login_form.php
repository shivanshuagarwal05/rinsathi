<?php
session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Page</title>
    <link rel="stylesheet" href="login.css">
</head>
<body>

<div class="page-wrapper">

    <div class="login-container">

        <div class="login-box">

            <!-- LOGO -->
            <div class="logo-circle">
                👥
            </div>

            <!-- TITLE -->
            <h2>
                Login to
                <span>RinSathi</span>
                Portal
            </h2>

            <div class="title-line"></div>

            <?php

if(isset($_GET['error'])){

    echo '<p class="error-msg">';

    if($_GET['error'] == 'user'){
        echo "User not found";
    }

    if($_GET['error'] == 'password'){
        echo "Invalid password";
    }

    if($_GET['error'] == 'empty'){
        echo "Please enter username and password";
    }

    if($_GET['error'] == 'locked'){
        echo "Too many attempts! Try again after 5 minutes";
    }

    if($_GET['error'] == 'db'){
        echo "Database connection failed";
    }

    echo '</p>';
}

?>

            <!-- FORM -->
            <form action="login.php" method="post">

                <!-- CSRF -->
                <input type="hidden" name="csrf_token"
                    value="<?php echo $_SESSION['csrf_token']; ?>">

                <!-- USERNAME -->
                <div class="input-group">

                    <label for="username">
                        Username
                    </label>

                    <div class="input-box">
                        <span class="icon">👤</span>

                        <input
                            type="text"
                            id="username"
                            name="username"
                            placeholder="Enter your username"
                            required
                        />
                    </div>

                </div>

                <!-- PASSWORD -->
                <div class="input-group">

                    <label for="password">
                        Password
                    </label>

                    <div class="input-box">

                        <span class="icon">🔒</span>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            required
                        />

                    </div>

                </div>

                <!-- LOGIN BUTTON -->
                <button type="submit" class="login-btn">
                    ➜ Login
                </button>

                <!-- DIVIDER -->
                <div class="divider">
                    <span>OR</span>
                </div>

                <!-- FORGOT -->
                <p class="note">

                    Forget Password?

                    <a href="forgot_password.php">
                        Click Here
                    </a>

                </p>

            </form>

        </div>

    </div>

    <!-- FOOTER -->
    <footer class="footer">
        © 2025 RinSathi Portal. All rights reserved.
    </footer>

</div>

</body>
</html>