# Personal Task Tracker

## CS2623 – Server-Side Programming Final Project

### Project Overview

The Personal Task Tracker is a web-based application that allows users to create an account, manage personal tasks, and monitor their progress through a dashboard. Users can organize tasks by category, priority, status, and due date.

### Features

**User Accounts**
- User registration with username, email, and password validation.
- Secure password hashing.
- Login and logout functionality.
- Keep Me Signed In feature that remembers user login for up to 30 days.
- Forgot Password feature using a security question and answer.
- Change Password functionality.
- Delete Account functionality, including permanent removal of the user's account and associated tasks from the database.

**Task Management**
- Add new tasks.
- Edit existing tasks.
- Delete tasks.
- Assign categories and priorities.
- Set task statuses: Pending, In Progress, and Completed.
- Add descriptions and due dates.

**Dashboard**
- View task counts by status.
- Filter tasks by status and priority.
- Search tasks by title.
- Display overdue tasks.
- View task information in an organized table.

### Technologies Used

- PHP 5.5.12
- MySQL
- PDO (PHP Data Objects)
- HTML5
- CSS3
- JavaScript
- XAMPP
- phpMyAdmin

### Database Configuration

The project uses a MySQL database named `cs2623_final`.

The database connection is configured in `config.php`.

Default local development settings:

- Host: `localhost`
- Database: `cs2623_final`
- Username: `root`
- Password: (blank by default in the included local configuration)

The database must contain the following tables:

- `users` – Stores user account information.
- `categories` – Stores task categories.
- `tasks` – Stores user tasks and their associated information.
- `remember_tokens` – Stores securely hashed tokens used by the Keep Me Signed In feature.

### Accessing the Application

The Personal Task Tracker is hosted on Oklahoma City Community College's Apollo server.

**Live Application:** http://apollo.occc.edu/user3654/CS2623_FinalProject

Users can register an account or log in to access the dashboard and manage their personal tasks.

### Project Structure

```text
CS2623_FinalProject/
│
├── index.php
├── auth_check.php
├── change_password.php
├── config.php
├── dashboard.php
├── delete_account.php
├── forgot_password.php
├── login.php
├── logout.php
├── register.php
├── task_add.php
├── task_delete.php
├── task_edit.php
├── README.md
├── COPILOT_NOTES.md
│
├── CSS/
│   └── styles.css
│
├── Images/
│   ├── galaxy-background.png
│   └── task-tracker-logo.png
│
├── Includes/
│   ├── footer.php
│   ├── session_config.php
│   └── remember_me.php
│
└── JS/
    └── modal.js
```

### Security and Validation

The application includes several security measures:

- Passwords are hashed using PHP password hashing functions.
- Password verification uses `password_verify()`.
- Database operations use PDO prepared statements with named placeholders.
- GET and POST input is retrieved using `filter_input()`.
- User input is validated before database operations.
- Username, email, password, and task information are validated.
- User-specific task queries restrict access to the logged-in user's tasks.
- Output is escaped using `htmlspecialchars()`.
- Authentication checks protect pages that require a logged-in user.
- Database exceptions are logged rather than exposing detailed errors to users.
- Session cookie settings are configured in `Includes/session_config.php`.
- Remembered login tokens use randomly generated selectors and validators, with only hashed validators stored in the database.
- Remembered login tokens expire after 30 days and are rotated when used.
- Remembered login tokens are revoked when the user logs out or changes their password.
- Account deletion requires the user's current password and confirmation before permanently removing the account and associated tasks.
- Dates are handled using the `America/Chicago` timezone for consistent date display and overdue task comparisons.

### Compatibility

This project was developed for compatibility with Oklahoma City Community College's Apollo server, which runs PHP 5.5.12.

### Author

Ashley Taylor

CS2623 – Server-Side Programming

Oklahoma City Community College