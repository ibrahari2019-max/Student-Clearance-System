<?php
/**
 * Authentication and Role-Based Access Control (RBAC)
 * NILEST Student's Clearance & Result Processing System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

/**
 * Check if a user is currently logged in
 * @return bool
 */
function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role']);
}

/**
 * Get the currently logged in user info
 * @return array|null
 */
function getCurrentUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }

    static $currentUser = null;

    if ($currentUser === null) {
        $db = getDBConnection();
        $stmt = $db->prepare("SELECT id, username, email, role, status FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!$user || $user['status'] !== 'active') {
            // User deactivated or deleted
            logoutUser();
            return null;
        }

        // Attach role-specific profile details
        if ($user['role'] === 'student') {
            $sStmt = $db->prepare("SELECT s.*, d.name AS dept_name, d.code AS dept_code, p.name AS prog_name, p.code AS prog_code, l.level_name, l.level_code, a.session_name 
                                    FROM students s 
                                    LEFT JOIN departments d ON s.department_id = d.id 
                                    LEFT JOIN programmes p ON s.programme_id = p.id 
                                    LEFT JOIN academic_levels l ON s.level_id = l.id 
                                    LEFT JOIN academic_sessions a ON s.session_id = a.id 
                                    WHERE s.user_id = ? LIMIT 1");
            $sStmt->execute([$user['id']]);
            $user['profile'] = $sStmt->fetch() ?: [];
        } elseif ($user['role'] === 'lecturer') {
            $lStmt = $db->prepare("SELECT l.*, d.name AS dept_name, d.code AS dept_code 
                                    FROM lecturers l 
                                    LEFT JOIN departments d ON l.department_id = d.id 
                                    WHERE l.user_id = ? LIMIT 1");
            $lStmt->execute([$user['id']]);
            $user['profile'] = $lStmt->fetch() ?: [];
        } elseif ($user['role'] === 'officer') {
            $oStmt = $db->prepare("SELECT o.*, u.unit_name, u.unit_code, u.description AS unit_desc 
                                    FROM clearance_officers o 
                                    LEFT JOIN clearance_units u ON o.unit_id = u.id 
                                    WHERE o.user_id = ? LIMIT 1");
            $oStmt->execute([$user['id']]);
            $user['profile'] = $oStmt->fetch() ?: [];
        }

        $currentUser = $user;
    }

    return $currentUser;
}

/**
 * Require login. Redirects to login page if unauthenticated.
 * @return void
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        $_SESSION['flash_error'] = 'Please log in to access this page.';
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
}

/**
 * Require one or more specific roles
 * @param string|array $allowedRoles
 * @return void
 */
function requireRole($allowedRoles): void {
    requireLogin();

    $user = getCurrentUser();
    if (!$user) {
        $_SESSION['flash_error'] = 'User account session expired. Please log in again.';
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }

    $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];

    if (!in_array($user['role'], $roles, true)) {
        $_SESSION['flash_error'] = 'Access denied: You do not have permission to view that resource.';
        // Redirect to appropriate user dashboard
        switch ($user['role']) {
            case 'admin':
                header('Location: ' . APP_URL . '/admin/dashboard.php');
                break;
            case 'student':
                header('Location: ' . APP_URL . '/student/dashboard.php');
                break;
            case 'lecturer':
                header('Location: ' . APP_URL . '/lecturer/dashboard.php');
                break;
            case 'officer':
                header('Location: ' . APP_URL . '/officer/dashboard.php');
                break;
            default:
                header('Location: ' . APP_URL . '/login.php');
                break;
        }
        exit;
    }
}

/**
 * Perform secure user logout
 * @return void
 */
function logoutUser(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!empty($_SESSION['user_id'])) {
        logActivity($_SESSION['user_id'], 'USER_LOGOUT', 'User logged out of session');
    }
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}
