<?php
/**
 * Clearance Workflow Actions Handler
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

// 1. Student Submits Clearance Request
if ($action === 'submit_request') {
    requireRole('student');
    requireCsrfToken();

    $studentProfile = $currentUser['profile'] ?? [];
    $studentId = (int)($studentProfile['id'] ?? 0);
    $sessionId = (int)($studentProfile['session_id'] ?? 0);
    $note = sanitizeInput($_POST['student_note'] ?? '');

    if (!$studentId || !$sessionId) {
        redirectWithMessage(APP_URL . '/student/clearance.php', 'error', 'Unable to resolve your student academic record.');
    }

    // Check if open request exists
    $chk = $db->prepare("SELECT id, overall_status FROM clearance_requests WHERE student_id = ? AND session_id = ?");
    $chk->execute([$studentId, $sessionId]);
    $existing = $chk->fetch();

    if ($existing && in_array($existing['overall_status'], ['pending', 'in_progress', 'completed'])) {
        redirectWithMessage(APP_URL . '/student/clearance.php', 'warning', 'You already have an active clearance request (' . ucfirst($existing['overall_status']) . ').');
    }

    $db->beginTransaction();
    try {
        // Create clearance request
        $ins = $db->prepare("INSERT INTO clearance_requests (student_id, session_id, overall_status, student_note, submitted_at) VALUES (?, ?, 'pending', ?, NOW())");
        $ins->execute([$studentId, $sessionId, $note]);
        $requestId = (int)$db->lastInsertId();

        // Fetch all active clearance units
        $uStmt = $db->query("SELECT id FROM clearance_units WHERE is_active = 1 ORDER BY display_order ASC");
        $units = $uStmt->fetchAll(PDO::FETCH_COLUMN);

        $hStmt = $db->prepare("INSERT INTO clearance_history (request_id, unit_id, status) VALUES (?, ?, 'pending')");
        foreach ($units as $uId) {
            $hStmt->execute([$requestId, $uId]);
        }

        $db->commit();
        logActivity($currentUser['id'], 'CLEARANCE_SUBMITTED', "Student {$studentProfile['matric_no']} submitted clearance application #$requestId");
        redirectWithMessage(APP_URL . '/student/clearance.php', 'success', 'Your clearance application has been submitted to all units!');
    } catch (Exception $e) {
        $db->rollBack();
        redirectWithMessage(APP_URL . '/student/clearance.php', 'error', 'Failed to submit clearance: ' . $e->getMessage());
    }
}

// 2. Clearance Officer Approves or Rejects Request for Assigned Unit
if ($action === 'officer_action') {
    requireRole(['officer', 'admin']);
    requireCsrfToken();

    $requestId = (int)($_POST['request_id'] ?? 0);
    $unitId = (int)($_POST['unit_id'] ?? 0);
    $decision = sanitizeInput($_POST['decision'] ?? ''); // 'approved' or 'rejected'
    $remarks = sanitizeInput($_POST['remarks'] ?? '');

    if (!in_array($decision, ['approved', 'rejected'], true)) {
        redirectWithMessage($_SERVER['HTTP_REFERER'] ?? (APP_URL . '/officer/requests.php'), 'error', 'Invalid clearance decision.');
    }

    // Role check: If officer, MUST match officer's assigned unit!
    $officerId = null;
    if ($currentUser['role'] === 'officer') {
        $assignedUnit = (int)($currentUser['profile']['unit_id'] ?? 0);
        $officerId = (int)($currentUser['profile']['id'] ?? 0);

        if ($assignedUnit !== $unitId) {
            logActivity($currentUser['id'], 'UNAUTHORIZED_CLEARANCE_ATTEMPT', "Officer attempted to act on unit $unitId (assigned to $assignedUnit)");
            redirectWithMessage(APP_URL . '/officer/requests.php', 'error', 'Access Denied: You can only process clearance for your assigned unit.');
        }
    }

    // Rejection requires remark
    if ($decision === 'rejected' && empty($remarks)) {
        redirectWithMessage($_SERVER['HTTP_REFERER'] ?? (APP_URL . '/officer/requests.php'), 'error', 'A clear remark or reason is required when rejecting a clearance request.');
    }

    $db->beginTransaction();
    try {
        $up = $db->prepare("UPDATE clearance_history 
                            SET status = ?, remarks = ?, officer_id = ?, processed_at = NOW(), updated_at = NOW() 
                            WHERE request_id = ? AND unit_id = ?");
        $up->execute([$decision, $remarks, $officerId, $requestId, $unitId]);

        // Recalculate overall status (Marks COMPLETED if all units approved)
        $newOverall = checkAndUpdateClearanceStatus($requestId);

        $db->commit();
        logActivity($currentUser['id'], 'CLEARANCE_PROCESSED', "Processed clearance #$requestId for unit #$unitId: $decision. Overall status: $newOverall");

        $msg = ($decision === 'approved') 
            ? "Clearance request has been successfully approved."
            : "Clearance request marked as rejected with remarks saved.";

        redirectWithMessage($_SERVER['HTTP_REFERER'] ?? (APP_URL . '/officer/requests.php'), ($decision === 'approved' ? 'success' : 'warning'), $msg);
    } catch (Exception $e) {
        $db->rollBack();
        redirectWithMessage($_SERVER['HTTP_REFERER'] ?? (APP_URL . '/officer/requests.php'), 'error', 'Database error processing clearance: ' . $e->getMessage());
    }
}

// 3. Admin Manage Clearance Units (Add/Edit)
if ($action === 'save_unit') {
    requireRole('admin');
    requireCsrfToken();

    $unitId = (int)($_POST['unit_id'] ?? 0);
    $unitName = sanitizeInput($_POST['unit_name'] ?? '');
    $unitCode = strtoupper(sanitizeInput($_POST['unit_code'] ?? ''));
    $desc = sanitizeInput($_POST['description'] ?? '');
    $reqDetails = sanitizeInput($_POST['requirement_details'] ?? '');
    $order = (int)($_POST['display_order'] ?? 1);
    $isActive = !empty($_POST['is_active']) ? 1 : 0;

    if (empty($unitName) || empty($unitCode)) {
        redirectWithMessage(APP_URL . '/admin/clearance-units.php', 'error', 'Unit name and code are required.');
    }

    if ($unitId > 0) {
        $stmt = $db->prepare("UPDATE clearance_units SET unit_name = ?, unit_code = ?, description = ?, requirement_details = ?, display_order = ?, is_active = ? WHERE id = ?");
        $stmt->execute([$unitName, $unitCode, $desc, $reqDetails, $order, $isActive, $unitId]);
        logActivity($currentUser['id'], 'UNIT_UPDATED', "Updated clearance unit $unitCode");
        redirectWithMessage(APP_URL . '/admin/clearance-units.php', 'success', "Clearance unit '$unitName' updated.");
    } else {
        $stmt = $db->prepare("INSERT INTO clearance_units (unit_name, unit_code, description, requirement_details, display_order, is_active) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$unitName, $unitCode, $desc, $reqDetails, $order, $isActive]);
        logActivity($currentUser['id'], 'UNIT_CREATED', "Created clearance unit $unitCode");
        redirectWithMessage(APP_URL . '/admin/clearance-units.php', 'success', "Clearance unit '$unitName' created.");
    }
}

header('Location: ' . APP_URL . '/index.php');
exit;
