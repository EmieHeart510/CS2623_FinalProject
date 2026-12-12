<?php
/*
 * config.php
 * CS2623 - Server-Side Programming
 * Final Project
 * Author: Taylor, Ashley
 * Purpose: Database configuration for local and Apollo environments.
 */

// Detect the environment
if (strpos($_SERVER['HTTP_HOST'], 'localhost') === 0) {

    // Local XAMPP database settings
    $host = 'localhost';
    $dbname = 'cs2623_final';
    $username = 'root';
    $password = '';

} else {

    // Apollo database settings
    $host = '[removed for security]';
    $dbname = '[removed for security]';
    $username = '[removed for security]';
    $password = '[removed for security]';

}

try {
    // Create PDO connection
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    // Configure PDO error handling
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Return database results as associative arrays
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Disable emulated prepared statements
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

} catch (PDOException $e) {

    // Log errors without exposing details to users
    error_log("Database connection error: " . $e->getMessage());

    die("Database connection failed. Please try again later.");
}