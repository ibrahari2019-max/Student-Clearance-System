<?php
/**
 * Lecturer — My Assigned Courses
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'My Assigned Courses';
require_once __DIR__ . '/../includes/header.php';
requireRole('lecturer');

$db = getDBConnection();
$user = getCurrentUser();
$lecturer = $user['profile'] ?? [];
$lecturerId = (int)($lecturer['id'] ?? 0);

// Get all assigned courses
$stmt = $db->prepare("SELECT lc.*, c.course_code, c.course_title, c.course_unit, c.description AS course_desc,
                             d.name AS dept_name, sem.semester_name, ses.session_name,
                             (SELECT COUNT(*) FROM course_registrations cr WHERE cr.course_id = c.id) AS enrolled_count,
                             (SELECT COUNT(DISTINCT r.student_id) FROM results r WHERE r.course_id = c.id AND r.lecturer_id = ?) AS scored_count
                      FROM lecturer_courses lc
                      JOIN courses c ON lc.course_id = c.id
                      LEFT JOIN departments d ON c.department_id = d.id
                      LEFT JOIN semesters sem ON c.semester_id = sem.id
                      LEFT JOIN academic_sessions ses ON lc.session_id = ses.id
                      WHERE lc.lecturer_id = ?
                      ORDER BY ses.session_name DESC, sem.id ASC, c.course_code ASC");
$stmt->execute([$lecturerId, $lecturerId]);
$courses = $stmt->fetchAll();
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">My Assigned Courses</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">
      Courses assigned to <strong><?= e($lecturer['first_name'] . ' ' . $lecturer['last_name']) ?></strong> &bull; Staff ID: <strong><?= e($lecturer['staff_id']) ?></strong>
    </p>
  </div>
  <a href="<?= APP_URL ?>/lecturer/enter-results.php" class="btn btn-primary">
    <svg viewBox="0 0 24 24"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
    <span>Enter Results</span>
  </a>
</div>

<!-- Summary Stats -->
<div class="metrics-grid" style="margin-bottom:1.5rem;">
  <div class="metric-card card-navy">
    <div class="metric-info">
      <span class="metric-title">Total Courses</span>
      <span class="metric-value" data-count="<?= count($courses) ?>"><?= count($courses) ?></span>
      <span class="metric-subtitle">Course Assignments</span>
    </div>
    <div class="metric-icon-wrap icon-navy">
      <svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
    </div>
  </div>
  <div class="metric-card card-blue">
    <div class="metric-info">
      <span class="metric-title">Total Units</span>
      <span class="metric-value" data-count="<?= array_sum(array_column($courses, 'course_unit')) ?>"><?= array_sum(array_column($courses, 'course_unit')) ?></span>
      <span class="metric-subtitle">Credit Hours</span>
    </div>
    <div class="metric-icon-wrap icon-blue">
      <svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
    </div>
  </div>
  <div class="metric-card card-green">
    <div class="metric-info">
      <span class="metric-title">Total Enrolled</span>
      <span class="metric-value" data-count="<?= array_sum(array_column($courses, 'enrolled_count')) ?>"><?= array_sum(array_column($courses, 'enrolled_count')) ?></span>
      <span class="metric-subtitle">Student Enrollments</span>
    </div>
    <div class="metric-icon-wrap icon-green">
      <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
    </div>
  </div>
  <div class="metric-card card-orange">
    <div class="metric-info">
      <span class="metric-title">Scored Students</span>
      <span class="metric-value" data-count="<?= array_sum(array_column($courses, 'scored_count')) ?>"><?= array_sum(array_column($courses, 'scored_count')) ?></span>
      <span class="metric-subtitle">Results Entered</span>
    </div>
    <div class="metric-icon-wrap icon-orange">
      <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
    </div>
  </div>
</div>

<!-- Courses Table -->
<div class="card">
  <div class="card-header">
    <div class="card-title">Course List</div>
  </div>
  <?php if (empty($courses)): ?>
    <div class="card-body" style="text-align:center;padding:3rem;">
      <svg viewBox="0 0 24 24" width="64" height="64" fill="none" stroke="var(--text-light)" stroke-width="1.5" style="margin-bottom:1rem;"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
      <h3 style="font-size:1.1rem;font-weight:700;color:var(--text-muted);margin:0 0 0.5rem;">No Courses Assigned Yet</h3>
      <p style="font-size:0.9rem;color:var(--text-light);margin:0;">Contact the administrator to have courses assigned to your account.</p>
    </div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Course Code</th>
          <th>Course Title</th>
          <th>Units</th>
          <th>Department</th>
          <th>Semester</th>
          <th>Session</th>
          <th>Enrolled</th>
          <th>Scored</th>
          <th>Progress</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($courses as $i => $c): 
          $pct = $c['enrolled_count'] > 0 ? round(($c['scored_count'] / $c['enrolled_count']) * 100) : 0;
        ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><strong style="color:var(--color-primary);"><?= e($c['course_code']) ?></strong></td>
          <td><?= e($c['course_title']) ?><?php if ($c['course_desc']): ?><br><small style="color:var(--text-muted);font-size:0.78rem;"><?= e(substr($c['course_desc'], 0, 60)) ?>...</small><?php endif; ?></td>
          <td style="text-align:center;font-weight:700;"><?= (int)$c['course_unit'] ?></td>
          <td><?= e($c['dept_name'] ?? '—') ?></td>
          <td><?= e($c['semester_name'] ?? '—') ?></td>
          <td><?= e($c['session_name'] ?? '—') ?></td>
          <td style="text-align:center;"><span class="badge badge-primary"><?= (int)$c['enrolled_count'] ?></span></td>
          <td style="text-align:center;"><span class="badge badge-<?= $c['scored_count'] >= $c['enrolled_count'] && $c['enrolled_count'] > 0 ? 'success' : 'warning' ?>"><?= (int)$c['scored_count'] ?></span></td>
          <td style="min-width:120px;">
            <div style="font-size:0.75rem;color:var(--text-muted);margin-bottom:3px;"><?= $pct ?>%</div>
            <div class="stat-progress-track" style="height:6px;">
              <div class="stat-progress-fill fill-<?= $pct >= 100 ? 'green' : ($pct > 0 ? 'blue' : 'grey') ?>" style="width:<?= $pct ?>%;"></div>
            </div>
          </td>
          <td>
            <div style="display:flex;gap:0.4rem;">
              <a href="<?= APP_URL ?>/lecturer/enter-results.php?course_id=<?= (int)$c['course_id'] ?>" class="btn btn-sm btn-primary" title="Enter Results">
                <svg viewBox="0 0 24 24"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
              </a>
              <a href="<?= APP_URL ?>/lecturer/students.php?course_id=<?= (int)$c['course_id'] ?>" class="btn btn-sm btn-outline" title="View Students">
                <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
              </a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
