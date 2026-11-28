<?php
/**
 * Administrator View Student Profile & Academic Transcript
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Student Profile & Academic Summary';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$db = getDBConnection();
$studentId = (int)($_GET['id'] ?? 0);

if (!$studentId) {
    redirectWithMessage(APP_URL . '/admin/students.php', 'error', 'No student specified.');
}

// Fetch Student Profile
$stmt = $db->prepare("SELECT s.*, u.username, u.status AS user_status, d.name AS dept_name, d.code AS dept_code, p.name AS prog_name, p.code AS prog_code, l.level_name, l.level_code, a.session_name 
                      FROM students s 
                      JOIN users u ON s.user_id = u.id 
                      LEFT JOIN departments d ON s.department_id = d.id 
                      LEFT JOIN programmes p ON s.programme_id = p.id 
                      LEFT JOIN academic_levels l ON s.level_id = l.id 
                      LEFT JOIN academic_sessions a ON s.session_id = a.id 
                      WHERE s.id = ? LIMIT 1");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if (!$student) {
    redirectWithMessage(APP_URL . '/admin/students.php', 'error', 'Student record not found.');
}

// Compute CGPA
$cgpaData = computeStudentCGPA($studentId);

// Fetch Enrolled Courses & Approved Results
$rStmt = $db->prepare("SELECT r.*, c.course_code, c.course_title, c.course_unit, sm.semester_name, ses.session_name 
                       FROM results r 
                       JOIN courses c ON r.course_id = c.id 
                       JOIN semesters sm ON r.semester_id = sm.id 
                       JOIN academic_sessions ses ON r.session_id = ses.id 
                       WHERE r.student_id = ? 
                       ORDER BY ses.id DESC, sm.id ASC");
$rStmt->execute([$studentId]);
$results = $rStmt->fetchAll();

// Fetch Clearance Record
$cStmt = $db->prepare("SELECT cr.*, ses.session_name 
                       FROM clearance_requests cr 
                       JOIN academic_sessions ses ON cr.session_id = ses.id 
                       WHERE cr.student_id = ? 
                       ORDER BY cr.id DESC LIMIT 1");
$cStmt->execute([$studentId]);
$clearanceRequest = $cStmt->fetch();

$clearanceHistory = [];
if ($clearanceRequest) {
    $hStmt = $db->prepare("SELECT ch.*, cu.unit_name, cu.unit_code, cu.requirement_details, co.first_name AS off_first, co.last_name AS off_last 
                           FROM clearance_history ch 
                           JOIN clearance_units cu ON ch.unit_id = cu.id 
                           LEFT JOIN clearance_officers co ON ch.officer_id = co.id 
                           WHERE ch.request_id = ? 
                           ORDER BY cu.display_order ASC");
    $hStmt->execute([$clearanceRequest['id']]);
    $clearanceHistory = $hStmt->fetchAll();
}

// Departments, Programmes, Levels, Sessions for edit modal
$departments = $db->query("SELECT id, name, code FROM departments ORDER BY name ASC")->fetchAll();
$programmes = $db->query("SELECT id, name, code FROM programmes ORDER BY name ASC")->fetchAll();
$levels = $db->query("SELECT id, level_code FROM academic_levels ORDER BY rank_order ASC")->fetchAll();
$sessions = $db->query("SELECT id, session_name FROM academic_sessions ORDER BY id DESC")->fetchAll();
?>

<!-- Header Actions -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);"><?= e($student['matric_no']) ?></h2>
    <p style="font-size:0.85rem;color:var(--text-muted);"><?= e($student['first_name'] . ' ' . $student['middle_name'] . ' ' . $student['last_name']) ?> &mdash; <?= e($student['prog_name']) ?></p>
  </div>
  <div class="btn-group no-print">
    <a href="<?= APP_URL ?>/admin/students.php" class="btn btn-outline">&larr; Back to Students</a>
    <button type="button" class="btn btn-outline" data-action="print">
      <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
      <span>Print Profile</span>
    </button>
    <button type="button" class="btn btn-secondary" data-modal-open="editStudentModal">
      <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
      <span>Edit Student</span>
    </button>
  </div>
</div>

<!-- Profile Overview Card -->
<div class="card">
  <div class="card-header">
    <div class="card-title">Official Student Profile</div>
    <div><?= renderStatusBadge($student['status']) ?></div>
  </div>
  <div class="card-body">
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));gap:1.5rem;">
      <div>
        <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Full Name</div>
        <div style="font-size:1.05rem;font-weight:700;color:var(--color-primary);margin-top:2px;">
          <?= e($student['first_name'] . ' ' . $student['middle_name'] . ' ' . $student['last_name']) ?>
        </div>
      </div>

      <div>
        <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Matriculation No</div>
        <div style="font-size:1.05rem;font-weight:700;color:var(--color-secondary);margin-top:2px;"><?= e($student['matric_no']) ?></div>
      </div>

      <div>
        <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Department</div>
        <div style="font-size:0.95rem;font-weight:600;margin-top:2px;"><?= e($student['dept_name']) ?> (<?= e($student['dept_code']) ?>)</div>
      </div>

      <div>
        <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Programme</div>
        <div style="font-size:0.95rem;font-weight:600;margin-top:2px;"><?= e($student['prog_name']) ?></div>
      </div>

      <div>
        <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Level & Session</div>
        <div style="font-size:0.95rem;font-weight:600;margin-top:2px;"><?= e($student['level_code']) ?> | <?= e($student['session_name']) ?></div>
      </div>

      <div>
        <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Email & Phone</div>
        <div style="font-size:0.92rem;margin-top:2px;"><?= e($student['email']) ?><br><small style="color:var(--text-muted);"><?= e($student['phone']) ?></small></div>
      </div>

      <div>
        <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Gender / Birthdate</div>
        <div style="font-size:0.92rem;margin-top:2px;"><?= e($student['gender']) ?> &bull; <?= formatDate($student['dob']) ?></div>
      </div>

      <div>
        <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Cumulative CGPA</div>
        <div style="font-size:1.3rem;font-weight:800;color:var(--color-primary);margin-top:2px;">
          <?= number_format($cgpaData['cgpa'], 2) ?>
          <span class="badge badge-success" style="font-size:0.75rem;vertical-align:middle;margin-left:5px;"><?= e($cgpaData['classification']) ?></span>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Clearance File Section -->
<div class="card">
  <div class="card-header">
    <div>
      <div class="card-title">Clearance Record Across Institutional Units</div>
      <div class="card-subtitle">Real-time status of graduation/exit clearances</div>
    </div>
    <?php if ($clearanceRequest): ?>
      <div><?= renderStatusBadge($clearanceRequest['overall_status']) ?></div>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <?php if (!$clearanceRequest): ?>
      <p style="color:var(--text-muted);font-style:italic;">No clearance request submitted by this student yet.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Unit Code</th>
              <th>Clearance Unit Name</th>
              <th>Status</th>
              <th>Processed By</th>
              <th>Remarks / Reason</th>
              <th>Date Processed</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($clearanceHistory as $ch): ?>
              <tr>
                <td><strong><?= e($ch['unit_code']) ?></strong></td>
                <td><?= e($ch['unit_name']) ?></td>
                <td><?= renderStatusBadge($ch['status']) ?></td>
                <td><?= e($ch['off_first'] ? $ch['off_first'] . ' ' . $ch['off_last'] : 'Pending Assignment') ?></td>
                <td><?= e($ch['remarks'] ?: '—') ?></td>
                <td><?= formatDate($ch['processed_at'], true) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Academic Results & Course Scores -->
<div class="card">
  <div class="card-header">
    <div>
      <div class="card-title">Academic Courses & Examination Results</div>
      <div class="card-subtitle">Official approved grades and course quality points</div>
    </div>
    <span class="badge badge-info"><?= count($results) ?> Courses Recorded</span>
  </div>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Course Code</th>
          <th>Course Title</th>
          <th>Units</th>
          <th>CA (40)</th>
          <th>Exam (60)</th>
          <th>Total (100)</th>
          <th>Grade</th>
          <th>Grade Point</th>
          <th>Quality Points</th>
          <th>Approval Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($results)): ?>
          <tr><td colspan="10" class="text-center" style="padding:1.5rem;color:var(--text-muted);">No courses or results entered for this student yet.</td></tr>
        <?php else: ?>
          <?php foreach ($results as $res): ?>
            <tr>
              <td><strong><?= e($res['course_code']) ?></strong></td>
              <td><?= e($res['course_title']) ?></td>
              <td><?= (int)$res['course_unit'] ?></td>
              <td><?= number_format($res['ca_score'], 1) ?></td>
              <td><?= number_format($res['exam_score'], 1) ?></td>
              <td><strong><?= number_format($res['total_score'], 1) ?></strong></td>
              <td><span class="badge badge-primary"><?= e($res['grade']) ?></span></td>
              <td><?= number_format($res['grade_point'], 2) ?></td>
              <td><strong><?= number_format($res['quality_points'], 2) ?></strong></td>
              <td><?= $res['is_approved'] ? '<span class="badge badge-success">Approved</span>' : '<span class="badge badge-warning">Pending</span>' ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Edit Student Modal -->
<div class="modal-overlay" id="editStudentModal">
  <div class="modal-dialog modal-lg">
    <div class="modal-header">
      <h3 class="modal-title">Edit Student Information</h3>
      <button type="button" class="modal-close-btn" data-modal-close aria-label="Close">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
      </button>
    </div>
    <form action="<?= APP_URL ?>/actions/student-actions.php?action=edit" method="POST" data-validate>
      <?php csrfField(); ?>
      <input type="hidden" name="student_id" value="<?= $student['id'] ?>">

      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">First Name <span class="required">*</span></label>
            <input type="text" name="first_name" class="form-control" required value="<?= e($student['first_name']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Middle Name</label>
            <input type="text" name="middle_name" class="form-control" value="<?= e($student['middle_name']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Last Name <span class="required">*</span></label>
            <input type="text" name="last_name" class="form-control" required value="<?= e($student['last_name']) ?>">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Email <span class="required">*</span></label>
            <input type="email" name="email" class="form-control" required value="<?= e($student['email']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="tel" name="phone" class="form-control" value="<?= e($student['phone']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Gender</label>
            <select name="gender" class="form-select">
              <option value="Male" <?= $student['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
              <option value="Female" <?= $student['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Department</label>
            <select name="department_id" class="form-select">
              <?php foreach ($departments as $d): ?>
                <option value="<?= $d['id'] ?>" <?= $student['department_id'] == $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Programme</label>
            <select name="programme_id" class="form-select">
              <?php foreach ($programmes as $p): ?>
                <option value="<?= $p['id'] ?>" <?= $student['programme_id'] == $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Academic Level</label>
            <select name="level_id" class="form-select">
              <?php foreach ($levels as $l): ?>
                <option value="<?= $l['id'] ?>" <?= $student['level_id'] == $l['id'] ? 'selected' : '' ?>><?= e($l['level_code']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="active" <?= $student['status'] === 'active' ? 'selected' : '' ?>>Active</option>
              <option value="graduated" <?= $student['status'] === 'graduated' ? 'selected' : '' ?>>Graduated</option>
              <option value="suspended" <?= $student['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
              <option value="withdrawn" <?= $student['status'] === 'withdrawn' ? 'selected' : '' ?>>Withdrawn</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Address</label>
          <textarea name="address" class="form-control" rows="2"><?= e($student['address']) ?></textarea>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
