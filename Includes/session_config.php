<?php

/*
 * session_config.php
 * CS2623 - Server-Side Programming
 * Final Project
 * Purpose: Configure secure PHP session settings.
 */

// Detect whether the connection uses HTTPS
$isHttps = (
    !empty($_SERVER['HTTPS']) &&
    $_SERVER['HTTPS'] !== 'off'
);

// Use cookies only for session IDs
ini_set('session.use_only_cookies', '1');

// Enable strict session ID handling
ini_set('session.use_strict_mode', '1');

// Configure session cookies
session_set_cookie_params(
    0,
    '/',
    '',
    $isHttps,
    true
);

// Start the session if it has not already started
if (session_id() == '') {
    session_start();
}
