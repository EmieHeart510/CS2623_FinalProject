
<?php
/*
 * delete_account.php
 * CS2623 - Server-Side Programming
 * Final Project
 * Author: Taylor, Ashley
 * Purpose: Permanently delete the user's account and tasks.
 */

require_once 'auth_check.php';
require_once 'config.php';

// Check whether the page is being loaded in modal mode
$modalMode = filter_input(INPUT_GET, 'modal', FILTER_UNSAFE_RAW) === '1';

$errors = array();

// Generate a CSRF protection token
if (!isset($_SESSION['delete_account_token'])) {
    $strong = false;
    $tokenBytes = openssl_random_pseudo_bytes(32, $strong);

    if ($tokenBytes !== false && $strong) {
        $_SESSION['delete_account_token'] = bin2hex($tokenBytes);
    } else {
        error_log("Unable to generate account deletion security token.");
        $errors[] = "Unable to load account deletion. Please try again.";
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $currentPassword = (string) filter_input(
        INPUT_POST, 'current_password', FILTER_UNSAFE_RAW
    );

    $confirmation = (string) filter_input(
        INPUT_POST, 'confirmation', FILTER_UNSAFE_RAW
    );

    $submittedToken = (string) filter_input(
        INPUT_POST, 'delete_account_token', FILTER_UNSAFE_RAW
    );

    // Validate the security token
    if (!isset($_SESSION['delete_account_token']) ||
        $submittedToken !== $_SESSION['delete_account_token']) {
        $errors[] = "Your request could not be verified. Please try again.";
    }

    if (empty($currentPassword)) {
        $errors[] = "Please enter your current password.";
    }

    if ($confirmation !== 'DELETE') {
        $errors[] = "Please type DELETE to confirm account removal.";
    }

    if (empty($errors)) {
        try {

            // Verify the current password
            $stmt = $pdo->prepare(
                "SELECT password_hash
                 FROM users
                 WHERE id = :user_id"
            );

            $stmt->execute(array(
                ':user_id' => $_SESSION['user_id']
            ));

            $user = $stmt->fetch();

            if (!$user ||
                !password_verify($currentPassword, $user['password_hash'])) {

                $errors[] = "Your current password is incorrect.";

            } else {

                // Delete the user's data in a database transaction
                $pdo->beginTransaction();

                // Delete all tasks belonging to this user
                $stmt = $pdo->prepare(
                    "DELETE FROM tasks
                     WHERE user_id = :user_id"
                );

                $stmt->execute(array(
                    ':user_id' => $_SESSION['user_id']
                ));

                // Delete the user account
                $stmt = $pdo->prepare(
                    "DELETE FROM users
                     WHERE id = :user_id"
                );

                $stmt->execute(array(
                    ':user_id' => $_SESSION['user_id']
                ));

                if ($stmt->rowCount() !== 1) {
                    throw new Exception("Account deletion did not complete.");
                }

                // Commit the deletion
                $pdo->commit();

                // Clear and destroy the user's session
                $_SESSION = array();

                if (ini_get("session.use_cookies")) {
                    $cookieParams = session_get_cookie_params();

                    setcookie(
                        session_name(),
                        '',
                        time() - 42000,
                        $cookieParams['path'],
                        $cookieParams['domain'],
                        $cookieParams['secure'],
                        $cookieParams['httponly']
                    );
                }

                session_destroy();

                // Return the user to the login page
                if ($modalMode) {
                    echo '<script>window.top.location.href = "login.php";</script>';
                    exit;
                }

                header("Location: login.php");
                exit;
            }

        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log("Account deletion error: " . $e->getMessage());
            $errors[] = "Unable to delete your account. Please try again.";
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
    <meta name="description" content="Permanently delete your account">
    <title>Delete Account - Personal Task Tracker</title>
    <link rel="stylesheet" href="CSS/styles.css">
</head>

<body class="<?php echo $modalMode ? 'task-form-page modal-mode delete-account-page' : 'task-form-page'; ?>">

<div class="task-form-container">

    <div class="task-form-card">

        <h1>Delete Account</h1>

        <p>
            This action is permanent. Your account and all your tasks
            will be permanently deleted.
        </p>

        <?php
        if (!empty($errors)) {
            foreach ($errors as $error) {
                echo "<p class='error'>" .
                    htmlspecialchars($error, ENT_QUOTES, 'UTF-8') .
                    "</p>";
            }
        }
        ?>

        <form action="delete_account.php<?php echo $modalMode ? '?modal=1' : ''; ?>"
              method="POST">

            <input type="hidden"
                   name="delete_account_token"
                   value="<?php echo htmlspecialchars(
                       $_SESSION['delete_account_token'],
                       ENT_QUOTES,
                       'UTF-8'
                   ); ?>">

            <label for="current_password">Current Password:</label>
            <input type="password"
                   id="current_password"
                   name="current_password"
                   required>

            <label for="confirmation">
                Type DELETE to confirm:
            </label>

            <input type="text"
                   id="confirmation"
                   name="confirmation"
                   placeholder="Type DELETE"
                   autocomplete="off"
                   required>

            <button type="submit">
                Permanently Delete Account
            </button>

        </form>

    </div>
</div>

</body>
</html>