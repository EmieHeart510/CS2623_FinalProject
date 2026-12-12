<?php

/*
 * remember_me.php
 * CS2623 - Server-Side Programming
 * Final Project
 * Purpose: Manage persistent login cookies.
 */

// Cookie settings
define('REMEMBER_COOKIE_NAME', 'remember_me');
define('REMEMBER_COOKIE_LIFETIME', 2592000); // 30 days

// Check whether HTTPS is being used
function remember_me_is_https() {
    return (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    );
}

// Remove the remember-me cookie
function remember_me_clear_cookie() {
    setcookie(
        REMEMBER_COOKIE_NAME,
        '',
        time() - 3600,
        '/',
        '',
        remember_me_is_https(),
        true
    );
}

function remember_me_create($pdo, $userId) {

    // Generate secure random values
    $selectorBytes = openssl_random_pseudo_bytes(16, $selectorStrong);
    $validatorBytes = openssl_random_pseudo_bytes(32, $validatorStrong);

    if (
        $selectorBytes === false ||
        $validatorBytes === false ||
        !$selectorStrong ||
        !$validatorStrong
    ) {
        throw new Exception('Unable to generate secure login token.');
    }

    $selector = bin2hex($selectorBytes);
    $validator = bin2hex($validatorBytes);

    // Store only the hashed validator in the database
    $tokenHash = password_hash($validator, PASSWORD_DEFAULT);

    $expiresAt = date(
        'Y-m-d H:i:s',
        time() + REMEMBER_COOKIE_LIFETIME
    );

    $createdAt = date('Y-m-d H:i:s');

    $stmt = $pdo->prepare(
        "INSERT INTO remember_tokens
        (user_id, selector, token_hash, expires_at, created_at)
        VALUES
        (:user_id, :selector, :token_hash, :expires_at, :created_at)"
    );

    $stmt->execute(array(
        ':user_id' => $userId,
        ':selector' => $selector,
        ':token_hash' => $tokenHash,
        ':expires_at' => $expiresAt,
        ':created_at' => $createdAt
    ));

    // Save the selector and validator in the browser cookie
    $cookieValue = $selector . ':' . $validator;

    setcookie(
        REMEMBER_COOKIE_NAME,
        $cookieValue,
        time() + REMEMBER_COOKIE_LIFETIME,
        '/',
        '',
        remember_me_is_https(),
        true
    );
}

function remember_me_restore($pdo) {

    if (empty($_COOKIE[REMEMBER_COOKIE_NAME])) {
        return false;
    }

    // Separate the selector and validator
    $parts = explode(':', $_COOKIE[REMEMBER_COOKIE_NAME]);

    if (count($parts) != 2) {
        remember_me_clear_cookie();
        return false;
    }

    $selector = $parts[0];
    $validator = $parts[1];

    // Validate token format
    if (
        !preg_match('/^[a-f0-9]{32}$/', $selector) ||
        !preg_match('/^[a-f0-9]{64}$/', $validator)
    ) {
        remember_me_clear_cookie();
        return false;
    }

    // Find the stored token
    $stmt = $pdo->prepare(
        "SELECT id, user_id, token_hash, expires_at
         FROM remember_tokens
         WHERE selector = :selector"
    );

    $stmt->execute(array(':selector' => $selector));
    $token = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$token || strtotime($token['expires_at']) <= time()) {
        if ($token) {
            $delete = $pdo->prepare(
                "DELETE FROM remember_tokens WHERE id = :id"
            );
            $delete->execute(array(':id' => $token['id']));
        }

        remember_me_clear_cookie();
        return false;
    }

    // Verify the browser's validator
    if (!password_verify($validator, $token['token_hash'])) {

        // Remove the invalid token from the database
        $delete = $pdo->prepare(
            "DELETE FROM remember_tokens WHERE id = :id"
        );

        $delete->execute(array(':id' => $token['id']));

        remember_me_clear_cookie();
        return false;
    }

    // Retrieve the account
    $stmt = $pdo->prepare(
        "SELECT id, username FROM users WHERE id = :user_id"
    );

    $stmt->execute(array(':user_id' => $token['user_id']));
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        remember_me_clear_cookie();
        return false;
    }

    // Restore the login session
    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];

    // Rotate the token after successful use
    $pdo->beginTransaction();

    try {

        // Remove the previous token
        $delete = $pdo->prepare(
            "DELETE FROM remember_tokens WHERE id = :id"
        );

        $delete->execute(array(':id' => $token['id']));

        // Create a replacement token
        remember_me_create($pdo, $user['id']);

        $pdo->commit();

    } catch (Exception $e) {

        $pdo->rollBack();

        remember_me_clear_cookie();

        throw $e;
    }

    return true;
}

function remember_me_revoke_all($pdo, $userId) {

    $stmt = $pdo->prepare(
        "DELETE FROM remember_tokens
         WHERE user_id = :user_id"
    );

    $stmt->execute(array(':user_id' => $userId));
}