<?php
/*
* dashboard.php
* CS2623 - Server-Side Programming
* Final Project
* Author: Taylor, Ashley
* Purpose: Dashboard page for the Final Project.
*/

require_once 'auth_check.php'; // Include the authentication check
require_once 'config.php'; // Include the database configuration

// Set the timezone to America/Chicago
$timezone = new DateTimeZone('America/Chicago');
$today = new DateTime('now', $timezone);
$todayDate = $today->format('Y-m-d');

// Capture the status filter from the GET request
$statusFilter = filter_input(INPUT_GET, 'status', FILTER_UNSAFE_RAW);

//Capture the priority filter from the GET request
$priorityFilter = filter_input(INPUT_GET, 'priority', FILTER_UNSAFE_RAW);

// Capture the search filter from the GET request
$searchFilter = filter_input(INPUT_GET, 'search', FILTER_UNSAFE_RAW);

// Validate the search filter to ensure it's a string and not too long
if ($searchFilter === NULL || $searchFilter === false) {
    $searchFilter = '';
}

// Limit the search filter to a maximum of 100 characters
if (strlen($searchFilter) > 100) {
    $searchFilter = substr($searchFilter, 0, 100);
}

// Validate the status filter to ensure it's one of the allowed values
$validateStatuses = array('pending', 'in_progress', 'done');

// Validate the status filter to ensure it's one of the allowed values
if (!in_array($statusFilter, $validateStatuses, true)) {
    $statusFilter = ''; // Reset to empty if invalid
}

// Validate the priority filter to ensure it's one of the allowed values
$validPriorities = array('low', 'medium', 'high');

if (!in_array($priorityFilter, $validPriorities, true)) {
    $priorityFilter = ''; // Reset to empty if invalid
}

