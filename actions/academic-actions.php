<?php
/**
 * Academic Configuration Actions Handler
 * NILEST Student's Clearance & Result Processing System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');
$currentUser = getCurrentUser();
$action = $_GET['action'] ?? '';
$db = getDBConnection();

// 1. Department Actions
if ($action === 'save_department') {
    requireCsrfToken();
    $id = (int)($_POST['dept_id'] ?? 0);
    $code = strtoupper(sanitizeInput($_POST['code'] ?? ''));
    $name = sanitizeInput($_POST['name'] ?? '');
    $desc = sanitizeInput($_POST['description'] ?? '');

    if (empty($code) || empty($name)) {
        redirectWithMessage(APP_URL . '/admin/departments.php', 'error', 'Code and name are required.');
    }

    if ($id > 0) {
        $stmt = $db->prepare("UPDATE departments SET code = ?, name = ?, description = ? WHERE id = ?");
        $stmt->execute([$code, $name, $desc, $id]);
        redirectWithMessage(APP_URL . '/admin/departments.php', 'success', "Department $name updated.");
    } else {
        $stmt = $db->prepare("INSERT INTO departments (code, name, description) VALUES (?, ?, ?)");
        $stmt->execute([$code, $name, $desc]);
        redirectWithMessage(APP_URL . '/admin/departments.php', 'success', "Department $name created.");
    }
}

if ($action === 'delete_department') {
    requireCsrfToken();
    $id = (int)($_POST['dept_id'] ?? 0);
    $stmt = $db->prepare("DELETE FROM departments WHERE id = ?");
    $stmt->execute([$id]);
    redirectWithMessage(APP_URL . '/admin/departments.php', 'success', 'Department deleted successfully.');
}

// 2. Programme Actions
if ($action === 'save_programme') {
    requireCsrfToken();
    $id = (int)($_POST['prog_id'] ?? 0);
    $deptId = (int)($_POST['department_id'] ?? 0);
    $code = strtoupper(sanitizeInput($_POST['code'] ?? ''));
    $name = sanitizeInput($_POST['name'] ?? '');
    $type = sanitizeInput($_POST['degree_type'] ?? 'ND');
    $duration = (int)($_POST['duration_years'] ?? 2);

    if (empty($code) || empty($name) || !$deptId) {
        redirectWithMessage(APP_URL . '/admin/programmes.php', 'error', 'Please provide department, code and programme name.');
    }

    if ($id > 0) {
        $stmt = $db->prepare("UPDATE programmes SET department_id = ?, code = ?, name = ?, degree_type = ?, duration_years = ? WHERE id = ?");
        $stmt->execute([$deptId, $code, $name, $type, $duration, $id]);
        redirectWithMessage(APP_URL . '/admin/programmes.php', 'success', "Programme $name updated.");
    } else {
        $stmt = $db->prepare("INSERT INTO programmes (department_id, code, name, degree_type, duration_years) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$deptId, $code, $name, $type, $duration]);
        redirectWithMessage(APP_URL . '/admin/programmes.php', 'success', "Programme $name created.");
    }
}

if ($action === 'delete_programme') {
    requireCsrfToken();
    $id = (int)($_POST['prog_id'] ?? 0);
    $stmt = $db->prepare("DELETE FROM programmes WHERE id = ?");
    $stmt->execute([$id]);
    redirectWithMessage(APP_URL . '/admin/programmes.php', 'success', 'Programme deleted successfully.');
}

// 3. Course Actions
if ($action === 'save_course') {
    requireCsrfToken();
    $id = (int)($_POST['course_id'] ?? 0);
    $deptId = (int)($_POST['department_id'] ?? 0);
    $progId = (int)($_POST['programme_id'] ?? 0);
    $levelId = (int)($_POST['level_id'] ?? 0);
    $semId = (int)($_POST['semester_id'] ?? 1);
    $code = strtoupper(sanitizeInput($_POST['course_code'] ?? ''));
    $title = sanitizeInput($_POST['course_title'] ?? '');
    $unit = (int)($_POST['course_unit'] ?? 2);
    $status = sanitizeInput($_POST['status'] ?? 'active');

    if (empty($code) || empty($title) || !$progId) {
        redirectWithMessage(APP_URL . '/admin/courses.php', 'error', 'Please provide code, title, and programme.');
    }

    if ($id > 0) {
        $stmt = $db->prepare("UPDATE courses SET department_id = ?, programme_id = ?, level_id = ?, semester_id = ?, course_code = ?, course_title = ?, course_unit = ?, status = ? WHERE id = ?");
        $stmt->execute([$deptId, $progId, $levelId, $semId, $code, $title, $unit, $status, $id]);
        redirectWithMessage(APP_URL . '/admin/courses.php', 'success', "Course $code updated.");
    } else {
        $stmt = $db->prepare("INSERT INTO courses (department_id, programme_id, level_id, semester_id, course_code, course_title, course_unit, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$deptId, $progId, $levelId, $semId, $code, $title, $unit, $status]);
        redirectWithMessage(APP_URL . '/admin/courses.php', 'success', "Course $code added successfully.");
    }
}

if ($action === 'delete_course') {
    requireCsrfToken();
    $id = (int)($_POST['course_id'] ?? 0);
    $stmt = $db->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->execute([$id]);
    redirectWithMessage(APP_URL . '/admin/courses.php', 'success', 'Course deleted.');
}

// 4. Assign Course to Lecturer
if ($action === 'assign_course') {
    requireCsrfToken();
    $lecturerId = (int)($_POST['lecturer_id'] ?? 0);
    $courseId = (int)($_POST['course_id'] ?? 0);
    $sessionId = (int)($_POST['session_id'] ?? 0);
    $semesterId = (int)($_POST['semester_id'] ?? 0);

    if (!$lecturerId || !$courseId || !$sessionId || !$semesterId) {
        redirectWithMessage(APP_URL . '/admin/courses.php', 'error', 'Please select lecturer, course, session, and semester.');
    }

    $stmt = $db->prepare("INSERT IGNORE INTO lecturer_courses (lecturer_id, course_id, session_id, semester_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$lecturerId, $courseId, $sessionId, $semesterId]);

    redirectWithMessage(APP_URL . '/admin/courses.php', 'success', 'Course assigned to lecturer successfully.');
}

// 5. Academic Sessions & Semesters
if ($action === 'save_session') {
    requireCsrfToken();
    $name = sanitizeInput($_POST['session_name'] ?? '');
    $isCurrent = !empty($_POST['is_current']) ? 1 : 0;

    if (empty($name)) {
        redirectWithMessage(APP_URL . '/admin/academic-sessions.php', 'error', 'Session name is required (e.g., 2025/2026).');
    }

    if ($isCurrent) {
        $db->query("UPDATE academic_sessions SET is_current = 0");
    }

    $stmt = $db->prepare("INSERT INTO academic_sessions (session_name, is_current, status) VALUES (?, ?, 'active')");
    $stmt->execute([$name, $isCurrent]);

    redirectWithMessage(APP_URL . '/admin/academic-sessions.php', 'success', "Academic session $name created.");
}

if ($action === 'set_current_session') {
    requireCsrfToken();
    $sessionId = (int)($_POST['session_id'] ?? 0);
    $semId = (int)($_POST['semester_id'] ?? 0);

    if ($sessionId > 0) {
        $db->query("UPDATE academic_sessions SET is_current = 0");
        $stmt = $db->prepare("UPDATE academic_sessions SET is_current = 1 WHERE id = ?");
        $stmt->execute([$sessionId]);
        updateSystemSetting('current_session_id', (string)$sessionId);
    }

    if ($semId > 0) {
        $db->query("UPDATE semesters SET is_current = 0");
        $stmt = $db->prepare("UPDATE semesters SET is_current = 1 WHERE id = ?");
        $stmt->execute([$semId]);
        updateSystemSetting('current_semester_id', (string)$semId);
    }

    redirectWithMessage(APP_URL . '/admin/academic-sessions.php', 'success', 'Current academic session & semester updated.');
}

// 6. System Settings & Grading Scales
if ($action === 'save_settings') {
    requireCsrfToken();
    
    $settings = [
        'institution_name' => sanitizeInput($_POST['institution_name'] ?? ''),
        'institution_abbr' => sanitizeInput($_POST['institution_abbr'] ?? ''),
        'system_title'     => sanitizeInput($_POST['system_title'] ?? ''),
        'contact_email'    => sanitizeInput($_POST['contact_email'] ?? ''),
        'contact_phone'    => sanitizeInput($_POST['contact_phone'] ?? ''),
        'address'          => sanitizeInput($_POST['address'] ?? ''),
        'max_ca_score'     => sanitizeInput($_POST['max_ca_score'] ?? '40'),
        'max_exam_score'   => sanitizeInput($_POST['max_exam_score'] ?? '60'),
    ];

    foreach ($settings as $key => $val) {
        if (!empty($val)) {
            updateSystemSetting($key, $val);
        }
    }

    // Update grading scale thresholds if provided
    if (!empty($_POST['grades']) && is_array($_POST['grades'])) {
        foreach ($_POST['grades'] as $gId => $gData) {
            $gId = (int)$gId;
            $min = (float)($gData['min_score'] ?? 0);
            $max = (float)($gData['max_score'] ?? 0);
            $gp = (float)($gData['grade_point'] ?? 0);

            $gStmt = $db->prepare("UPDATE grading_scales SET min_score = ?, max_score = ?, grade_point = ? WHERE id = ?");
            $gStmt->execute([$min, $max, $gp, $gId]);
        }
    }

    logActivity($currentUser['id'], 'SETTINGS_UPDATED', 'Updated institution settings and grading configurations');
    redirectWithMessage(APP_URL . '/admin/settings.php', 'success', 'System configurations and grading settings saved successfully!');
}

header('Location: ' . APP_URL . '/index.php');
exit;
