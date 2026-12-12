<?php
require_once 'auth_check.php';
require_once 'config.php';

/*
 * change_password.php
 * CS2623 - Server-Side Programming
 * Final Project
 * Author: Taylor, Ashley
 * Purpose: Allow users to change their password.
*/

// Check if the page is being loaded in modal mode
$modalMode = filter_input(INPUT_GET, 'modal', FILTER_UNSAFE_RAW) === '1';

$errors = array();
$success = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $currentPassword = (string) filter_input(INPUT_POST, 'current_password', FILTER_UNSAFE_RAW);
    $newPassword = (string) filter_input(INPUT_POST, 'new_password', FILTER_UNSAFE_RAW);
    $confirmPassword = (string) filter_input(INPUT_POST, 'confirm_password', FILTER_UNSAFE_RAW);

    if (empty($currentPassword)) {
        $errors[] = "Please enter your current password.";
    }

    if (strlen($newPassword) < 8 ||
        !preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $newPassword)) {
        $errors[] = "Your new password must be at least 8 characters and contain a letter and a number.";
    }

    if ($newPassword !== $confirmPassword) {
        $errors[] = "Your new passwords do not match.";
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                "SELECT password_hash FROM users WHERE id = :user_id"
            );

            $stmt->execute(array(
                ':user_id' => $_SESSION['user_id']
            ));

            $user = $stmt->fetch();

            if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
                $errors[] = "Your current password is incorrect.";
            } else {
                $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare(
                    "UPDATE users
                     SET password_hash = :password_hash
                     WHERE id = :user_id"
                );

                $stmt->execute(array(
                    ':password_hash' => $newPasswordHash,
                    ':user_id' => $_SESSION['user_id']
                ));

                // Revoke all remembered logins
                remember_me_revoke_all($pdo, $_SESSION['user_id']);

                // Clear the current Remember Me cookie
                remember_me_clear_cookie();

                $success = "Your password has been changed successfully.";
            }

        } catch (PDOException $e) {
            error_log("Password change error: " . $e->getMessage());
            $errors[] = "Unable to change your password. Please try again.";
        }
    }
}

if ($modalMode && !empty($success)) {
    echo '<script>window.top.location.href = "dashboard.php";</script>';
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Taylor, Ashley">
    <meta name="description" content="Change your account password">
    <title>Change Password - Personal Task Tracker</title>
    <link rel="stylesheet" href="CSS/styles.css">
</head>

<body class="<?php echo $modalMode ? 'task-form-page modal-mode change-password-page' : 'task-form-page'; ?>">

<div class="task-form-container">

    <div class="task-form-card">

        <h1>Change Password</h1>

<?php
if (!empty($errors)) {
    foreach ($errors as $error) {
        echo "<p>" . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . "</p>";
    }
}

if (!empty($success)) {
    echo "<p>" . htmlspecialchars($success, ENT_QUOTES, 'UTF-8') . "</p>";
}
?>

<form action="change_password.php<?php echo $modalMode ? '?modal=1' : ''; ?>" method="POST">

    <label for="current_password">Current Password:</label>
    <input type="password" id="current_password"
           name="current_password" required>

    <label for="new_password">New Password:</label>
    <input type="password" id="new_password"
           name="new_password" required>

    <label for="confirm_password">Confirm New Password:</label>
    <input type="password" id="confirm_password"
           name="confirm_password" required>

    <button type="submit">Change Password</button>

</form>

    </div>
</div>

</body>
</html>
