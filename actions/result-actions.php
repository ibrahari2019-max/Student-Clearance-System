<?php
/**
 * Result Processing Actions Handler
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

// 1. Lecturer Saves / Updates Scores (Draft or Pre-submission)
if ($action === 'save_scores') {
    requireRole('lecturer');
    requireCsrfToken();

    $lecturerId = (int)($currentUser['profile']['id'] ?? 0);
    $courseId = (int)($_POST['course_id'] ?? 0);
    $sessionId = (int)($_POST['session_id'] ?? 0);
    $semesterId = (int)($_POST['semester_id'] ?? 0);
    $isFinalSubmit = !empty($_POST['final_submit']);

    // Verify lecturer is assigned to this course
    $chk = $db->prepare("SELECT id FROM lecturer_courses WHERE lecturer_id = ? AND course_id = ? AND session_id = ? AND semester_id = ?");
    $chk->execute([$lecturerId, $courseId, $sessionId, $semesterId]);
    if (!$chk->fetch()) {
        redirectWithMessage(APP_URL . '/lecturer/courses.php', 'error', 'Unauthorized: You are not assigned to instruct or submit results for this course.');
    }

    // Course units
    $cStmt = $db->prepare("SELECT course_unit, course_code FROM courses WHERE id = ?");
    $cStmt->execute([$courseId]);
    $course = $cStmt->fetch();
    $courseUnit = (int)($course['course_unit'] ?? 2);

    $caScores = $_POST['ca_score'] ?? [];
    $examScores = $_POST['exam_score'] ?? [];

    $maxCa = (float)getSystemSetting('max_ca_score', 40);
    $maxExam = (float)getSystemSetting('max_exam_score', 60);

    $db->beginTransaction();
    try {
        $count = 0;
        foreach ($caScores as $studentId => $rawCa) {
            $sId = (int)$studentId;
            $ca = min($maxCa, max(0.0, (float)$rawCa));
            $exam = min($maxExam, max(0.0, (float)($examScores[$sId] ?? 0)));
            $total = round($ca + $exam, 2);

            // Compute Grade & Quality Points
            $calc = calculateGradeAndPoints($total, $courseUnit);

            $stmt = $db->prepare("INSERT INTO results 
                (student_id, course_id, session_id, semester_id, ca_score, exam_score, total_score, grade, grade_point, quality_points, is_submitted, is_approved, lecturer_id, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, NOW())
                ON DUPLICATE KEY UPDATE 
                ca_score = VALUES(ca_score),
                exam_score = VALUES(exam_score),
                total_score = VALUES(total_score),
                grade = VALUES(grade),
                grade_point = VALUES(grade_point),
                quality_points = VALUES(quality_points),
                is_submitted = VALUES(is_submitted),
                lecturer_id = VALUES(lecturer_id),
                updated_at = NOW()");
            
            $subVal = $isFinalSubmit ? 1 : 0;
            $stmt->execute([$sId, $courseId, $sessionId, $semesterId, $ca, $exam, $total, $calc['grade'], $calc['grade_point'], $calc['quality_points'], $subVal, $lecturerId]);
            $count++;
        }

        // If submitting for administrative approval, record/update batch approval record
        if ($isFinalSubmit && $count > 0) {
            $appStmt = $db->prepare("INSERT INTO result_approvals 
                (course_id, session_id, semester_id, lecturer_id, total_students, status, submitted_at)
                VALUES (?, ?, ?, ?, ?, 'pending', NOW())
                ON DUPLICATE KEY UPDATE 
                total_students = VALUES(total_students),
                status = 'pending',
                rejection_reason = NULL,
                submitted_at = NOW(),
                reviewed_at = NULL");
            $appStmt->execute([$courseId, $sessionId, $semesterId, $lecturerId, $count]);

            logActivity($currentUser['id'], 'RESULT_SUBMITTED', "Submitted results for {$course['course_code']} ($count students)");
            $db->commit();
            redirectWithMessage(APP_URL . '/lecturer/submitted-results.php', 'success', "Course results for {$course['course_code']} submitted for administrative approval!");
        } else {
            logActivity($currentUser['id'], 'RESULT_SAVED', "Saved draft scores for {$course['course_code']} ($count students)");
            $db->commit();
            redirectWithMessage(APP_URL . '/lecturer/enter-results.php?course_id=' . $courseId . '&session_id=' . $sessionId . '&semester_id=' . $semesterId, 'success', 'Course scores saved successfully!');
        }

    } catch (Exception $e) {
        $db->rollBack();
        redirectWithMessage(APP_URL . '/lecturer/enter-results.php?course_id=' . $courseId, 'error', 'Error saving scores: ' . $e->getMessage());
    }
}

// 2. Administrator Review & Approval (Approve or Reject Result Batch)
if ($action === 'admin_review') {
    requireRole('admin');
    requireCsrfToken();

    $approvalId = (int)($_POST['approval_id'] ?? 0);
    $status = sanitizeInput($_POST['status'] ?? ''); // 'approved' or 'rejected'
    $rejectionReason = sanitizeInput($_POST['rejection_reason'] ?? '');

    if (!in_array($status, ['approved', 'rejected'], true)) {
        redirectWithMessage(APP_URL . '/admin/result-approvals.php', 'error', 'Invalid approval decision.');
    }

    if ($status === 'rejected' && empty($rejectionReason)) {
        redirectWithMessage(APP_URL . '/admin/result-approvals.php', 'error', 'Please provide a clear reason when rejecting submitted results.');
    }

    $chk = $db->prepare("SELECT * FROM result_approvals WHERE id = ?");
    $chk->execute([$approvalId]);
    $approval = $chk->fetch();

    if (!$approval) {
        redirectWithMessage(APP_URL . '/admin/result-approvals.php', 'error', 'Result submission record not found.');
    }

    $db->beginTransaction();
    try {
        if ($status === 'approved') {
            $stmt = $db->prepare("UPDATE result_approvals SET status = 'approved', approved_by = ?, rejection_reason = NULL, reviewed_at = NOW() WHERE id = ?");
            $stmt->execute([$currentUser['id'], $approvalId]);

            // Release results to students
            $rel = $db->prepare("UPDATE results SET is_approved = 1, updated_at = NOW() WHERE course_id = ? AND session_id = ? AND semester_id = ?");
            $rel->execute([$approval['course_id'], $approval['session_id'], $approval['semester_id']]);

            logActivity($currentUser['id'], 'RESULT_APPROVED', "Administrator approved results batch #$approvalId for course #{$approval['course_id']}");
            $db->commit();
            redirectWithMessage(APP_URL . '/admin/result-approvals.php', 'success', 'Course results approved and published to student dashboards!');
        } else {
            $stmt = $db->prepare("UPDATE result_approvals SET status = 'rejected', approved_by = ?, rejection_reason = ?, reviewed_at = NOW() WHERE id = ?");
            $stmt->execute([$currentUser['id'], $rejectionReason, $approvalId]);

            // Keep results unapproved so lecturer can rectify
            $rel = $db->prepare("UPDATE results SET is_submitted = 0, is_approved = 0, updated_at = NOW() WHERE course_id = ? AND session_id = ? AND semester_id = ?");
            $rel->execute([$approval['course_id'], $approval['session_id'], $approval['semester_id']]);

            logActivity($currentUser['id'], 'RESULT_REJECTED', "Administrator rejected results batch #$approvalId: $rejectionReason");
            $db->commit();
            redirectWithMessage(APP_URL . '/admin/result-approvals.php', 'warning', 'Results rejected and returned to lecturer with remarks.');
        }
    } catch (Exception $e) {
        $db->rollBack();
        redirectWithMessage(APP_URL . '/admin/result-approvals.php', 'error', 'Database error: ' . $e->getMessage());
    }
}

header('Location: ' . APP_URL . '/index.php');
exit;
