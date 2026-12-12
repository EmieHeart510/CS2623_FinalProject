# CS2623 Personal Task Tracker — Copilot Notes

## Accepted

AI suggested using PDO prepared statements for database queries — accepted.  
I used prepared statements throughout the application to safely handle database operations and user input.

AI suggested using `password_hash()` and `password_verify()` for password security — accepted.  
I used `password_hash()` when registering users and `password_verify()` when checking passwords during login.

AI suggested using PHP sessions to maintain user authentication — accepted.  
I used sessions to keep users logged in while navigating the dashboard and other protected pages.

AI suggested using `filter_var()` and regular expressions to validate form input — accepted.  
I used validation for registration and other forms to check user input before processing it.

AI suggested using shared PHP include files for repeated components — accepted.  
I used shared files for the footer, session configuration, and Remember Me functionality to keep the application organized.

## Rejected

I avoided using PHP 8-only syntax because it was incompatible with the school's Apollo server.  
I kept the application compatible with PHP 5.5.12 instead.

I avoided displaying detailed database error messages directly to users.  
I used `error_log()` to record errors instead of exposing database information in the browser.

I avoided performing task updates and deletions using only the task ID.  
I included the logged-in user's ID in database queries so users could only modify or delete their own tasks.

I avoided storing the original Remember Me validator in the database.  
I stored a hashed validator instead to protect the authentication token.

I avoided using `date()` for displayed dates when the assignment required timezone-aware date handling.  
I used `DateTime` with the `America/Chicago` timezone instead.

## Improved

I improved the Remember Me login feature by using a separate `remember_tokens` table.  
I implemented random selectors and validators, hashed the validators before storing them, and added a 30-day expiration period. I also included token rotation and removal during logout and password changes.

I improved the registration process by adding password confirmation and security question fields.  
I validated the submitted information before creating an account and used the security question as part of the Forgot Password process.

I adjusted the database configuration to support both my local XAMPP environment and the Apollo server.  
I added environment detection so the application would use the appropriate database settings depending on where it was running.

I improved session security by configuring the session cookies and authentication settings.  
I added HttpOnly and Secure cookie settings when using HTTPS, enabled strict session mode, and configured the session to use cookies only.

I improved input handling and date management throughout the application.  
I replaced direct GET and POST superglobal references with `filter_input()` and updated the dashboard and footer to use `DateTime` with the `America/Chicago` timezone.

## Project Reflection

Throughout the development of the Personal Task Tracker, I reviewed AI suggestions and made changes when necessary. I focused on security, input validation, database connections, and compatibility with the Apollo server. Testing the application locally and on Apollo helped me identify problems and verify that the features worked correctly.