<?php
/**
 * User Account Actions Handler
 * NILEST Student's Clearance & Result Processing System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireLogin();
$currentUser = getCurrentUser();
$action = $_GET['action'] ?? '';
$db = getDBConnection();

// 1. Change Password
if ($action === 'change_password') {
    requireCsrfToken();

    $currentPass = $_POST['current_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if (empty($currentPass) || empty($newPass) || empty($confirmPass)) {
        redirectWithMessage($_SERVER['HTTP_REFERER'] ?? (APP_URL . '/index.php'), 'error', 'All password fields are required.');
    }

    if ($newPass !== $confirmPass) {
        redirectWithMessage($_SERVER['HTTP_REFERER'] ?? (APP_URL . '/index.php'), 'error', 'New password and confirmation do not match.');
    }

    if (strlen($newPass) < 6) {
        redirectWithMessage($_SERVER['HTTP_REFERER'] ?? (APP_URL . '/index.php'), 'error', 'New password must be at least 6 characters long.');
    }

    // Verify current password
    $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$currentUser['id']]);
    $hash = $stmt->fetchColumn();

    if (!password_verify($currentPass, $hash)) {
        redirectWithMessage($_SERVER['HTTP_REFERER'] ?? (APP_URL . '/index.php'), 'error', 'Incorrect current password entered.');
    }

    $newHash = password_hash($newPass, PASSWORD_BCRYPT);
    $upStmt = $db->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
    $upStmt->execute([$newHash, $currentUser['id']]);

    logActivity($currentUser['id'], 'PASSWORD_CHANGED', 'User changed their account password');
    redirectWithMessage($_SERVER['HTTP_REFERER'] ?? (APP_URL . '/index.php'), 'success', 'Password updated successfully!');
}

// 2. Admin Create Staff / User Account
if ($action === 'create_staff') {
    requireRole('admin');
    requireCsrfToken();

    $role = sanitizeInput($_POST['role'] ?? '');
    $username = sanitizeInput($_POST['username'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? 'Password@123';
    $firstName = sanitizeInput($_POST['first_name'] ?? '');
    $lastName = sanitizeInput($_POST['last_name'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $gender = sanitizeInput($_POST['gender'] ?? 'Male');
    $staffNo = sanitizeInput($_POST['staff_no'] ?? '');

    if (!$email || empty($username) || empty($firstName) || empty($lastName) || empty($staffNo)) {
        redirectWithMessage(APP_URL . '/admin/users.php', 'error', 'Please fill in all required fields with valid details.');
    }

    // Check duplicate username / email
    $check = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $check->execute([$username, $email]);
    if ($check->fetch()) {
        redirectWithMessage(APP_URL . '/admin/users.php', 'error', 'Username or Email is already registered by another account.');
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $db->beginTransaction();

    try {
        $uStmt = $db->prepare("INSERT INTO users (username, password, email, role, status, created_at) VALUES (?, ?, ?, ?, 'active', NOW())");
        $uStmt->execute([$username, $hash, $email, $role]);
        $newUserId = (int)$db->lastInsertId();

        if ($role === 'lecturer') {
            $deptId = (int)($_POST['department_id'] ?? 1);
            $title = sanitizeInput($_POST['title'] ?? 'Mr.');
            $qual = sanitizeInput($_POST['qualification'] ?? '');

            $lStmt = $db->prepare("INSERT INTO lecturers (user_id, staff_no, title, first_name, last_name, gender, phone, email, department_id, qualification, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
            $lStmt->execute([$newUserId, $staffNo, $title, $firstName, $lastName, $gender, $phone, $email, $deptId, $qual]);
        } elseif ($role === 'officer') {
            $unitId = (int)($_POST['unit_id'] ?? 1);
            $designation = sanitizeInput($_POST['designation'] ?? 'Clearance Officer');

            $oStmt = $db->prepare("INSERT INTO clearance_officers (user_id, staff_no, first_name, last_name, phone, email, unit_id, designation, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')");
            $oStmt->execute([$newUserId, $staffNo, $firstName, $lastName, $phone, $email, $unitId, $designation]);
        }

        $db->commit();
        logActivity($currentUser['id'], 'USER_CREATED', "Created $role account: $username ($email)");
        redirectWithMessage(APP_URL . '/admin/users.php', 'success', ucfirst($role) . " account created successfully!");
    } catch (Exception $e) {
        $db->rollBack();
        redirectWithMessage(APP_URL . '/admin/users.php', 'error', 'Failed to create user account: ' . $e->getMessage());
    }
}

// 3. Toggle User Account Status
if ($action === 'toggle_status') {
    requireRole('admin');
    requireCsrfToken();

    $userId = (int)($_POST['user_id'] ?? 0);
    $newStatus = sanitizeInput($_POST['status'] ?? 'active');

    if ($userId === (int)$currentUser['id']) {
        redirectWithMessage(APP_URL . '/admin/users.php', 'error', 'You cannot change your own account status.');
    }

    $stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
    $stmt->execute([$newStatus, $userId]);

    logActivity($currentUser['id'], 'USER_STATUS_UPDATE', "Changed user #$userId status to $newStatus");
    redirectWithMessage(APP_URL . '/admin/users.php', 'success', "User status updated to $newStatus.");
}

// 4. Reset User Password by Admin
if ($action === 'admin_reset_password') {
    requireRole('admin');
    requireCsrfToken();

    $userId = (int)($_POST['user_id'] ?? 0);
    $defaultPass = 'Password@123';
    $hash = password_hash($defaultPass, PASSWORD_BCRYPT);

    $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->execute([$hash, $userId]);

    logActivity($currentUser['id'], 'PASSWORD_RESET', "Administrator reset password for user ID: $userId");
    redirectWithMessage(APP_URL . '/admin/users.php', 'success', "Password reset successfully to '$defaultPass'.");
}

// Unknown action fallback
header('Location: ' . APP_URL . '/index.php');
exit;
