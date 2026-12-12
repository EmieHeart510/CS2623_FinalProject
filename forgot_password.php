
<?php
session_start();
require_once 'config.php';

/*
 * forgot_password.php
 * CS2623 - Server-Side Programming
 * Final Project
 * Author: Taylor, Ashley
 * Purpose: Forgot password page for the Final Project.
 */

$errors = array();
$success = "";
$userRecord = null;
$username = "";
$recoveryVerified = false;

// Process form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $username = trim(
        filter_input(INPUT_POST, 'username', FILTER_UNSAFE_RAW)
    );

    if (!empty($username)) {

        try {
            // Find the user in the database
            $stmt = $pdo->prepare(
                "SELECT id, security_question, security_answer_hash
                 FROM users
                 WHERE username = :username"
            );

            $stmt->execute(array(
                ':username' => $username
            ));

            $userRecord = $stmt->fetch();

            if (!$userRecord) {
                $errors[] = "Unable to verify the account. Please check your information and try again.";

            } elseif (filter_input(INPUT_POST, 'new_password', FILTER_UNSAFE_RAW) !== null) {

                // Verify that the security question was answered correctly
                if (!isset($_SESSION['recovery_user_id']) ||
                    $_SESSION['recovery_user_id'] != $userRecord['id']) {

                    $errors[] = "Please verify your security answer first.";

                } else {

                    $recoveryVerified = true;

                    // Retrieve new password values
                    $newPassword = (string) filter_input(
                        INPUT_POST,
                        'new_password',
                        FILTER_UNSAFE_RAW
                    );

                    $confirmPassword = (string) filter_input(
                        INPUT_POST,
                        'confirm_password',
                        FILTER_UNSAFE_RAW
                    );

                    // Validate new password
                    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $newPassword)) {

                        $errors[] = "Password must be at least 8 characters and contain a letter and a number.";

                    } elseif ($newPassword !== $confirmPassword) {

                        $errors[] = "Passwords do not match.";

                    } else {

                        // Hash the new password
                        $passwordHash = password_hash(
                            $newPassword,
                            PASSWORD_DEFAULT
                        );

                        // Update the user's password
                        $stmt = $pdo->prepare(
                            "UPDATE users
                             SET password_hash = :password_hash
                             WHERE id = :user_id"
                        );

                        $stmt->execute(array(
                            ':password_hash' => $passwordHash,
                            ':user_id' => $userRecord['id']
                        ));

                        // Clear recovery session
                        unset($_SESSION['recovery_user_id']);

                        $success = "Your password has been reset. You can now log in.";

                        $userRecord = null;
                        $recoveryVerified = false;
                    }
                }

            } elseif (filter_input(INPUT_POST, 'security_answer', FILTER_UNSAFE_RAW) !== null) {

                // Retrieve and normalize security answer
                $securityAnswer = strtolower(trim(
                    filter_input(
                        INPUT_POST,
                        'security_answer',
                        FILTER_UNSAFE_RAW
                    )
                ));

                // Verify the security answer
                if (password_verify(
                    $securityAnswer,
                    $userRecord['security_answer_hash']
                )) {

                    $_SESSION['recovery_user_id'] = $userRecord['id'];
                    $recoveryVerified = true;

                } else {

                    $errors[] = "Incorrect security answer. Please try again.";
                }
            }

        } catch (PDOException $e) {

            error_log("Password recovery error: " . $e->getMessage());

            $errors[] = "Unable to process your request. Please try again.";
        }

    } else {

        $errors[] = "Please enter your username.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Taylor, Ashley">
    <meta name="description" content="Password Recovery">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="CSS/styles.css">
</head>

<body class="register-page forgot-password-page">

<div class="register-layout">

    <!-- Left Side: Logo -->
    <div class="register-left">
        <img src="Images/task-tracker-logo.png"
             alt="Personal Task Tracker"
             class="register-logo">
    </div>

    <!-- Right Side: Password Recovery -->
    <div class="register-right">
        <div class="register-card">

            <h1>Forgot Password</h1>

            <?php
            // Display error messages
            if (!empty($errors)) {
                foreach ($errors as $error) {
                    echo "<p class=\"error\">" . htmlspecialchars(
                                    $error,
                                    ENT_QUOTES,
                                    'UTF-8'
                            ) . "</p>";
                }
            }

            // Display success message
            if (!empty($success)) {
                echo "<p>" . htmlspecialchars(
                                $success,
                                ENT_QUOTES,
                                'UTF-8'
                        ) . "</p>";
            }
            ?>

            <?php if (!empty($success)) { ?>

                <p><a href="login.php">Return to Login</a></p>

            <?php } elseif (!$userRecord) { ?>

                <!-- Step 1: Find account -->
                <form action="forgot_password.php" method="POST">

                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username"
                           placeholder="Enter your username" required>

                    <button type="submit">Find Account</button>

                </form>

            <?php } elseif ($recoveryVerified) { ?>

                <!-- Step 3: Reset password -->
                <h2>Choose a New Password</h2>

                <form action="forgot_password.php" method="POST">

                    <input type="hidden" name="username"
                           value="<?php echo htmlspecialchars(
                                   $username,
                                   ENT_QUOTES,
                                   'UTF-8'
                           ); ?>">

                    <label for="new_password">New Password:</label>
                    <input type="password" id="new_password"
                           name="new_password" required>

                    <label for="confirm_password">Confirm New Password:</label>
                    <input type="password" id="confirm_password"
                           name="confirm_password" required>

                    <button type="submit">Reset Password</button>

                </form>

            <?php } else { ?>

                <!-- Step 2: Verify security answer -->
                <h2>Verify Your Identity</h2>

                <p>
                    <?php echo htmlspecialchars(
                            $userRecord['security_question'],
                            ENT_QUOTES,
                            'UTF-8'
                    ); ?>
                </p>

                <form action="forgot_password.php" method="POST">

                    <input type="hidden" name="username"
                           value="<?php echo htmlspecialchars(
                                   $username,
                                   ENT_QUOTES,
                                   'UTF-8'
                           ); ?>">

                    <label for="security_answer">Security Answer:</label>
                    <input type="text" id="security_answer"
                           name="security_answer"
                           placeholder="Enter your answer"
                           maxlength="100" required>

                    <button type="submit">Verify Answer</button>

                </form>

            <?php } ?>

            <?php if (empty($success)) { ?>
                <p><a href="login.php">Back to Login</a></p>
            <?php } ?>

        </div>
    </div>

</div>

<?php include 'Includes/footer.php'; ?>

</body>
</html>