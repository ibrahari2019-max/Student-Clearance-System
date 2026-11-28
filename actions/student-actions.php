<?php
/**
 * Student Management Actions Handler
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

// 1. Add New Student
if ($action === 'add') {
    requireCsrfToken();

    $matricNo = strtoupper(sanitizeInput($_POST['matric_no'] ?? ''));
    $firstName = sanitizeInput($_POST['first_name'] ?? '');
    $middleName = sanitizeInput($_POST['middle_name'] ?? '');
    $lastName = sanitizeInput($_POST['last_name'] ?? '');
    $gender = sanitizeInput($_POST['gender'] ?? 'Male');
    $dob = sanitizeInput($_POST['dob'] ?? null);
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $address = sanitizeInput($_POST['address'] ?? '');
    $deptId = (int)($_POST['department_id'] ?? 0);
    $progId = (int)($_POST['programme_id'] ?? 0);
    $levelId = (int)($_POST['level_id'] ?? 0);
    $sessionId = (int)($_POST['session_id'] ?? 0);
    $admYear = (int)($_POST['admission_year'] ?? date('Y'));
    $password = $_POST['password'] ?? 'Password@123';

    if (empty($matricNo) || empty($firstName) || empty($lastName) || !$email || empty($deptId) || empty($progId)) {
        redirectWithMessage(APP_URL . '/admin/add-student.php', 'error', 'Please fill in all required student details correctly.');
    }

    // Verify unique matric_no and email
    $chk = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $chk->execute([$matricNo, $email]);
    if ($chk->fetch()) {
        redirectWithMessage(APP_URL . '/admin/add-student.php', 'error', 'Matriculation number or Email is already registered.');
    }

    $db->beginTransaction();
    try {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        // Create user
        $uStmt = $db->prepare("INSERT INTO users (username, password, email, role, status, created_at) VALUES (?, ?, ?, 'student', 'active', NOW())");
        $uStmt->execute([$matricNo, $hash, $email]);
        $newUserId = (int)$db->lastInsertId();

        // Create student profile
        $sStmt = $db->prepare("INSERT INTO students (user_id, matric_no, first_name, middle_name, last_name, gender, dob, phone, email, address, department_id, programme_id, level_id, session_id, admission_year, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())");
        $sStmt->execute([$newUserId, $matricNo, $firstName, $middleName, $lastName, $gender, $dob, $phone, $email, $address, $deptId, $progId, $levelId, $sessionId, $admYear]);
        $newStudentId = (int)$db->lastInsertId();

        // Automatically enroll student in existing courses matching their programme and level
        $currentSem = getCurrentSemester();
        $semId = $currentSem ? (int)$currentSem['id'] : 1;
        $cStmt = $db->prepare("SELECT id FROM courses WHERE programme_id = ? AND level_id = ? AND status = 'active'");
        $cStmt->execute([$progId, $levelId]);
        $courses = $cStmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($courses)) {
            $regStmt = $db->prepare("INSERT IGNORE INTO course_registrations (student_id, course_id, session_id, semester_id, status) VALUES (?, ?, ?, ?, 'registered')");
            foreach ($courses as $cId) {
                $regStmt->execute([$newStudentId, $cId, $sessionId, $semId]);
            }
        }

        $db->commit();
        logActivity($currentUser['id'], 'STUDENT_REGISTERED', "Registered new student: $matricNo ($firstName $lastName)");
        redirectWithMessage(APP_URL . '/admin/students.php', 'success', "Student $matricNo registered successfully!");
    } catch (Exception $e) {
        $db->rollBack();
        redirectWithMessage(APP_URL . '/admin/add-student.php', 'error', 'Failed to register student: ' . $e->getMessage());
    }
}

// 2. Edit Student
if ($action === 'edit') {
    requireCsrfToken();

    $studentId = (int)($_POST['student_id'] ?? 0);
    $firstName = sanitizeInput($_POST['first_name'] ?? '');
    $middleName = sanitizeInput($_POST['middle_name'] ?? '');
    $lastName = sanitizeInput($_POST['last_name'] ?? '');
    $gender = sanitizeInput($_POST['gender'] ?? 'Male');
    $dob = sanitizeInput($_POST['dob'] ?? null);
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $address = sanitizeInput($_POST['address'] ?? '');
    $deptId = (int)($_POST['department_id'] ?? 0);
    $progId = (int)($_POST['programme_id'] ?? 0);
    $levelId = (int)($_POST['level_id'] ?? 0);
    $sessionId = (int)($_POST['session_id'] ?? 0);
    $status = sanitizeInput($_POST['status'] ?? 'active');

    if (empty($studentId) || empty($firstName) || empty($lastName) || !$email) {
        redirectWithMessage(APP_URL . '/admin/view-student.php?id=' . $studentId, 'error', 'Please provide valid details.');
    }

    // Get user_id
    $find = $db->prepare("SELECT user_id, matric_no FROM students WHERE id = ?");
    $find->execute([$studentId]);
    $stData = $find->fetch();

    if (!$stData) {
        redirectWithMessage(APP_URL . '/admin/students.php', 'error', 'Student record not found.');
    }

    $db->beginTransaction();
    try {
        // Update user email
        $uUp = $db->prepare("UPDATE users SET email = ?, updated_at = NOW() WHERE id = ?");
        $uUp->execute([$email, $stData['user_id']]);

        // Update student
        $sUp = $db->prepare("UPDATE students SET first_name = ?, middle_name = ?, last_name = ?, gender = ?, dob = ?, phone = ?, email = ?, address = ?, department_id = ?, programme_id = ?, level_id = ?, session_id = ?, status = ?, updated_at = NOW() WHERE id = ?");
        $sUp->execute([$firstName, $middleName, $lastName, $gender, $dob, $phone, $email, $address, $deptId, $progId, $levelId, $sessionId, $status, $studentId]);

        $db->commit();
        logActivity($currentUser['id'], 'STUDENT_UPDATED', "Updated student record for {$stData['matric_no']}");
        redirectWithMessage(APP_URL . '/admin/view-student.php?id=' . $studentId, 'success', 'Student record updated successfully!');
    } catch (Exception $e) {
        $db->rollBack();
        redirectWithMessage(APP_URL . '/admin/view-student.php?id=' . $studentId, 'error', 'Error updating student: ' . $e->getMessage());
    }
}

// 3. Delete Student Record
if ($action === 'delete') {
    requireCsrfToken();

    $studentId = (int)($_POST['student_id'] ?? 0);
    $stmt = $db->prepare("SELECT user_id, matric_no FROM students WHERE id = ?");
    $stmt->execute([$studentId]);
    $row = $stmt->fetch();

    if ($row) {
        // Deleting the user will cascade delete student, registrations, clearance requests, results
        $del = $db->prepare("DELETE FROM users WHERE id = ?");
        $del->execute([$row['user_id']]);
        logActivity($currentUser['id'], 'STUDENT_DELETED', "Deleted student {$row['matric_no']}");
        redirectWithMessage(APP_URL . '/admin/students.php', 'success', "Student record {$row['matric_no']} deleted.");
    } else {
        redirectWithMessage(APP_URL . '/admin/students.php', 'error', 'Student not found.');
    }
}

header('Location: ' . APP_URL . '/admin/students.php');
exit;
