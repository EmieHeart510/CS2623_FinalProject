<?php
require_once 'Includes/session_config.php';
require_once 'config.php';
require_once 'Includes/remember_me.php';

/*
 * login.php
 * CS2623 - Server-Side Programming
 * Final Project
 * Author: Taylor, Ashley
 * Purpose: Login page for the Final Project.
 */

$error ="";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $username = trim(filter_input(INPUT_POST, 'username', FILTER_UNSAFE_RAW));
    $password = (string) filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW);

    if (empty($username) || empty ($password)){

        $error = "Please enter both your username and password.";

    } else {

        try {

            //Find the user in the database
            $stmt = $pdo->prepare("SELECT id, username, password_hash FROM users WHERE username = :username");
            $stmt->execute(array(':username' => $username));
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];

                // Create a persistent login if Remember Me is checked
                $rememberMe = filter_input(INPUT_POST, 'remember_me', FILTER_UNSAFE_RAW);

                if ($rememberMe === '1') {
                    remember_me_create($pdo, $user['id']);
                } else {
                    remember_me_clear_cookie();
                }

                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid username or password.";
            }

        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            $error = "Unable to log in. Please try again later.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Taylor, Ashley">
    <meta name="description" content="CS2623 Server-Side Programming - Final Project - Login Page">
    <title>Login - Personal Task Tracker</title>
    <link rel="stylesheet" href="CSS/styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@900&display=swap" rel="stylesheet">
</head>

<body class="login-page">

<div class="login-container">

    <img src="Images/task-tracker-logo.png"
         alt="Personal Task Tracker Logo"
         class="login-logo">

    <div class="login-card">

        <h1>Welcome</h1>

        <?php
        if (!empty($error)) {
            echo "<p class=\"error-message\">" .
                    htmlspecialchars($error, ENT_QUOTES, 'UTF-8') .
                    "</p>";
        }
        ?>

        <form action="login.php" method="POST">

            <label for="username">Username:</label>
            <input type="text" id="username" name="username"
                   placeholder="Username" required>

            <label for="password">Password:</label>
            <input type="password" id="password" name="password"
                   placeholder="Password" required>

            <div class="remember-me">
                <label for="remember_me">
                    <input type="checkbox" id="remember_me" name="remember_me" value="1">
                    Remember Me (30 days)
                </label>
            </div>

            <button type="submit">Login</button>

        </form>

        <p><a href="forgot_password.php">Forgot Password?</a></p>

        <p>Don't have an account?
            <a href="register.php">Register here</a>
        </p>

    </div>
</div>

<?php include 'Includes/footer.php'; ?>

</body>
</html>