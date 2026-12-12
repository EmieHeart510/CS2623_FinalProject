<?php
require_once 'auth_check.php';
require_once 'config.php';

/*
* task_edit.php
* CS2623 - Server-Side Programming
* Final Project
* Author: Taylor, Ashley
* Purpose: Edit Task for the Final Project.
*/

$errors = array();
$taskId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$modalMode = filter_input(INPUT_GET, 'modal', FILTER_UNSAFE_RAW) === '1';

if ($taskId === false || $taskId === null) {
    header("Location: dashboard.php");
    exit;
}

// Retrieve the task belonging to the logged-in user
try {
    // Retrieve the task belonging to the logged-in user
    $stmt = $pdo->prepare(
            "SELECT * FROM tasks
         WHERE id = :task_id AND user_id = :user_id"
    );

    $stmt->execute(array(
            ':task_id' => $taskId,
            ':user_id' => $_SESSION['user_id']
    ));

    $task = $stmt->fetch();

    if (!$task) {
        header("Location: dashboard.php");
        exit;
    }

    // Retrieve available categories
    $stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
    $categories = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("Task retrieval error: " . $e->getMessage());
    die("Unable to load the task. Please try again later.");
}

// Process the submitted form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $title = trim(filter_input(INPUT_POST, 'title', FILTER_UNSAFE_RAW));
    $description = trim(filter_input(INPUT_POST, 'description', FILTER_UNSAFE_RAW));
    $categoryId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
    $priority = filter_input(INPUT_POST, 'priority', FILTER_UNSAFE_RAW);
    $status = filter_input(INPUT_POST, 'status', FILTER_UNSAFE_RAW);
    $dueDate = trim(filter_input(INPUT_POST, 'due_date', FILTER_UNSAFE_RAW));

    if (empty($title) || strlen($title) > 200) {
        $errors[] = "Title is required and must be 200 characters or fewer.";
    }

    if (strlen($description) > 5000) {
        $errors[] = "Task description cannot exceed 5,000 characters.";
    }

    if (!in_array($priority, array('low', 'medium', 'high'), true)) {
        $errors[] = "Please select a valid priority.";
    }

    if (!in_array($status, array('pending', 'in_progress', 'done'), true)) {
        $errors[] = "Please select a valid status.";
    }

    if ($categoryId !== false && $categoryId !== null) {
        $categoryExists = false;

        foreach ($categories as $category) {
            if ((int) $category['id'] === (int) $categoryId) {
                $categoryExists = true;
                break;
            }
        }

        if (!$categoryExists) {
            $errors[] = "Please select a valid category.";
        }
    }

    if ($dueDate != '') {
        $date = DateTime::createFromFormat('Y-m-d', $dueDate);

        if (!$date || $date->format('Y-m-d') !== $dueDate) {
            $errors[] = "Please enter a valid due date.";
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                "UPDATE tasks
                 SET title = :title,
                     description = :description,
                     category_id = :category_id,
                     priority = :priority,
                     status = :status,
                     due_date = :due_date
                 WHERE id = :task_id AND user_id = :user_id"
            );

            $stmt->execute(array(
                ':title' => $title,
                ':description' => $description,
                ':category_id' => ($categoryId === false || $categoryId === null) ? null : $categoryId,
                ':priority' => $priority,
                ':status' => $status,
                ':due_date' => ($dueDate == '') ? null : $dueDate,
                ':task_id' => $taskId,
                ':user_id' => $_SESSION['user_id']
            ));

            if ($modalMode) {
                echo '<script>window.top.location.href = "dashboard.php";</script>';
                exit;
            }

            header("Location: dashboard.php");
            exit;

        } catch (PDOException $e) {
            error_log("Task update error: " . $e->getMessage());
            $errors[] = "Unable to update the task. Please try again.";
        }
    }

    // Keep submitted values if validation fails
    $task['title'] = $title;
    $task['description'] = $description;
    $task['category_id'] = $categoryId;
    $task['priority'] = $priority;
    $task['status'] = $status;
    $task['due_date'] = $dueDate;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Taylor, Ashley">
    <title>Edit Task</title>
    <link rel="stylesheet" href="CSS/styles.css">
</head>

<body class="task-form-page<?php echo $modalMode ? ' modal-mode' : ''; ?>">

<div class="task-form-container">

    <div class="task-form-card">

<h1>Edit Task</h1>

<?php
foreach ($errors as $error) {
    echo "<p>" . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . "</p>";
}
?>

<form action="task_edit.php?id=<?php echo (int) $taskId; ?><?php echo $modalMode ? '&modal=1' : ''; ?>" method="POST">

    <label for="title">Title:</label>
    <input type="text" id="title" name="title" maxlength="200"
           value="<?php echo htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8'); ?>" required>

    <label for="description">Description:</label>
    <textarea id="description" name="description"><?php
        echo htmlspecialchars($task['description'], ENT_QUOTES, 'UTF-8');
        ?></textarea>

    <label for="category_id">Category:</label>
    <select id="category_id" name="category_id">
        <option value="">No Category</option>
        <?php foreach ($categories as $category) { ?>
            <option value="<?php echo (int) $category['id']; ?>"
                <?php echo ((string) $task['category_id'] === (string) $category['id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8'); ?>
            </option>
        <?php } ?>
    </select>

    <label for="priority">Priority:</label>
    <select id="priority" name="priority">
        <option value="low" <?php echo ($task['priority'] == 'low') ? 'selected' : ''; ?>>Low</option>
        <option value="medium" <?php echo ($task['priority'] == 'medium') ? 'selected' : ''; ?>>Medium</option>
        <option value="high" <?php echo ($task['priority'] == 'high') ? 'selected' : ''; ?>>High</option>
    </select>

    <label for="status">Status:</label>
    <select id="status" name="status">
        <option value="pending" <?php echo ($task['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
        <option value="in_progress" <?php echo ($task['status'] == 'in_progress') ? 'selected' : ''; ?>>In Progress</option>
        <option value="done" <?php echo ($task['status'] == 'done') ? 'selected' : ''; ?>>Completed</option>
    </select>

    <label for="due_date">Due Date:</label>
    <input type="date" id="due_date" name="due_date"
           value="<?php echo htmlspecialchars($task['due_date'], ENT_QUOTES, 'UTF-8'); ?>">

    <button type="submit">Save Changes</button>

</form>

    </div>
</div>

</body>
</html>