<?php
require_once 'Includes/session_config.php';
require_once 'config.php';
/*
 * register.php
 * CS2623 - Server-Side Programming
 * Final Project
 * Author: Taylor, Ashley
 * Purpose: Registration page for the Final Project.
 */


$errors = array();

$securityQuestions = array(
        "What was the name of your first pet?",
        "What city were you born in?",
        "What was the name of your first school?",
        "What was your childhood nickname?"
);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Retrieve and clean form values
    $username = trim(filter_input(INPUT_POST, 'username', FILTER_UNSAFE_RAW));
    $email = trim(filter_input(INPUT_POST, 'email', FILTER_UNSAFE_RAW));
    $password = (string) filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW);
    $confirmPassword = (string) filter_input(INPUT_POST, 'confirm_password', FILTER_UNSAFE_RAW);
    $securityQuestion = filter_input(INPUT_POST, 'security_question', FILTER_UNSAFE_RAW);
    $securityAnswer = trim((string) filter_input(INPUT_POST, 'security_answer', FILTER_UNSAFE_RAW));

    // Validate username
    if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
        $errors[] = "Username must be 3-20 characters and contain only letters, numbers, and underscores.";
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    // Validate password
    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password)) {
        $errors[] = "Password must be at least 8 characters and contain a letter and a number.";
    }

    if ($password !== $confirmPassword) {
        $errors[] = "Passwords do not match.";
    }

    // Validate security question and answer
    if (!in_array($securityQuestion, $securityQuestions, true)) {
        $errors[] = "Please select a valid security question.";
    }

    if (empty($securityAnswer) || strlen($securityAnswer) > 100) {
        $errors[] = "Security answer is required and must be 100 characters or fewer.";
    }

    // Continue if there are no validation errors
    if (empty($errors)) {

        try {
            // Check whether username or email already exists
            $stmt = $pdo->prepare(
                "SELECT id FROM users
                 WHERE username = :username OR email = :email"
            );

            $stmt->execute(array(
                ':username' => $username,
                ':email' => $email
            ));

            if ($stmt->fetch()) {
                $errors[] = "That username or email is already registered.";
            } else {

                // Securely hash the password
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $securityAnswerHash = password_hash(strtolower($securityAnswer), PASSWORD_DEFAULT);

                // Insert the new user
                $stmt = $pdo->prepare(
                    "INSERT INTO users (
                        username, email, password_hash,
                        security_question, security_answer_hash, created_at
                    )
                    VALUES (
                        :username, :email, :password_hash,
                        :security_question, :security_answer_hash, NOW()
                    )"
                );

                $stmt->execute(array(
                    ':username' => $username,
                    ':email' => $email,
                    ':password_hash' => $passwordHash,
                    ':security_question' => $securityQuestion,
                    ':security_answer_hash' => $securityAnswerHash
                ));

                // Log the user in
                session_regenerate_id(true);

                $_SESSION['user_id'] = $pdo->lastInsertId();
                $_SESSION['username'] = $username;

                header("Location: dashboard.php");
                exit;
            }

        } catch (PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
            $errors[] = "Unable to complete registration. Please try again.";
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
    <meta name="description" content="CS2623 Server-Side Programming - Final Project - Registration Page">
    <meta name="keywords" content="PHP, server-side, CS2623, OCCC, database, registration, login">
    <title>Register - Create an Account</title>
    <link rel="stylesheet" href="CSS/styles.css">
</head>

<body class="register-page">

<div class="register-layout">

    <div class="register-left">
        <img src="Images/task-tracker-logo.png"
             alt="Personal Task Tracker Logo"
             class="register-logo">
    </div>

    <div class="register-right">
        <div class="register-card">

        <h1>Create an Account</h1>

    <?php
    if (!empty($errors)) {
        foreach ($errors as $error) {
            echo "<p class='error'>" . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . "</p>";
        }
    }
    ?>

    <form action="register.php" method="POST">

        <label for="username">Username:</label>
        <input type="text" id="username" name="username" placeholder="Username" required>

        <label for="email">Email:</label>
        <input type="email" id="email" name="email" placeholder="Email" required>

        <label for="password">Password:</label>
        <input type="password" id="password" name="password" placeholder="Password" required>

        <label for="confirm_password">Confirm Password:</label>
        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm Password" required>

        <label for="security_question">Security Question:</label>
        <select id="security_question" name="security_question" required>
            <option value="">Select a security question</option>
            <?php foreach ($securityQuestions as $question) { ?>
                <option value="<?php echo htmlspecialchars($question, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php echo (isset($securityQuestion) && $securityQuestion === $question) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($question, ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php } ?>
        </select>

        <label for="security_answer">Security Answer:</label>
        <input type="text" id="security_answer" name="security_answer"
               placeholder="Your answer" maxlength="100" required>

        <button type="submit">Register</button>


    </form>

        <p>Already have an account? <a href="login.php">Login here</a></p>

        </div>
    </div>
</div>

<?php include 'Includes/footer.php'; ?>

</body>
</html>