try {

    $sql = "SELECT tasks.*, categories.name AS category_name
            FROM tasks
            LEFT JOIN categories ON tasks.category_id = categories.id
            WHERE tasks.user_id = :user_id";

    $params = array(':user_id' => $_SESSION['user_id']);

    // Add status filter if provided
    if (!empty($statusFilter)) {
        $sql .= " AND tasks.status = :status";
        $params[':status'] = $statusFilter;
    }

    // Add priority filter if provided
    if (!empty($priorityFilter)) {
        $sql .= " AND tasks.priority = :priority";
        $params[':priority'] = $priorityFilter;
    }

    // Add search filter if provided
    if (!empty($searchFilter)) {
        $sql .= " AND tasks.title LIKE :search";
        $params[':search'] = '%' . $searchFilter . '%';
    }

    $sql .= " ORDER BY tasks.due_date ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate task statistics
    $totalTasks = count($tasks);
    $pendingTasks = 0;
    $inProgressTasks = 0;
    $completedTasks = 0;

    // Count tasks by status
    foreach ($tasks as $task) {
        if ($task['status'] === 'pending') { // Increment the pending tasks counter
            $pendingTasks++;
        } elseif ($task['status'] === 'in_progress') { // Increment the in-progress tasks counter
            $inProgressTasks++;
        } elseif ($task['status'] === 'done') { // Increment the completed tasks counter
            $completedTasks++;
        }
    }

} catch (PDOException $e) {
    error_log("Dashboard query error: " . $e->getMessage());
    $tasks = array(); // Fallback to an empty array if there's an error
    $error = "Unable to retrieve tasks.";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Taylor, Ashley">
    <meta name="description" content="CS2623 Final Project - Personal Task Tracker">
    <title>Dashboard - Personal Task Tracker</title>
    <link rel="stylesheet" href="CSS/styles.css">
    <script src="JS/modal.js" defer></script>
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

    <aside class="sidebar">

        <div class="sidebar-brand">
            <img src="Images/task-tracker-logo.png"
                 alt="Personal Task Tracker"
                 class="sidebar-logo">
        </div>

        <nav class="sidebar-main-nav">
            <a href="#" id="open-add-task" class="add-task-button">
                <span class="add-task-star">&#9734;</span>
                <span>Add Task</span>
            </a>
        </nav>

        <div class="sidebar-bottom">
            <a href="#" id="open-change-password" class="account-link">
                Change Password
            </a>

            <a href="#" id="open-delete-account" class="account-link">
                Delete Account
            </a>

            <a href="logout.php" class="logout-button">
                Logout
            </a>
        </div>

    </aside>

    <main class="main-content">

        <div class="dashboard-header">
            <h1>Dashboard</h1>
            <p>Manage your tasks and keep track of your projects.</p>
        </div>

        <p class="welcome-message">
            Welcome Back, <?php echo htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8'); ?>!
        </p>


        <div class="task-counts">

            <div class="count-card total-card">
                <p>Total Tasks</p>
                <h2><?php echo $totalTasks; ?></h2>
            </div>

            <div class="count-card pending-card">
                <p>Pending</p>
                <h2><?php echo $pendingTasks; ?></h2>
            </div>

            <div class="count-card progress-card">
                <p>In Progress</p>
                <h2><?php echo $inProgressTasks; ?></h2>
            </div>

            <div class="count-card completed-card">
                <p>Completed</p>
                <h2><?php echo $completedTasks; ?></h2>
            </div>

        </div>


    <div class="task-list-header">
        <h2>Your Tasks</h2>
    </div>


    <div class="task-controls">
        <form action="dashboard.php" method="GET">

            <label for="status">Filter by Status:</label>
            <select name="status" id="status">
                <option value="">All</option>
                <option value="pending" <?php echo ($statusFilter == 'pending') ? 'selected' : ''; ?>>Pending</option>
                <option value="in_progress" <?php echo ($statusFilter == 'in_progress') ? 'selected' : ''; ?>>In Progress</option>
                <option value="done" <?php echo ($statusFilter == 'done') ? 'selected' : ''; ?>>Completed</option>
            </select>

            <label for="priority">Filter by Priority:</label>
            <select name="priority" id="priority">
                <option value="">All</option>
                <option value="low" <?php echo ($priorityFilter == 'low') ? 'selected' : ''; ?>>Low</option>
                <option value="medium" <?php echo ($priorityFilter == 'medium') ? 'selected' : ''; ?>>Medium</option>
                <option value="high" <?php echo ($priorityFilter == 'high') ? 'selected' : ''; ?>>High</option>
            </select>

            <label for="search">Search by Title:</label>
            <input type="text" name="search" id="search" placeholder="Search tasks..."
                   value="<?php echo htmlspecialchars($searchFilter, ENT_QUOTES, 'UTF-8'); ?>">

            <button type="submit">Filter</button>
        </form>
    </div>

    <?php

    if (isset($error)) {
        echo "<p>" . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . "</p>";
    }

    if (empty($tasks)) {
        echo "<p>You don't have any tasks yet!</p>";

    } else {
        ?>

        <div class="table-wrapper">
            <table class="task-table">
            <tr>
                <th>Title</th>
                <th>Category</th>
                <th>Priority</th>
                <th>Status</th>
                <th>Due Date</th>
                <th>Actions</th>
            </tr>


                <?php foreach ($tasks as $task) { ?>
                    <tr <?php
                    if (!empty($task['due_date']) &&
                            $task['due_date'] < $todayDate &&
                            $task['status'] != 'done') {
                        echo 'class="overdue"';
                    }
                    ?>>
                        <td>
                            <?php echo htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8'); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($task['category_name'] ? $task['category_name'] : 'Uncategorized', ENT_QUOTES, 'UTF-8'); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars(ucfirst($task['priority']), ENT_QUOTES, 'UTF-8'); ?>
                        </td>

                        <td>
                            <span class="status-<?php echo str_replace('_', '-', $task['status']); ?>">
                                <?php
                                if ($task['status'] == 'in_progress') {
                                    echo htmlspecialchars('In Progress', ENT_QUOTES, 'UTF-8');
                                } elseif ($task['status'] == 'done') {
                                    echo htmlspecialchars('Completed', ENT_QUOTES, 'UTF-8');
                                } else {
                                    echo htmlspecialchars('Pending', ENT_QUOTES, 'UTF-8');
                                }
                                ?>
                            </span>
                        </td>

                        <td>
                            <?php
                            if (!empty($task['due_date'])) {
                                $dueDate = DateTime::createFromFormat('!Y-m-d', $task['due_date'], $timezone);
                                echo $dueDate ? htmlspecialchars($dueDate->format('F j, Y'), ENT_QUOTES, 'UTF-8') : 'No due date';
                            } else {
                                echo 'No due date';
                            }
                            ?>
                        </td>

                        <td>
                            <button type="button"
                                    class="edit-button open-edit-task"
                                    data-task-id="<?php echo (int) $task['id']; ?>"
                                    aria-label="Edit task">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                     viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 20h9"/>
                                    <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/>
                                </svg>
                            </button>

                            <form action="task_delete.php" method="POST"
                                  style="display: inline;"
                                  onsubmit="return confirm('Are you sure you want to delete this task?');">

                                <input type="hidden" name="task_id"
                                       value="<?php echo (int) $task['id']; ?>">
                                <button type="submit" class="delete-button" aria-label="Delete task">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                         viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 6h18"/>
                                        <path d="M8 6V4h8v2"/>
                                        <path d="M19 6l-1 14H6L5 6"/>
                                        <path d="M10 11v6"/>
                                        <path d="M14 11v6"/>
                                    </svg>
                                </button>
                            </form>
                        </td>

                    </tr>
                <?php } ?>

            </table>
        </div>

    <?php } ?>

    </main>
    <div class="modal-overlay" id="add-task-modal">
        <div class="modal-content">
            <button type="button" class="modal-close"
                    id="close-add-task" aria-label="Close">&times;</button>

            <iframe src="task_add.php?modal=1"
                    title="Add a New Task"
                    class="task-modal-frame">
            </iframe>
        </div>
    </div>

    <div class="modal-overlay" id="edit-task-modal">
        <div class="modal-content">
            <button type="button" class="modal-close"
                    id="close-edit-task" aria-label="Close">&times;</button>

            <iframe id="edit-task-frame"
                    title="Edit Task"
                    class="task-modal-frame">
            </iframe>
        </div>
    </div>

    <div class="modal-overlay" id="change-password-modal">
        <div class="modal-content">

            <button type="button"
                    class="modal-close"
                    id="close-change-password"
                    aria-label="Close">&times;</button>

            <iframe src="change_password.php?modal=1"
                    title="Change Password"
                    class="task-modal-frame">
            </iframe>

        </div>
    </div>

    <div class="modal-overlay" id="delete-account-modal">
        <div class="modal-content">

            <button type="button"
                    class="modal-close"
                    id="close-delete-account"
                    aria-label="Close">&times;</button>

            <iframe src="delete_account.php?modal=1"
                    title="Delete Account"
                    class="task-modal-frame">
            </iframe>

        </div>
    </div>

    <?php include 'Includes/footer.php'; ?>

</body>
</html>