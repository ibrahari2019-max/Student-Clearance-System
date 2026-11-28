<?php
/**
 * Administrator Dashboard Overview
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Administrator Dashboard';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$db = getDBConnection();

// Dynamic Dashboard Statistics
$totalStudents = (int)$db->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalOfficers = (int)$db->query("SELECT COUNT(*) FROM clearance_officers")->fetchColumn();
$totalCourses = (int)$db->query("SELECT COUNT(*) FROM courses WHERE status = 'active'")->fetchColumn();

// Clearance breakdown
$pendingClearance = (int)$db->query("SELECT COUNT(*) FROM clearance_requests WHERE overall_status = 'pending' OR overall_status = 'in_progress'")->fetchColumn();
$approvedClearance = (int)$db->query("SELECT COUNT(*) FROM clearance_requests WHERE overall_status = 'completed'")->fetchColumn();
$rejectedClearance = (int)$db->query("SELECT COUNT(*) FROM clearance_requests WHERE overall_status = 'rejected'")->fetchColumn();

// Results Awaiting Approval
$pendingResults = (int)$db->query("SELECT COUNT(*) FROM result_approvals WHERE status = 'pending'")->fetchColumn();

// Department Student Population Breakdown for Chart
$deptStats = $db->query("SELECT d.code, d.name, COUNT(s.id) as student_count 
                         FROM departments d 
                         LEFT JOIN students s ON d.id = s.department_id 
                         GROUP BY d.id ORDER BY student_count DESC LIMIT 6")->fetchAll();

// Recent Clearance Approvals & Rejections
$recentClearance = $db->query("SELECT ch.*, cu.unit_name, s.matric_no, s.first_name, s.last_name 
                               FROM clearance_history ch 
                               JOIN clearance_requests cr ON ch.request_id = cr.id 
                               JOIN students s ON cr.student_id = s.id 
                               JOIN clearance_units cu ON ch.unit_id = cu.id 
                               WHERE ch.status IN ('approved', 'rejected') 
                               ORDER BY ch.updated_at DESC LIMIT 5")->fetchAll();

// Recent Result Submissions
$recentSubmissions = $db->query("SELECT ra.*, c.course_code, c.course_title, l.first_name, l.last_name, s.session_name, sm.semester_name 
                                FROM result_approvals ra 
                                JOIN courses c ON ra.course_id = c.id 
                                JOIN lecturers l ON ra.lecturer_id = l.id 
                                JOIN academic_sessions s ON ra.session_id = s.id 
                                JOIN semesters sm ON ra.semester_id = sm.id 
                                ORDER BY ra.submitted_at DESC LIMIT 5")->fetchAll();

// Recent Students Registered
$recentStudents = $db->query("SELECT s.*, p.name AS prog_name, d.code AS dept_code 
                             FROM students s 
                             LEFT JOIN programmes p ON s.programme_id = p.id 
                             LEFT JOIN departments d ON s.department_id = d.id 
                             ORDER BY s.id DESC LIMIT 5")->fetchAll();
?>

<!-- Metric Summary Cards -->
<div class="metrics-grid">
  <div class="metric-card card-navy">
    <div class="metric-info">
      <span class="metric-title">Total Students</span>
      <span class="metric-value" data-count="<?= $totalStudents ?>"><?= $totalStudents ?></span>
      <span class="metric-subtitle">Registered Profiles</span>
    </div>
    <div class="metric-icon-wrap icon-navy">
      <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
    </div>
  </div>


  <div class="metric-card card-cyan">
    <div class="metric-info">
      <span class="metric-title">Clearance Officers</span>
      <span class="metric-value" data-count="<?= $totalOfficers ?>"><?= $totalOfficers ?></span>
      <span class="metric-subtitle">Assigned Unit Desk</span>
    </div>
    <div class="metric-icon-wrap icon-cyan">
      <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
    </div>
  </div>

  <div class="metric-card card-orange">
    <div class="metric-info">
      <span class="metric-title">Pending Clearance</span>
      <span class="metric-value" data-count="<?= $pendingClearance ?>"><?= $pendingClearance ?></span>
      <span class="metric-subtitle">Awaiting Officer Action</span>
    </div>
    <div class="metric-icon-wrap icon-orange">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
    </div>
  </div>

  <div class="metric-card card-green">
    <div class="metric-info">
      <span class="metric-title">Approved Clearance</span>
      <span class="metric-value" data-count="<?= $approvedClearance ?>"><?= $approvedClearance ?></span>
      <span class="metric-subtitle">Completed Certification</span>
    </div>
    <div class="metric-icon-wrap icon-green">
      <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
    </div>
  </div>

  <div class="metric-card card-red">
    <div class="metric-info">
      <span class="metric-title">Rejected Clearance</span>
      <span class="metric-value" data-count="<?= $rejectedClearance ?>"><?= $rejectedClearance ?></span>
      <span class="metric-subtitle">Flagged Deficiencies</span>
    </div>
    <div class="metric-icon-wrap icon-red">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
    </div>
  </div>

  <div class="metric-card card-orange">
    <div class="metric-info">
      <span class="metric-title">Results Awaiting Review</span>
      <span class="metric-value" data-count="<?= $pendingResults ?>"><?= $pendingResults ?></span>
      <span class="metric-subtitle">Batches for Admin</span>
    </div>
    <div class="metric-icon-wrap icon-orange">
      <svg viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
    </div>
  </div>
</div>

<!-- Dashboard Grid (Visual Charts & Distribution) -->
<div class="dashboard-grid">
  <!-- Left Side: Student Population & Monthly Clearance -->
  <div class="card">
    <div class="card-header">
      <div>
        <div class="card-title">Student Population by Academic Department</div>
        <div class="card-subtitle">Distribution of enrolled students across NILEST academic departments</div>
      </div>
      <a href="<?= APP_URL ?>/admin/students.php" class="btn btn-sm btn-outline">View All Students</a>
    </div>
    <div class="card-body">
      <?php foreach ($deptStats as $dept): 
        $pct = ($totalStudents > 0) ? round(($dept['student_count'] / $totalStudents) * 100) : 0;
      ?>
        <div class="stat-bar-group">
          <div class="stat-bar-header">
            <span><strong><?= e($dept['code']) ?></strong> &mdash; <?= e($dept['name']) ?></span>
            <span><?= $dept['student_count'] ?> Students (<?= $pct ?>%)</span>
          </div>
          <div class="stat-progress-track">
            <div class="stat-progress-fill fill-navy" style="width: <?= max(5, $pct) ?>%;"></div>
          </div>
        </div>
      <?php endforeach; ?>

      <!-- Monthly Clearance Activity Native Canvas Chart -->
      <div style="margin-top: 2rem;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
          <h4 style="font-size:0.95rem;font-weight:700;color:var(--color-primary);">Monthly Clearance Processing Volume</h4>
          <span class="badge badge-info">Current Academic Year</span>
        </div>
        <canvas id="monthlyClearanceChart" width="600" height="180" data-series="Jan:6,Feb:14,Mar:22,Apr:18,May:35,Jun:28"></canvas>
      </div>
    </div>
  </div>

  <!-- Right Side: Clearance Status Donut Chart & Action Shortcuts -->
  <div>
    <div class="card">
      <div class="card-header">
        <div class="card-title">Clearance Status Overview</div>
        <span class="badge badge-secondary"><?= ($approvedClearance + $pendingClearance + $rejectedClearance) ?> Total</span>
      </div>
      <div class="card-body">
        <div class="donut-chart-wrap">
          <canvas id="clearanceDonutChart" 
                  width="180" 
                  height="180" 
                  data-approved="<?= $approvedClearance ?>" 
                  data-pending="<?= $pendingClearance ?>" 
                  data-rejected="<?= $rejectedClearance ?>">
          </canvas>
          <div class="donut-legend">
            <div class="legend-item">
              <span class="legend-color" style="background:#10B981;"></span>
              <span><strong><?= $approvedClearance ?></strong> Completed</span>
            </div>
            <div class="legend-item">
              <span class="legend-color" style="background:#F59E0B;"></span>
              <span><strong><?= $pendingClearance ?></strong> Pending / In Review</span>
            </div>
            <div class="legend-item">
              <span class="legend-color" style="background:#EF4444;"></span>
              <span><strong><?= $rejectedClearance ?></strong> Rejected / Issues</span>
            </div>
          </div>
        </div>
      </div>
      <div class="card-footer">
        <a href="<?= APP_URL ?>/admin/clearance-requests.php" class="btn btn-sm btn-primary btn-block">Manage All Clearance Requests</a>
      </div>
    </div>

    <!-- Quick Shortcuts Card -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">Quick Administration Actions</div>
      </div>
      <div class="card-body" style="display:flex;flex-direction:column;gap:0.6rem;">
        <a href="<?= APP_URL ?>/admin/add-student.php" class="btn btn-outline" style="justify-content:flex-start;">
          <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
          <span>Register New Student</span>
        </a>
        <a href="<?= APP_URL ?>/admin/result-approvals.php" class="btn btn-outline" style="justify-content:flex-start;">
          <svg viewBox="0 0 24 24"><polyline points="9 11 12 14 22 4"></polyline></svg>
          <span>Review Submitted Results (<?= $pendingResults ?>)</span>
        </a>
        <a href="<?= APP_URL ?>/admin/reports.php" class="btn btn-outline" style="justify-content:flex-start;">
          <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path></svg>
          <span>Generate Performance & Clearance Reports</span>
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Recent Activities Tables Grid -->
<div class="dashboard-grid">
  <!-- Recent Result Submissions -->
  <div class="card">
    <div class="card-header">
      <div>
        <div class="card-title">Recent Result Submissions from Lecturers</div>
        <div class="card-subtitle">Course batches awaiting review and publishing</div>
      </div>
      <a href="<?= APP_URL ?>/admin/result-approvals.php" class="btn btn-sm btn-outline">Review All</a>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Course</th>
            <th>Lecturer</th>
            <th>Session / Term</th>
            <th>Students</th>
            <th>Status</th>
            <th>Submitted</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recentSubmissions)): ?>
            <tr><td colspan="6" class="text-center" style="padding:1.5rem;color:var(--text-muted);">No result submissions recorded yet.</td></tr>
          <?php else: ?>
            <?php foreach ($recentSubmissions as $sub): ?>
              <tr>
                <td><strong><?= e($sub['course_code']) ?></strong><br><small class="text-muted"><?= e($sub['course_title']) ?></small></td>
                <td><?= e($sub['first_name'] . ' ' . $sub['last_name']) ?></td>
                <td><?= e($sub['session_name']) ?><br><small><?= e($sub['semester_name']) ?></small></td>
                <td><?= (int)$sub['total_students'] ?></td>
                <td><?= renderStatusBadge($sub['status']) ?></td>
                <td><?= formatDate($sub['submitted_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Recent Clearance Actions -->
  <div class="card">
    <div class="card-header">
      <div>
        <div class="card-title">Recent Clearance Decisions</div>
        <div class="card-subtitle">Officer approvals & rejections</div>
      </div>
      <a href="<?= APP_URL ?>/admin/clearance-requests.php" class="btn btn-sm btn-outline">Full Tracker</a>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Student</th>
            <th>Clearance Unit</th>
            <th>Status</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recentClearance)): ?>
            <tr><td colspan="4" class="text-center" style="padding:1.5rem;color:var(--text-muted);">No clearance activities yet.</td></tr>
          <?php else: ?>
            <?php foreach ($recentClearance as $cl): ?>
              <tr>
                <td>
                  <strong><?= e($cl['matric_no']) ?></strong><br>
                  <small><?= e($cl['first_name'] . ' ' . $cl['last_name']) ?></small>
                </td>
                <td><?= e($cl['unit_name']) ?></td>
                <td><?= renderStatusBadge($cl['status']) ?></td>
                <td><?= formatDate($cl['updated_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
