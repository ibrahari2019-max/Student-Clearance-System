<?php
/**
 * Logout Handler
 * NILEST Student's Clearance & Result Processing System
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

logoutUser();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION['flash_info'] = 'You have been successfully signed out.';
header('Location: ' . APP_URL . '/login.php');
exit;
