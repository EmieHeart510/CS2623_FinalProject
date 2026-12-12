<?php

/*
* task_add.php
* CS2623 - Server-Side Programming
* Final Project
* Author: Taylor, Ashley
* Purpose: Add Task for the Final Project.
*/

require_once 'auth_check.php'; // Include the authentication check
require_once 'config.php'; // Include the database configuration

$errors = array();

$title = "";
$description = "";
$categoryId = "";
$priority = "medium";
$status = "pending";
$dueDate = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $title = trim((string) filter_input(INPUT_POST, 'title', FILTER_UNSAFE_RAW));
    $description = trim((string) filter_input(INPUT_POST, 'description', FILTER_UNSAFE_RAW));
    $categoryId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
    $priority = filter_input(INPUT_POST, 'priority', FILTER_UNSAFE_RAW);
    $status = filter_input(INPUT_POST, 'status', FILTER_UNSAFE_RAW);
    $dueDate = filter_input(INPUT_POST, 'due_date', FILTER_UNSAFE_RAW);


    if (empty($title)) {
        $errors[] = "Task title is required.";
    } elseif (strlen($title) > 200) {
        $errors[] = "Task title cannot exceed 200 characters.";
    }

    if ($categoryId === false || $categoryId === null) {
        $errors[] = "Please select a valid category.";
    }

    if (!in_array($priority, array('low', 'medium', 'high'), true)) {
        $errors[] = "Please select a valid priority.";
    }

    if (!in_array($status, array('pending', 'in_progress', 'done'), true)) {
        $errors[] = "Please select a valid task status.";
    }

    if (!empty($dueDate)) {
        $dateObject = DateTime::createFromFormat('Y-m-d', $dueDate);

        if (!$dateObject || $dateObject->format('Y-m-d') !== $dueDate) {
            $errors[] = "Please enter a valid due date.";
        }
    }

    if ($categoryId !== false && $categoryId !== null) {
        try {
            $stmt = $pdo->prepare(
                    "SELECT id FROM categories WHERE id = :category_id"
            );

            $stmt->execute(array(
                    ':category_id' => $categoryId
            ));

            if (!$stmt->fetch()) {
                $errors[] = "The selected category does not exist.";
            }

        } catch (PDOException $e) {
            error_log("Category validation error: " . $e->getMessage());
            $errors[] = "Unable to validate the selected category. Please try again.";
        }
    }

    if (strlen($description) > 5000) {
        $errors[] = "Task description cannot exceed 5,000 characters.";
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                    "INSERT INTO tasks
            (user_id, category_id, title, description, priority, status, due_date, created_at, updated_at)
            VALUES
            (:user_id, :category_id, :title, :description, :priority, :status, :due_date, NOW(), NOW())"
            );
            $stmt->execute(array(
                ':user_id' => $_SESSION['user_id'],
                ':category_id' => $categoryId,
                ':title' => $title,
                ':description' => $description,
                ':priority' => $priority,
                ':status' => $status,
                ':due_date' => !empty($dueDate) ? $dueDate : null
            ));

            echo '<script>window.top.location.href = "dashboard.php";</script>';
            exit;

        } catch (PDOException $e) {
            error_log("Task insertion error: " . $e->getMessage());
            $errors[] = "Unable to save your task. Please try again.";
        }
    }

}


try {
    $stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Category retrieval error: " . $e->getMessage());
    $categories = array();
    $errors[] = "Unable to retrieve categories.";
}

$isModal = filter_input(INPUT_GET, 'modal', FILTER_UNSAFE_RAW);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Taylor, Ashley">
    <meta name="description" content="CS2623 Final Project - Add a Task">
    <title>Add Task - Personal Task Tracker</title>
    <link rel="stylesheet" href="CSS/styles.css">
</head>

<body class="task-form-page<?php echo ($isModal === '1') ? ' modal-mode' : ''; ?>">

<div class="task-form-container">
    <img src="Images/task-tracker-logo.png"
         alt="Personal Task Tracker Logo"
         class="task-form-logo">

    <div class="task-form-card">

    <h1>Add a New Task</h1>

    <?php
    if (!empty($errors)) {
        foreach ($errors as $error) {
            echo "<p>" . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . "</p>";
        }
    }
    ?>

    <form action="task_add.php?modal=1" method="POST">

        <label for="title">Task Title:</label>
        <input type="text" id="title" name="title" maxlength="200"
               value="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>" required>

        <label for="description">Task Description:</label>
        <textarea id="description" name="description">
            <?php echo htmlspecialchars($description, ENT_QUOTES, 'UTF-8'); ?>
        </textarea>

        <label for="category_id">Category:</label>
        <select id="category_id" name="category_id" required>

            <option value="">Select a Category</option>

            <?php foreach ($categories as $category) { ?>
                <option value="<?php echo $category['id']; ?>"
                        <?php if ($categoryId == $category['id']) { echo 'selected'; } ?>>
                    <?php echo htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php } ?>

        </select>

        <label for="priority">Priority:</label>
        <select id="priority" name="priority">
            <option value="low" <?php if ($priority == 'low') { echo 'selected'; } ?>>Low</option>
            <option value="medium" <?php if ($priority == 'medium') { echo 'selected'; } ?>>Medium</option>
            <option value="high" <?php if ($priority == 'high') { echo 'selected'; } ?>>High</option>
        </select>

        <label for="status">Status:</label>
        <select id="status" name="status">
            <option value="pending" <?php if ($status == 'pending') { echo 'selected'; } ?>>Pending</option>
            <option value="in_progress" <?php if ($status == 'in_progress') { echo 'selected'; } ?>>In Progress</option>
            <option value="done" <?php if ($status == 'done') { echo 'selected'; } ?>>Completed</option>
        </select>

        <label for="due_date">Due Date:</label>
        <input type="date" id="due_date" name="due_date"
               value="<?php echo htmlspecialchars($dueDate, ENT_QUOTES, 'UTF-8'); ?>">

        <button type="submit">Add Task</button>

    </form>

    </div>
</div>
</body>
</html>