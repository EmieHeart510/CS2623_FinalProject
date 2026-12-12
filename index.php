<?php

/*
 * index.php
 * CS2623 - Server-Side Programming
 * Final Project
 * Author: Taylor, Ashley
 * Purpose: Serves as the entry point for the Personal Task Tracker.
 * Checks whether a user is logged in and redirects authenticated
 * users to the dashboard or unauthenticated users to the login page.
 */

require_once 'Includes/session_config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

header('Location: login.php');
exit;

?>