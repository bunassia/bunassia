<?php
/**
 * Admin Panel Index
 * Redirects to dashboard or login page.
 */

session_start();

if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: dashboard.php");
} else {
    header("Location: login.php");
}
exit;
