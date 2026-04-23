 <?php
/**
 * Logout Handler
 * Hotel Management System
 */

require_once 'config/database.php';

// Destroy session
session_destroy();

// Redirect to login
header('Location: login.php');
exit;
?>

