<?php
/**
 * Administrator Results Master Records
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Institutional Result Master';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$db = getDBConnection();

$courseFilter = (int)($_GET['course_id'] ?? 0);
$sessionFilter = (int)($_GET['session_id'] ?? 0);
$semesterFilter = (int)($_GET['semester_id'] ?? 0);
$search = sanitizeInput($_GET['search'] ?? '');

$where = ["1=1"];
$params = [];

if ($courseFilter > 0) {
    $where[] = "r.course_id = ?";
    $params[] = $courseFilter;
}
if ($sessionFilter > 0) {
    $where[] = "r.session_id = ?";
    $params[] = $sessionFilter;
}
if ($semesterFilter > 0) {
    $where[] = "r.semester_id = ?";
    $params[] = $semesterFilter;
}
if (!empty($search)) {
    $where[] = "(s.matric_no LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ? OR c.course_code LIKE ?)";
    $term = "%{$search}%";
    $params = array_merge($params, [$term, $term, $term, $term]);
}

$whereSql = implode(" AND ", $where);

$sql = "SELECT r.*, s.matric_no, s.first_name, s.last_name, c.course_code, c.course_title, c.course_unit, ses.session_name, sm.semester_name,
               CONCAT(l.first_name, ' ', l.last_name) AS lecturer_name 
        FROM results r 
        JOIN students s ON r.student_id = s.id 
        JOIN courses c ON r.course_id = c.id 
        JOIN academic_sessions ses ON r.session_id = ses.id 
        JOIN semesters sm ON r.semester_id = sm.id 
        LEFT JOIN lecturers l ON r.lecturer_id = l.id 
        WHERE {$whereSql} 
        ORDER BY ses.id DESC, c.course_code ASC, s.matric_no ASC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll();

$courses = $db->query("SELECT id, course_code, course_title FROM courses ORDER BY course_code ASC")->fetchAll();
$sessions = $db->query("SELECT id, session_name FROM academic_sessions ORDER BY id DESC")->fetchAll();
$semesters = $db->query("SELECT id, semester_name FROM semesters ORDER BY id ASC")->fetchAll();
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Result Master Records</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Central ledger of continuous assessments, examinations, and computed quality points</p>
  </div>
  <button type="button" class="btn btn-outline" data-action="print">
    <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
    <span>Print Result Ledger</span>
  </button>
</div>

<!-- Filter Bar -->
<form action="<?= APP_URL ?>/admin/results.php" method="GET" class="filter-bar no-print">
  <div class="filter-group">
    <input type="text" name="search" class="form-control" placeholder="Search matric or code..." value="<?= e($search) ?>" style="min-width:180px;">

    <select name="course_id" class="form-select" style="min-width:200px;">
      <option value="">All Courses</option>
      <?php foreach ($courses as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $courseFilter == $c['id'] ? 'selected' : '' ?>><?= e($c['course_code']) ?> &mdash; <?= e($c['course_title']) ?></option>
      <?php endforeach; ?>
    </select>

    <select name="session_id" class="form-select" style="width:140px;">
      <option value="">All Sessions</option>
      <?php foreach ($sessions as $s): ?>
        <option value="<?= $s['id'] ?>" <?= $sessionFilter == $s['id'] ? 'selected' : '' ?>><?= e($s['session_name']) ?></option>
      <?php endforeach; ?>
    </select>

    <select name="semester_id" class="form-select" style="width:160px;">
      <option value="">All Semesters</option>
      <?php foreach ($semesters as $sm): ?>
        <option value="<?= $sm['id'] ?>" <?= $semesterFilter == $sm['id'] ? 'selected' : '' ?>><?= e($sm['semester_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="filter-group">
    <button type="submit" class="btn btn-secondary">Filter</button>
    <?php if ($courseFilter || $sessionFilter || $semesterFilter || $search): ?>
      <a href="<?= APP_URL ?>/admin/results.php" class="btn btn-outline">Reset</a>
    <?php endif; ?>
  </div>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Matric No</th>
          <th>Student Name</th>
          <th>Course Code & Title</th>
          <th>Units</th>
          <th>CA</th>
          <th>Exam</th>
          <th>Total</th>
          <th>Grade</th>
          <th>GP</th>
          <th>QP</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($results)): ?>
          <tr><td colspan="12" class="text-center" style="padding:2rem;color:var(--text-muted);">No results found matching query.</td></tr>
        <?php else: ?>
          <?php $i = 1; foreach ($results as $res): ?>
            <tr>
              <td><?= $i++ ?></td>
              <td><strong><?= e($res['matric_no']) ?></strong></td>
              <td><?= e($res['first_name'] . ' ' . $res['last_name']) ?></td>
              <td>
                <strong><?= e($res['course_code']) ?></strong><br>
                <small style="color:var(--text-muted);"><?= e($res['course_title']) ?></small>
              </td>
              <td><span class="badge badge-secondary"><?= (int)$res['course_unit'] ?></span></td>
              <td><?= number_format($res['ca_score'], 1) ?></td>
              <td><?= number_format($res['exam_score'], 1) ?></td>
              <td><strong><?= number_format($res['total_score'], 1) ?></strong></td>
              <td><span class="badge badge-primary"><?= e($res['grade']) ?></span></td>
              <td><?= number_format($res['grade_point'], 2) ?></td>
              <td><strong><?= number_format($res['quality_points'], 2) ?></strong></td>
              <td>
                <?php if ($res['is_approved']): ?>
                  <span class="badge badge-success">Approved</span>
                <?php elseif ($res['is_submitted']): ?>
                  <span class="badge badge-warning">Awaiting Approval</span>
                <?php else: ?>
                  <span class="badge badge-secondary">Draft</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
