<?php
/*
 * task_delete.php
 * CS2623 - Server-Side Programming
 * Final Project
 * Author: Taylor, Ashley
 * Purpose: Delete a task from the Final Project.
*/

require_once 'auth_check.php';
require_once 'config.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: dashboard.php");
    exit;
}

// Validate the task ID
$taskId = filter_input(INPUT_POST, 'task_id', FILTER_VALIDATE_INT);

if ($taskId === false || $taskId === null) {
    header("Location: dashboard.php");
    exit;
}

try {
    $stmt = $pdo->prepare(
        "DELETE FROM tasks
         WHERE id = :task_id AND user_id = :user_id"
    );

    $stmt->execute(array(
        ':task_id' => $taskId,
        ':user_id' => $_SESSION['user_id']
    ));

    header("Location: dashboard.php");
    exit;

} catch (PDOException $e) {
    error_log("Task deletion error: " . $e->getMessage());
    die("Unable to delete the task. Please try again.");

} finally {
    $stmt = null;
}