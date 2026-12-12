<?php
require_once 'Includes/session_config.php';
require_once 'config.php';
require_once 'Includes/remember_me.php';

/*
 * logout.php
 * CS2623 - Server-Side Programming
 * Final Project
 * Author: Taylor, Ashley
 * Purpose: Log out the user and remove remembered login credentials.
 */

// Remove the remembered login token from the database
if (!empty($_COOKIE[REMEMBER_COOKIE_NAME])) {

    $parts = explode(':', $_COOKIE[REMEMBER_COOKIE_NAME]);

    if (
        count($parts) == 2 &&
        preg_match('/^[a-f0-9]{32}$/', $parts[0])
    ) {
        $stmt = $pdo->prepare(
            "DELETE FROM remember_tokens WHERE selector = :selector"
        );

        $stmt->execute(array(':selector' => $parts[0]));
    }
}

// Remove the Remember Me cookie
remember_me_clear_cookie();

// Clear the session
$_SESSION = array();
session_destroy();

// Redirect to login
header("Location: login.php");
exit;

?>