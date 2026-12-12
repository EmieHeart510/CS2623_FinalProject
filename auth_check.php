
<?php

/*
 * auth_check.php
 * CS2623 - Server-Side Programming
 * Final Project
 * Author: Taylor, Ashley
 * Purpose: Check whether the user is authenticated.
 */

require_once 'Includes/session_config.php';
require_once 'config.php';
require_once 'Includes/remember_me.php';

// Check for an existing login session
if (!isset($_SESSION['user_id'])) {

    // Attempt to restore the session using the Remember Me cookie
    try {
        if (!remember_me_restore($pdo)) {
            header("Location: login.php");
            exit();
        }
    } catch (Exception $e) {
        error_log("Remember Me error: " . $e->getMessage());
        remember_me_clear_cookie();

        header("Location: login.php");
        exit();
    }
}

?>