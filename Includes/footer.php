<?php
/*
 * footer.php
 * CS2623 - Server-Side Programming
 * Final Project
 * Purpose: Displays the shared OCCC disclaimer and last-modified date.
 */

$timezone = new DateTimeZone('America/Chicago');

$currentFile = isset($_SERVER['SCRIPT_FILENAME'])
        ? $_SERVER['SCRIPT_FILENAME']
        : __FILE__;

$modifiedTimestamp = file_exists($currentFile)
        ? filemtime($currentFile)
        : time();

$lastModifiedDate = new DateTime('@' . $modifiedTimestamp);
$lastModifiedDate->setTimezone($timezone);
$lastModified = $lastModifiedDate->format('F j, Y g:i a');
?>

<footer class="site-footer">
    <p>
        Oklahoma City Community College does not necessarily endorse
        the content or the respective links of this web page.
        <span class="footer-separator">|</span>
        <span class="footer-last-modified">
            Last modified:
            <?php echo htmlspecialchars(
                    $lastModified,
                    ENT_QUOTES,
                    "UTF-8"
            ); ?>
        </span>
    </p>
</footer>