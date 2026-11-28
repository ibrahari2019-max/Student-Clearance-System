<?php
/**
 * Administrator Reports & Institutional Analytics
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Institutional Reports & Analytics';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$db = getDBConnection();

$reportType = sanitizeInput($_GET['type'] ?? 'clearance');
$deptId = (int)($_GET['department_id'] ?? 0);
$progId = (int)($_GET['programme_id'] ?? 0);
$sessionId = (int)($_GET['session_id'] ?? 0);

$departments = $db->query("SELECT id, name, code FROM departments ORDER BY name ASC")->fetchAll();
$programmes = $db->query("SELECT id, name, code FROM programmes ORDER BY name ASC")->fetchAll();
$sessions = $db->query("SELECT id, session_name FROM academic_sessions ORDER BY id DESC")->fetchAll();

$reportRows = [];

if ($reportType === 'clearance') {
    $where = ["1=1"];
    $params = [];
    if ($deptId > 0) { $where[] = "s.department_id = ?"; $params[] = $deptId; }
    if ($progId > 0) { $where[] = "s.programme_id = ?"; $params[] = $progId; }
    if ($sessionId > 0) { $where[] = "cr.session_id = ?"; $params[] = $sessionId; }

    $sql = "SELECT cr.*, s.matric_no, s.first_name, s.last_name, d.code AS dept_code, p.name AS prog_name, ses.session_name,
                   (SELECT COUNT(*) FROM clearance_history ch WHERE ch.request_id = cr.id AND ch.status = 'approved') AS approved_units,
                   (SELECT COUNT(*) FROM clearance_history ch WHERE ch.request_id = cr.id) AS total_units 
            FROM clearance_requests cr 
            JOIN students s ON cr.student_id = s.id 
            LEFT JOIN departments d ON s.department_id = d.id 
            LEFT JOIN programmes p ON s.programme_id = p.id 
            JOIN academic_sessions ses ON cr.session_id = ses.id 
            WHERE " . implode(" AND ", $where) . " 
            ORDER BY cr.overall_status ASC, s.matric_no ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $reportRows = $stmt->fetchAll();

} elseif ($reportType === 'results') {
    $where = ["1=1"];
    $params = [];
    if ($deptId > 0) { $where[] = "s.department_id = ?"; $params[] = $deptId; }
    if ($progId > 0) { $where[] = "s.programme_id = ?"; $params[] = $progId; }

    // Fetch students list
    $sql = "SELECT s.id, s.matric_no, s.first_name, s.last_name, d.code AS dept_code, p.name AS prog_name, l.level_code 
            FROM students s 
            LEFT JOIN departments d ON s.department_id = d.id 
            LEFT JOIN programmes p ON s.programme_id = p.id 
            LEFT JOIN academic_levels l ON s.level_id = l.id 
            WHERE " . implode(" AND ", $where) . " 
            ORDER BY s.matric_no ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $stdRows = $stmt->fetchAll();

    foreach ($stdRows as $st) {
        $cgpaData = computeStudentCGPA((int)$st['id']);
        $reportRows[] = array_merge($st, $cgpaData);
    }
}
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Official Institutional Reports</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Generate certified result statistics, student GPA ledgers, and graduation clearance registers</p>
  </div>
  <button type="button" class="btn btn-outline" data-action="print">
    <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
    <span>Print Report Document</span>
  </button>
</div>

<!-- Report Filter Form -->
<form action="<?= APP_URL ?>/admin/reports.php" method="GET" class="filter-bar no-print">
  <div class="filter-group">
    <select name="type" class="form-select" style="min-width:180px;">
      <option value="clearance" <?= $reportType === 'clearance' ? 'selected' : '' ?>>Clearance Register Report</option>
      <option value="results" <?= $reportType === 'results' ? 'selected' : '' ?>>Student CGPA Performance Report</option>
    </select>

    <select name="department_id" class="form-select" style="min-width:180px;">
      <option value="">All Departments</option>
      <?php foreach ($departments as $d): ?>
        <option value="<?= $d['id'] ?>" <?= $deptId == $d['id'] ? 'selected' : '' ?>><?= e($d['code']) ?> &mdash; <?= e($d['name']) ?></option>
      <?php endforeach; ?>
    </select>

    <select name="programme_id" class="form-select" style="min-width:180px;">
      <option value="">All Programmes</option>
      <?php foreach ($programmes as $p): ?>
        <option value="<?= $p['id'] ?>" <?= $progId == $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
      <?php endforeach; ?>
    </select>

    <select name="session_id" class="form-select" style="width:140px;">
      <option value="">All Sessions</option>
      <?php foreach ($sessions as $s): ?>
        <option value="<?= $s['id'] ?>" <?= $sessionId == $s['id'] ? 'selected' : '' ?>><?= e($s['session_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="filter-group">
    <button type="submit" class="btn btn-secondary">Generate Report</button>
  </div>
</form>

<!-- Printable Report Output -->
<div class="card print-document-sheet">
  <div style="text-align:center;padding:1.5rem 1rem;border-bottom:2px solid var(--border-color);margin-bottom:1.5rem;">
    <img src="<?= APP_URL ?>/assets/images/logo.svg" alt="NILEST Logo" style="width:64px;height:64px;margin-bottom:0.5rem;">
    <h3 style="font-size:1.3rem;font-weight:900;color:var(--color-primary);text-transform:uppercase;margin:0;">
      Nigerian Institute of Leather and Science Technology
    </h3>
    <div style="font-size:0.85rem;color:var(--text-muted);font-weight:600;">P.M.B. 1052, Zaria, Kaduna State, Nigeria</div>
    <div style="font-size:1.05rem;font-weight:800;color:var(--color-secondary);margin-top:0.75rem;text-transform:uppercase;letter-spacing:0.04em;">
      <?= ($reportType === 'clearance') ? 'OFFICIAL STUDENT CLEARANCE STATUS REPORT' : 'OFFICIAL ACADEMIC CGPA LEDGER' ?>
    </div>
    <small style="color:var(--text-light);">Generated on <?= date('F d, Y \a\t h:i A') ?></small>
  </div>

  <div class="table-responsive">
    <table class="table table-striped">
      <?php if ($reportType === 'clearance'): ?>
        <thead>
          <tr>
            <th>#</th>
            <th>Matric Number</th>
            <th>Student Name</th>
            <th>Programme</th>
            <th>Session</th>
            <th>Units Cleared</th>
            <th>Overall Status</th>
            <th>Submission Date</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($reportRows)): ?>
            <tr><td colspan="8" class="text-center" style="padding:2rem;">No clearance records for the selected filters.</td></tr>
          <?php else: ?>
            <?php $i = 1; foreach ($reportRows as $row): ?>
              <tr>
                <td><?= $i++ ?></td>
                <td><strong><?= e($row['matric_no']) ?></strong></td>
                <td><?= e($row['first_name'] . ' ' . $row['last_name']) ?></td>
                <td><?= e($row['prog_name']) ?></td>
                <td><?= e($row['session_name']) ?></td>
                <td><strong><?= (int)$row['approved_units'] ?> / <?= (int)$row['total_units'] ?></strong></td>
                <td><?= renderStatusBadge($row['overall_status']) ?></td>
                <td><?= formatDate($row['submitted_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      <?php else: ?>
        <thead>
          <tr>
            <th>#</th>
            <th>Matric Number</th>
            <th>Student Name</th>
            <th>Programme</th>
            <th>Level</th>
            <th>Total Units</th>
            <th>Quality Points</th>
            <th>CGPA</th>
            <th>Classification</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($reportRows)): ?>
            <tr><td colspan="9" class="text-center" style="padding:2rem;">No student academic records found.</td></tr>
          <?php else: ?>
            <?php $i = 1; foreach ($reportRows as $row): ?>
              <tr>
                <td><?= $i++ ?></td>
                <td><strong><?= e($row['matric_no']) ?></strong></td>
                <td><?= e($row['first_name'] . ' ' . $row['last_name']) ?></td>
                <td><?= e($row['prog_name']) ?></td>
                <td><?= e($row['level_code']) ?></td>
                <td><?= (int)$row['total_units'] ?></td>
                <td><?= number_format($row['total_qp'], 2) ?></td>
                <td><strong style="color:var(--color-primary);"><?= number_format($row['cgpa'], 2) ?></strong></td>
                <td><span class="badge badge-success"><?= e($row['classification']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      <?php endif; ?>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
