<?php
/**
 * Core Helper Functions
 * NILEST Student's Clearance & Result Processing System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/csrf.php';

/**
 * Escape output for safe HTML display
 * @param mixed $string
 * @return string
 */
function e($string): string {
    return htmlspecialchars((string)($string ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitize string input
 * @param mixed $data
 * @return string
 */
function sanitizeInput($data): string {
    if (is_array($data)) {
        return '';
    }
    return trim(strip_tags((string)$data));
}

/**
 * Log sensitive activity to the activity_logs table
 * @param int|null $userId
 * @param string $action
 * @param string|null $details
 * @return bool
 */
function logActivity(?int $userId, string $action, ?string $details = null): bool {
    try {
        $db = getDBConnection();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);

        $stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        return $stmt->execute([$userId, $action, $details, $ip, $ua]);
    } catch (Exception $e) {
        error_log("Failed to log activity: " . $e->getMessage());
        return false;
    }
}

/**
 * Get system setting by key
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function getSystemSetting(string $key, $default = null) {
    static $settingsCache = null;

    if ($settingsCache === null) {
        try {
            $db = getDBConnection();
            $stmt = $db->query("SELECT setting_key, setting_value FROM system_settings");
            $settingsCache = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Exception $e) {
            $settingsCache = [];
        }
    }

    return $settingsCache[$key] ?? $default;
}

/**
 * Update system setting value
 * @param string $key
 * @param string $value
 * @return bool
 */
function updateSystemSetting(string $key, string $value): bool {
    try {
        $db = getDBConnection();
        $stmt = $db->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = ?");
        return $stmt->execute([$value, $key]);
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Get active academic session
 * @return array|null
 */
function getCurrentSession(): ?array {
    try {
        $db = getDBConnection();
        $stmt = $db->query("SELECT * FROM academic_sessions WHERE is_current = 1 LIMIT 1");
        $session = $stmt->fetch();
        if (!$session) {
            $stmt = $db->query("SELECT * FROM academic_sessions ORDER BY id DESC LIMIT 1");
            $session = $stmt->fetch();
        }
        return $session ?: null;
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Get active semester
 * @return array|null
 */
function getCurrentSemester(): ?array {
    try {
        $db = getDBConnection();
        $stmt = $db->query("SELECT * FROM semesters WHERE is_current = 1 LIMIT 1");
        $sem = $stmt->fetch();
        if (!$sem) {
            $stmt = $db->query("SELECT * FROM semesters ORDER BY id ASC LIMIT 1");
            $sem = $stmt->fetch();
        }
        return $sem ?: null;
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Compute Grade, Grade Point, and Quality Points for a given score & units
 * @param float $totalScore
 * @param int $courseUnit
 * @return array ['grade' => 'A', 'grade_point' => 4.0, 'quality_points' => 12.0, 'description' => '...']
 */
function calculateGradeAndPoints(float $totalScore, int $courseUnit = 2): array {
    $db = getDBConnection();
    static $scales = null;

    if ($scales === null) {
        $stmt = $db->query("SELECT * FROM grading_scales WHERE is_active = 1 ORDER BY min_score DESC");
        $scales = $stmt->fetchAll();
    }

    foreach ($scales as $scale) {
        if ($totalScore >= (float)$scale['min_score'] && $totalScore <= (float)$scale['max_score']) {
            $gp = (float)$scale['grade_point'];
            return [
                'grade'          => $scale['grade_letter'],
                'grade_point'    => $gp,
                'quality_points' => round($gp * $courseUnit, 2),
                'description'    => $scale['description']
            ];
        }
    }

    // Default Fallback to F
    return [
        'grade'          => 'F',
        'grade_point'    => 0.00,
        'quality_points' => 0.00,
        'description'    => 'Fail'
    ];
}

/**
 * Calculate GPA for a specific student, session, and semester
 * GPA = Total Quality Points / Total Course Units
 * @param int $studentId
 * @param int $sessionId
 * @param int $semesterId
 * @return array ['gpa' => 3.50, 'total_units' => 18, 'total_qp' => 63.00, 'course_count' => 6]
 */
function computeStudentGPA(int $studentId, int $sessionId, int $semesterId): array {
    $db = getDBConnection();
    $sql = "SELECT r.quality_points, c.course_unit 
            FROM results r
            JOIN courses c ON r.course_id = c.id
            WHERE r.student_id = ? 
              AND r.session_id = ? 
              AND r.semester_id = ? 
              AND r.is_approved = 1";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$studentId, $sessionId, $semesterId]);
    $rows = $stmt->fetchAll();

    $totalUnits = 0;
    $totalQP = 0.0;
    $count = count($rows);

    foreach ($rows as $row) {
        $totalUnits += (int)$row['course_unit'];
        $totalQP += (float)$row['quality_points'];
    }

    $gpa = ($totalUnits > 0) ? round($totalQP / $totalUnits, 2) : 0.00;

    return [
        'gpa'          => $gpa,
        'total_units'  => $totalUnits,
        'total_qp'     => $totalQP,
        'course_count' => $count
    ];
}

/**
 * Calculate Cumulative GPA (CGPA) across all approved semesters for a student
 * CGPA = Total QP / Total Units
 * @param int $studentId
 * @return array ['cgpa' => 3.42, 'total_units' => 36, 'total_qp' => 123.00, 'class_of_diploma' => 'Upper Credit']
 */
function computeStudentCGPA(int $studentId): array {
    $db = getDBConnection();
    $sql = "SELECT r.quality_points, c.course_unit 
            FROM results r
            JOIN courses c ON r.course_id = c.id
            WHERE r.student_id = ? 
              AND r.is_approved = 1";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$studentId]);
    $rows = $stmt->fetchAll();

    $totalUnits = 0;
    $totalQP = 0.0;

    foreach ($rows as $row) {
        $totalUnits += (int)$row['course_unit'];
        $totalQP += (float)$row['quality_points'];
    }

    $cgpa = ($totalUnits > 0) ? round($totalQP / $totalUnits, 2) : 0.00;

    // Determine Classification
    $classification = 'Pass';
    if ($cgpa >= 3.50) {
        $classification = 'Distinction';
    } elseif ($cgpa >= 3.00) {
        $classification = 'Upper Credit';
    } elseif ($cgpa >= 2.50) {
        $classification = 'Lower Credit';
    } elseif ($cgpa >= 2.00) {
        $classification = 'Pass';
    } else {
        $classification = 'Fail / Unsatisfactory';
    }

    return [
        'cgpa'             => $cgpa,
        'total_units'      => $totalUnits,
        'total_qp'         => $totalQP,
        'classification'   => $classification
    ];
}

/**
 * Check and refresh overall status of a clearance request
 * If all active units are approved, marks COMPLETED
 * If any rejected, status reflects 'rejected' or 'in_progress'
 * @param int $requestId
 * @return string
 */
function checkAndUpdateClearanceStatus(int $requestId): string {
    $db = getDBConnection();

    // Fetch all active units count
    $stmtUnits = $db->query("SELECT id FROM clearance_units WHERE is_active = 1");
    $activeUnitIds = $stmtUnits->fetchAll(PDO::FETCH_COLUMN);
    $totalActive = count($activeUnitIds);

    // Fetch status counts for this request
    $stmt = $db->prepare("SELECT unit_id, status FROM clearance_history WHERE request_id = ?");
    $stmt->execute([$requestId]);
    $history = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // unit_id => status

    $approvedCount = 0;
    $rejectedCount = 0;
    $pendingCount = 0;

    foreach ($activeUnitIds as $uId) {
        $st = $history[$uId] ?? 'pending';
        if ($st === 'approved') {
            $approvedCount++;
        } elseif ($st === 'rejected') {
            $rejectedCount++;
        } else {
            $pendingCount++;
        }
    }

    if ($totalActive > 0 && $approvedCount === $totalActive) {
        $newStatus = 'completed';
        $update = $db->prepare("UPDATE clearance_requests SET overall_status = 'completed', final_completion_date = NOW(), updated_at = NOW() WHERE id = ?");
        $update->execute([$requestId]);
    } elseif ($rejectedCount > 0) {
        $newStatus = 'rejected';
        $update = $db->prepare("UPDATE clearance_requests SET overall_status = 'rejected', updated_at = NOW() WHERE id = ?");
        $update->execute([$requestId]);
    } elseif ($approvedCount > 0) {
        $newStatus = 'in_progress';
        $update = $db->prepare("UPDATE clearance_requests SET overall_status = 'in_progress', updated_at = NOW() WHERE id = ?");
        $update->execute([$requestId]);
    } else {
        $newStatus = 'pending';
        $update = $db->prepare("UPDATE clearance_requests SET overall_status = 'pending', updated_at = NOW() WHERE id = ?");
        $update->execute([$requestId]);
    }

    return $newStatus;
}

/**
 * Format date nicely
 * @param string|null $dateStr
 * @param bool $includeTime
 * @return string
 */
function formatDate(?string $dateStr, bool $includeTime = false): string {
    if (!$dateStr) return '—';
    $time = strtotime($dateStr);
    if (!$time) return '—';
    return date($includeTime ? 'M d, Y h:i A' : 'M d, Y', $time);
}

/**
 * Return styled badge markup for statuses
 * @param string $status
 * @return string
 */
function renderStatusBadge(string $status): string {
    $st = strtolower(trim($status));
    $classes = [
        'approved'    => 'badge badge-success',
        'completed'   => 'badge badge-success',
        'active'      => 'badge badge-success',
        'pending'     => 'badge badge-warning',
        'in_progress' => 'badge badge-warning',
        'rejected'    => 'badge badge-danger',
        'inactive'    => 'badge badge-secondary',
        'suspended'   => 'badge badge-danger',
        'withdrawn'   => 'badge badge-dark',
        'graduated'   => 'badge badge-info',
    ];

    $cls = $classes[$st] ?? 'badge badge-light';
    $label = ucfirst(str_replace('_', ' ', $st));

    return '<span class="' . $cls . '">' . e($label) . '</span>';
}

/**
 * Redirect user with flash message for iziToast
 * @param string $url
 * @param string $type ('success', 'error', 'warning', 'info')
 * @param string $message
 * @return void
 */
function redirectWithMessage(string $url, string $type, string $message): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash_' . $type] = $message;
    header('Location: ' . $url);
    exit;
}
