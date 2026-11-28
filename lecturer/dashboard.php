<?php
/**
 * Lecturer Dashboard
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Lecturer Dashboard';
require_once __DIR__ . '/../includes/header.php';
requireRole('lecturer');

$db = getDBConnection();
$user = getCurrentUser();
$lecturer = $user['profile'] ?? [];
$lecturerId = (int)($lecturer['id'] ?? 0);

// Assigned courses count
$assignedCount = (int)$db->prepare("SELECT COUNT(*) FROM lecturer_courses WHERE lecturer_id = ?")
    ->execute([$lecturerId]) ? $db->prepare("SELECT COUNT(*) FROM lecturer_courses WHERE lecturer_id = ?")->execute([$lecturerId]) && 1 : 0;
$stmt = $db->prepare("SELECT COUNT(*) FROM lecturer_courses WHERE lecturer_id = ?");
$stmt->execute([$lecturerId]);
$assignedCount = (int)$stmt->fetchColumn();

// Total students in assigned courses
$sStmt = $db->prepare("SELECT COUNT(DISTINCT cr.student_id) FROM course_registrations cr
                        JOIN lecturer_courses lc ON lc.course_id = cr.course_id
                        WHERE lc.lecturer_id = ?");
$sStmt->execute([$lecturerId]);
$studentCount = (int)$sStmt->fetchColumn();

// Result approvals - submitted
$raStmt = $db->prepare("SELECT COUNT(*) FROM result_approvals WHERE submitted_by = ?");
$raStmt->execute([$lecturerId]);
$submittedCount = (int)$raStmt->fetchColumn();

// Pending approval
$paStmt = $db->prepare("SELECT COUNT(*) FROM result_approvals WHERE submitted_by = ? AND status = 'pending'");
$paStmt->execute([$lecturerId]);
$pendingApproval = (int)$paStmt->fetchColumn();

// Recent assigned courses
$cStmt = $db->prepare("SELECT lc.*, c.course_code, c.course_title, c.course_unit, c.description,
                               d.name AS dept_name, sem.semester_name, ses.session_name,
                               (SELECT COUNT(*) FROM course_registrations cr WHERE cr.course_id = c.id) AS enrolled_count
                        FROM lecturer_courses lc
                        JOIN courses c ON lc.course_id = c.id
                        LEFT JOIN departments d ON c.department_id = d.id
                        LEFT JOIN semesters sem ON c.semester_id = sem.id
                        LEFT JOIN academic_sessions ses ON lc.session_id = ses.id
                        WHERE lc.lecturer_id = ?
                        ORDER BY lc.id DESC LIMIT 5");
$cStmt->execute([$lecturerId]);
$recentCourses = $cStmt->fetchAll();

// Recent submissions
$subStmt = $db->prepare("SELECT ra.*, c.course_code, c.course_title, ses.session_name, sem.semester_name
                          FROM result_approvals ra
                          JOIN courses c ON ra.course_id = c.id
                          JOIN academic_sessions ses ON ra.session_id = ses.id
                          JOIN semesters sem ON ra.semester_id = sem.id
                          WHERE ra.submitted_by = ?
                          ORDER BY ra.submitted_at DESC LIMIT 5");
$subStmt->execute([$lecturerId]);
$recentSubmissions = $subStmt->fetchAll();
?>

<!-- Welcome Banner -->
<div class="card" style="background:linear-gradient(135deg,#0A2540 0%,#1E40AF 100%);color:#FFF;border:none;margin-bottom:1.5rem;">
  <div class="card-body" style="padding:1.75rem 2rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1.25rem;">
    <div>
      <div style="font-size:0.8rem;text-transform:uppercase;letter-spacing:0.06em;color:#93C5FD;font-weight:700;">NILEST Lecturer Portal</div>
      <h2 style="font-size:1.75rem;font-weight:900;margin:0.25rem 0 0.5rem;color:#FFF;">
        Welcome, <?= e($lecturer['first_name'] . ' ' . $lecturer['last_name']) ?>
      </h2>
      <div style="font-size:0.9rem;color:#E2E8F0;">
        Staff ID: <strong><?= e($lecturer['staff_id']) ?></strong> &bull;
        <?= e($lecturer['designation'] ?? 'Lecturer') ?> &bull;
        <?= e($lecturer['dept_name'] ?? '') ?>
      </div>
    </div>
    <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
      <a href="<?= APP_URL ?>/lecturer/courses.php" class="btn btn-warning">
        <svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
        <span>My Courses</span>
      </a>
      <a href="<?= APP_URL ?>/lecturer/enter-results.php" class="btn btn-outline" style="color:#FFF;border-color:rgba(255,255,255,0.4);">
        Enter Results
      </a>
    </div>
  </div>
</div>

<!-- Metric Cards -->
<div class="metrics-grid">
  <div class="metric-card card-navy">
    <div class="metric-info">
      <span class="metric-title">Assigned Courses</span>
      <span class="metric-value" data-count="<?= $assignedCount ?>"><?= $assignedCount ?></span>
      <span class="metric-subtitle">Active Course Assignments</span>
    </div>
    <div class="metric-icon-wrap icon-navy">
      <svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
    </div>
  </div>
  <div class="metric-card card-blue">
    <div class="metric-info">
      <span class="metric-title">Total Students</span>
      <span class="metric-value" data-count="<?= $studentCount ?>"><?= $studentCount ?></span>
      <span class="metric-subtitle">In Assigned Courses</span>
    </div>
    <div class="metric-icon-wrap icon-blue">
      <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
    </div>
  </div>
  <div class="metric-card card-green">
    <div class="metric-info">
      <span class="metric-title">Results Submitted</span>
      <span class="metric-value" data-count="<?= $submittedCount ?>"><?= $submittedCount ?></span>
      <span class="metric-subtitle">Submission Batches</span>
    </div>
    <div class="metric-icon-wrap icon-green">
      <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
    </div>
  </div>
  <div class="metric-card card-orange">
    <div class="metric-info">
      <span class="metric-title">Awaiting Approval</span>
      <span class="metric-value" data-count="<?= $pendingApproval ?>"><?= $pendingApproval ?></span>
      <span class="metric-subtitle">Pending Admin Review</span>
    </div>
    <div class="metric-icon-wrap icon-orange">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
    </div>
  </div>
</div>

<!-- Quick Actions -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;margin-bottom:1.5rem;">
  <a href="<?= APP_URL ?>/lecturer/courses.php" class="card" style="text-decoration:none;cursor:pointer;transition:transform 0.2s;" onmouseenter="this.style.transform='translateY(-3px)'" onmouseleave="this.style.transform='translateY(0)'">
    <div class="card-body" style="display:flex;align-items:center;gap:1rem;padding:1.25rem;">
      <div style="width:44px;height:44px;border-radius:var(--border-radius-sm);background:var(--color-primary);color:#FFF;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
        <svg viewBox="0 0 24 24" style="width:20px;height:20px;"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
      </div>
      <div><div style="font-weight:700;color:var(--color-primary);">View My Courses</div><div style="font-size:0.8rem;color:var(--text-muted);">See all assigned courses</div></div>
    </div>
  </a>
  <a href="<?= APP_URL ?>/lecturer/students.php" class="card" style="text-decoration:none;cursor:pointer;transition:transform 0.2s;" onmouseenter="this.style.transform='translateY(-3px)'" onmouseleave="this.style.transform='translateY(0)'">
    <div class="card-body" style="display:flex;align-items:center;gap:1rem;padding:1.25rem;">
      <div style="width:44px;height:44px;border-radius:var(--border-radius-sm);background:var(--color-secondary);color:#FFF;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
        <svg viewBox="0 0 24 24" style="width:20px;height:20px;"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
      </div>
      <div><div style="font-weight:700;color:var(--color-primary);">View Students</div><div style="font-size:0.8rem;color:var(--text-muted);">Students in my courses</div></div>
    </div>
  </a>
  <a href="<?= APP_URL ?>/lecturer/enter-results.php" class="card" style="text-decoration:none;cursor:pointer;transition:transform 0.2s;" onmouseenter="this.style.transform='translateY(-3px)'" onmouseleave="this.style.transform='translateY(0)'">
    <div class="card-body" style="display:flex;align-items:center;gap:1rem;padding:1.25rem;">
      <div style="width:44px;height:44px;border-radius:var(--border-radius-sm);background:var(--color-success);color:#FFF;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
        <svg viewBox="0 0 24 24" style="width:20px;height:20px;"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
      </div>
      <div><div style="font-weight:700;color:var(--color-primary);">Enter Results</div><div style="font-size:0.8rem;color:var(--text-muted);">Input CA & exam scores</div></div>
    </div>
  </a>
  <a href="<?= APP_URL ?>/lecturer/submitted-results.php" class="card" style="text-decoration:none;cursor:pointer;transition:transform 0.2s;" onmouseenter="this.style.transform='translateY(-3px)'" onmouseleave="this.style.transform='translateY(0)'">
    <div class="card-body" style="display:flex;align-items:center;gap:1rem;padding:1.25rem;">
      <div style="width:44px;height:44px;border-radius:var(--border-radius-sm);background:var(--color-warning);color:#FFF;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
        <svg viewBox="0 0 24 24" style="width:20px;height:20px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
      </div>
      <div><div style="font-weight:700;color:var(--color-primary);">Submitted Results</div><div style="font-size:0.8rem;color:var(--text-muted);">Track submission status</div></div>
    </div>
  </a>
</div>

<!-- Recent Courses & Submissions -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;flex-wrap:wrap;">
  <!-- Recent Courses -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">My Assigned Courses</div>
      <a href="<?= APP_URL ?>/lecturer/courses.php" class="btn btn-sm btn-outline">View All</a>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr><th>Code</th><th>Course Title</th><th>Units</th><th>Students</th></tr>
        </thead>
        <tbody>
          <?php if (empty($recentCourses)): ?>
            <tr><td colspan="4" style="text-align:center;color:var(--text-muted);padding:1.5rem;">No courses assigned yet</td></tr>
          <?php else: ?>
            <?php foreach ($recentCourses as $c): ?>
            <tr>
              <td><strong style="color:var(--color-primary);"><?= e($c['course_code']) ?></strong></td>
              <td><?= e($c['course_title']) ?></td>
              <td style="text-align:center;"><?= (int)$c['course_unit'] ?></td>
              <td style="text-align:center;"><span class="badge badge-primary"><?= (int)$c['enrolled_count'] ?></span></td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Recent Submissions -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">Recent Result Submissions</div>
      <a href="<?= APP_URL ?>/lecturer/submitted-results.php" class="btn btn-sm btn-outline">View All</a>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr><th>Course</th><th>Session</th><th>Status</th><th>Date</th></tr>
        </thead>
        <tbody>
          <?php if (empty($recentSubmissions)): ?>
            <tr><td colspan="4" style="text-align:center;color:var(--text-muted);padding:1.5rem;">No submissions yet</td></tr>
          <?php else: ?>
            <?php foreach ($recentSubmissions as $s): ?>
            <tr>
              <td><strong style="color:var(--color-primary);"><?= e($s['course_code']) ?></strong></td>
              <td style="font-size:0.82rem;"><?= e($s['session_name']) ?></td>
              <td><?= renderStatusBadge($s['status']) ?></td>
              <td style="font-size:0.82rem;"><?= formatDate($s['submitted_at']) ?></td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
