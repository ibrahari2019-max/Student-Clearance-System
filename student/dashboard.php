<?php
/**
 * Student Dashboard
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Student Portal Dashboard';
require_once __DIR__ . '/../includes/header.php';
requireRole('student');

$db = getDBConnection();
$user = getCurrentUser();
$student = $user['profile'] ?? [];
$studentId = (int)($student['id'] ?? 0);

// Registered courses count
$courseCount = (int)$db->query("SELECT COUNT(*) FROM course_registrations WHERE student_id = {$studentId}")->fetchColumn();

// CGPA
$cgpaData = computeStudentCGPA($studentId);

// Clearance Status
$cStmt = $db->prepare("SELECT cr.*, 
                              (SELECT COUNT(*) FROM clearance_history ch WHERE ch.request_id = cr.id AND ch.status = 'approved') AS approved_units,
                              (SELECT COUNT(*) FROM clearance_history ch WHERE ch.request_id = cr.id) AS total_units 
                       FROM clearance_requests cr 
                       WHERE cr.student_id = ? 
                       ORDER BY cr.id DESC LIMIT 1");
$cStmt->execute([$studentId]);
$clearance = $cStmt->fetch();

// Clearance unit breakdown if exists
$unitsBreakdown = [];
if ($clearance) {
    $hStmt = $db->prepare("SELECT ch.*, cu.unit_name, cu.unit_code 
                           FROM clearance_history ch 
                           JOIN clearance_units cu ON ch.unit_id = cu.id 
                           WHERE ch.request_id = ? 
                           ORDER BY cu.display_order ASC");
    $hStmt->execute([$clearance['id']]);
    $unitsBreakdown = $hStmt->fetchAll();
}

// Recent Approved Results
$rStmt = $db->prepare("SELECT r.*, c.course_code, c.course_title, c.course_unit, sm.semester_name 
                       FROM results r 
                       JOIN courses c ON r.course_id = c.id 
                       JOIN semesters sm ON r.semester_id = sm.id 
                       WHERE r.student_id = ? AND r.is_approved = 1 
                       ORDER BY r.id DESC LIMIT 5");
$rStmt->execute([$studentId]);
$recentResults = $rStmt->fetchAll();
?>

<!-- Welcome Banner -->
<div class="card" style="background:linear-gradient(135deg, #0A2540 0%, #1E40AF 100%);color:#FFFFFF;border:none;margin-bottom:1.5rem;">
  <div class="card-body" style="padding:1.75rem 2rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1.25rem;">
    <div>
      <div style="font-size:0.8rem;text-transform:uppercase;letter-spacing:0.06em;color:#93C5FD;font-weight:700;">NILEST Student Portal</div>
      <h2 style="font-size:1.75rem;font-weight:900;margin:0.25rem 0 0.5rem;color:#FFFFFF;">
        Welcome, <?= e($student['first_name'] . ' ' . $student['last_name']) ?>
      </h2>
      <div style="font-size:0.92rem;color:#E2E8F0;">
        Matric: <strong><?= e($student['matric_no']) ?></strong> &bull; 
        Programme: <strong><?= e($student['prog_name']) ?></strong> &bull; 
        Level: <strong><?= e($student['level_code']) ?></strong>
      </div>
    </div>
    <div>
      <?php if (!$clearance): ?>
        <a href="<?= APP_URL ?>/student/clearance.php" class="btn btn-warning btn-lg">
          <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
          <span>Initiate Clearance</span>
        </a>
      <?php elseif ($clearance['overall_status'] === 'completed'): ?>
        <a href="<?= APP_URL ?>/student/clearance-history.php" class="btn btn-success btn-lg">
          <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
          <span>Print Clearance Certificate</span>
        </a>
      <?php else: ?>
        <a href="<?= APP_URL ?>/student/clearance.php" class="btn btn-outline" style="color:#FFF;border-color:rgba(255,255,255,0.4);">
          Track Clearance Progress
        </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Student Metrics -->
<div class="metrics-grid">
  <div class="metric-card card-navy">
    <div class="metric-info">
      <span class="metric-title">Matriculation No</span>
      <span style="font-size:1.25rem;font-weight:800;color:var(--color-primary);margin-top:4px;"><?= e($student['matric_no']) ?></span>
      <span class="metric-subtitle"><?= e($student['dept_code']) ?> Dept</span>
    </div>
    <div class="metric-icon-wrap icon-navy">
      <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"></rect><circle cx="9" cy="10" r="2"></circle><line x1="15" y1="8" x2="17" y2="8"></line><line x1="15" y1="12" x2="17" y2="12"></line></svg>
    </div>
  </div>


  <div class="metric-card card-orange">
    <div class="metric-info">
      <span class="metric-title">Clearance Status</span>
      <span style="margin-top:6px;"><?= renderStatusBadge($clearance['overall_status'] ?? 'Not Submitted') ?></span>
      <span class="metric-subtitle">
        <?php if ($clearance): ?>
          <?= (int)$clearance['approved_units'] ?> / <?= (int)$clearance['total_units'] ?> Units Cleared
        <?php else: ?>
          Application Not Started
        <?php endif; ?>
      </span>
    </div>
    <div class="metric-icon-wrap icon-orange">
      <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
    </div>
  </div>
</div>

<!-- Clearance Unit Progress Stepper -->
<?php if ($clearance && !empty($unitsBreakdown)): ?>
  <div class="card">
    <div class="card-header">
      <div>
        <div class="card-title">Clearance Unit Approval Tracker</div>
        <div class="card-subtitle">Status across mandatory institute clearance desks</div>
      </div>
      <a href="<?= APP_URL ?>/student/clearance.php" class="btn btn-sm btn-outline">Full Clearance Details</a>
    </div>
    <div class="card-body">
      <div class="clearance-stepper">
        <?php foreach ($unitsBreakdown as $ub): 
          $stClass = 'step-' . strtolower($ub['status']);
        ?>
          <div class="clearance-step-card <?= $stClass ?>">
            <div class="step-card-header">
              <span class="step-number"><?= e($ub['unit_code']) ?></span>
              <?= renderStatusBadge($ub['status']) ?>
            </div>
            <div class="step-title"><?= e($ub['unit_name']) ?></div>
            <?php if (!empty($ub['remarks'])): ?>
              <div class="step-remarks">&ldquo;<?= e($ub['remarks']) ?>&rdquo;</div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
<?php endif; ?>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
