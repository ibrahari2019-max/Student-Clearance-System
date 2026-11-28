<?php
/**
 * Lecturer — View Students in Courses
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Students in My Courses';
require_once __DIR__ . '/../includes/header.php';
requireRole('lecturer');

$db = getDBConnection();
$user = getCurrentUser();
$lecturer = $user['profile'] ?? [];
$lecturerId = (int)($lecturer['id'] ?? 0);

// Filter by course if specified
$filterCourseId = (int)($_GET['course_id'] ?? 0);

// Get this lecturer's courses for filter dropdown
$myCourses = $db->prepare("SELECT lc.course_id, c.course_code, c.course_title
                            FROM lecturer_courses lc
                            JOIN courses c ON lc.course_id = c.id
                            WHERE lc.lecturer_id = ?
                            ORDER BY c.course_code");
$myCourses->execute([$lecturerId]);
$courseList = $myCourses->fetchAll();

// Validate filter course belongs to this lecturer
if ($filterCourseId) {
    $valid = array_filter($courseList, fn($c) => (int)$c['course_id'] === $filterCourseId);
    if (empty($valid)) $filterCourseId = 0;
}

// Build student query
$sql = "SELECT cr.student_id, s.matric_no, s.first_name, s.last_name, s.gender, s.phone, s.email,
               d.name AS dept_name, p.name AS prog_name, l.level_code,
               c.course_code, c.course_title, c.course_unit, c.id AS course_id,
               r.ca_score, r.exam_score, r.total_score, r.grade, r.is_approved
        FROM course_registrations cr
        JOIN students s ON cr.student_id = s.id
        LEFT JOIN departments d ON s.department_id = d.id
        LEFT JOIN programmes p ON s.programme_id = p.id
        LEFT JOIN academic_levels l ON s.level_id = l.id
        JOIN courses c ON cr.course_id = c.id
        JOIN lecturer_courses lc ON lc.course_id = c.id AND lc.lecturer_id = :lid
        LEFT JOIN results r ON r.student_id = s.id AND r.course_id = c.id AND r.lecturer_id = :lid2
        WHERE 1=1";

$params = ['lid' => $lecturerId, 'lid2' => $lecturerId];
if ($filterCourseId) {
    $sql .= " AND c.id = :cid";
    $params['cid'] = $filterCourseId;
}
$sql .= " ORDER BY c.course_code, s.last_name";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Search filter
$search = trim($_GET['search'] ?? '');
if ($search) {
    $students = array_filter($students, fn($s) => 
        stripos($s['matric_no'], $search) !== false ||
        stripos($s['first_name'] . ' ' . $s['last_name'], $search) !== false
    );
}
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Students in My Courses</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">View students registered in your assigned courses</p>
  </div>
  <?php if ($filterCourseId): ?>
    <a href="<?= APP_URL ?>/lecturer/enter-results.php?course_id=<?= $filterCourseId ?>" class="btn btn-primary">
      <svg viewBox="0 0 24 24"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
      <span>Enter Results for This Course</span>
    </a>
  <?php endif; ?>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:1.5rem;">
  <div class="card-body" style="padding:1rem 1.5rem;">
    <form method="GET" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;">
      <div class="form-group" style="flex:1;min-width:200px;margin:0;">
        <label class="form-label" style="margin-bottom:4px;">Filter by Course</label>
        <select name="course_id" class="form-control" onchange="this.form.submit()">
          <option value="">All My Courses</option>
          <?php foreach ($courseList as $cl): ?>
            <option value="<?= (int)$cl['course_id'] ?>" <?= $filterCourseId === (int)$cl['course_id'] ? 'selected' : '' ?>>
              <?= e($cl['course_code'] . ' — ' . $cl['course_title']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" style="flex:2;min-width:220px;margin:0;">
        <label class="form-label" style="margin-bottom:4px;">Search Student</label>
        <div class="input-group">
          <input type="text" name="search" class="form-control" placeholder="Name or matric number..." value="<?= e($search) ?>">
          <button type="submit" class="btn btn-primary">Search</button>
        </div>
      </div>
      <?php if ($search || $filterCourseId): ?>
        <a href="<?= APP_URL ?>/lecturer/students.php" class="btn btn-outline" style="align-self:flex-end;">Clear</a>
      <?php endif; ?>
    </form>
  </div>
</div>

<!-- Students Table -->
<div class="card">
  <div class="card-header">
    <div>
      <div class="card-title">Student List</div>
      <div class="card-subtitle"><?= count($students) ?> student(s) found</div>
    </div>
    <button onclick="window.print()" class="btn btn-sm btn-outline no-print">
      <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
      <span>Print</span>
    </button>
  </div>
  <?php if (empty($students)): ?>
    <div class="card-body" style="text-align:center;padding:3rem;">
      <svg viewBox="0 0 24 24" width="48" height="48" fill="none" stroke="var(--text-light)" stroke-width="1.5" style="margin-bottom:1rem;"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
      <p style="color:var(--text-muted);">No students found matching your filter criteria.</p>
    </div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Matric No</th>
          <th>Full Name</th>
          <th>Programme</th>
          <th>Course Code</th>
          <th>Course Title</th>
          <th>CA</th>
          <th>Exam</th>
          <th>Total</th>
          <th>Grade</th>
          <th>Status</th>
          <th class="no-print">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($students as $i => $s): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><strong style="color:var(--color-primary);font-size:0.85rem;"><?= e($s['matric_no']) ?></strong></td>
          <td><strong><?= e($s['first_name'] . ' ' . $s['last_name']) ?></strong></td>
          <td style="font-size:0.82rem;"><?= e($s['prog_name']) ?></td>
          <td><span class="badge badge-primary"><?= e($s['course_code']) ?></span></td>
          <td style="font-size:0.82rem;"><?= e($s['course_title']) ?></td>
          <?php if ($s['grade']): ?>
            <td style="text-align:center;"><?= number_format($s['ca_score'], 1) ?></td>
            <td style="text-align:center;"><?= number_format($s['exam_score'], 1) ?></td>
            <td style="text-align:center;font-weight:700;"><?= number_format($s['total_score'], 1) ?></td>
            <td style="text-align:center;"><span class="badge <?= $s['grade'] === 'F' ? 'badge-danger' : 'badge-primary' ?>"><?= e($s['grade']) ?></span></td>
            <td><?= $s['is_approved'] ? renderStatusBadge('approved') : renderStatusBadge('pending') ?></td>
          <?php else: ?>
            <td colspan="4" style="text-align:center;color:var(--text-light);font-style:italic;">Not yet entered</td>
            <td><?= renderStatusBadge('pending') ?></td>
          <?php endif; ?>
          <td class="no-print">
            <a href="<?= APP_URL ?>/lecturer/enter-results.php?course_id=<?= (int)$s['course_id'] ?>" class="btn btn-sm btn-primary" title="Enter/Edit Scores">
              <svg viewBox="0 0 24 24"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
