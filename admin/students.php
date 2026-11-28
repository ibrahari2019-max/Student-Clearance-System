<?php
/**
 * Administrator Student Management
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Student Records';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$db = getDBConnection();

// Filters & Search Parameters
$search = sanitizeInput($_GET['search'] ?? '');
$deptFilter = (int)($_GET['department_id'] ?? 0);
$progFilter = (int)($_GET['programme_id'] ?? 0);
$levelFilter = (int)($_GET['level_id'] ?? 0);
$sessionFilter = (int)($_GET['session_id'] ?? 0);

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Base query construction
$whereClauses = ["1=1"];
$params = [];

if (!empty($search)) {
    $whereClauses[] = "(s.matric_no LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ? OR s.email LIKE ?)";
    $term = "%{$search}%";
    $params = array_merge($params, [$term, $term, $term, $term]);
}
if ($deptFilter > 0) {
    $whereClauses[] = "s.department_id = ?";
    $params[] = $deptFilter;
}
if ($progFilter > 0) {
    $whereClauses[] = "s.programme_id = ?";
    $params[] = $progFilter;
}
if ($levelFilter > 0) {
    $whereClauses[] = "s.level_id = ?";
    $params[] = $levelFilter;
}
if ($sessionFilter > 0) {
    $whereClauses[] = "s.session_id = ?";
    $params[] = $sessionFilter;
}

$whereSql = implode(" AND ", $whereClauses);

// Count total
$countStmt = $db->prepare("SELECT COUNT(*) FROM students s WHERE {$whereSql}");
$countStmt->execute($params);
$totalRecords = (int)$countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $perPage);

// Fetch paginated students
$sql = "SELECT s.*, d.name AS dept_name, d.code AS dept_code, p.name AS prog_name, l.level_code, a.session_name 
        FROM students s 
        LEFT JOIN departments d ON s.department_id = d.id 
        LEFT JOIN programmes p ON s.programme_id = p.id 
        LEFT JOIN academic_levels l ON s.level_id = l.id 
        LEFT JOIN academic_sessions a ON s.session_id = a.id 
        WHERE {$whereSql} 
        ORDER BY s.id DESC 
        LIMIT {$perPage} OFFSET {$offset}";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Lookups for filters
$departments = $db->query("SELECT id, name, code FROM departments ORDER BY name ASC")->fetchAll();
$programmes = $db->query("SELECT id, name, code FROM programmes ORDER BY name ASC")->fetchAll();
$levels = $db->query("SELECT id, level_code FROM academic_levels ORDER BY rank_order ASC")->fetchAll();
$sessions = $db->query("SELECT id, session_name FROM academic_sessions ORDER BY id DESC")->fetchAll();
?>

<!-- Header Actions Bar -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    
  </div>
  <div class="btn-group">
    <button type="button" class="btn btn-outline" data-action="print">
      <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
      <span>Print Roster</span>
    </button>
    <a href="<?= APP_URL ?>/admin/add-student.php" class="btn btn-primary">
      <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
      <span>Add New Student</span>
    </a>
  </div>
</div>

<!-- Filter and Search Bar -->
<form action="<?= APP_URL ?>/admin/students.php" method="GET" class="filter-bar no-print">
  <div class="filter-group">
    <div style="min-width:220px;">
      <input type="text" name="search" class="form-control" placeholder="Search matric, name or email..." value="<?= e($search) ?>">
    </div>

    <select name="department_id" class="form-select" style="min-width:180px;">
      <option value="">All Departments</option>
      <?php foreach ($departments as $d): ?>
        <option value="<?= $d['id'] ?>" <?= $deptFilter == $d['id'] ? 'selected' : '' ?>><?= e($d['code']) ?> &mdash; <?= e($d['name']) ?></option>
      <?php endforeach; ?>
    </select>

    <select name="level_id" class="form-select" style="width:130px;">
      <option value="">All Levels</option>
      <?php foreach ($levels as $lvl): ?>
        <option value="<?= $lvl['id'] ?>" <?= $levelFilter == $lvl['id'] ? 'selected' : '' ?>><?= e($lvl['level_code']) ?></option>
      <?php endforeach; ?>
    </select>

    <select name="session_id" class="form-select" style="width:140px;">
      <option value="">All Sessions</option>
      <?php foreach ($sessions as $s): ?>
        <option value="<?= $s['id'] ?>" <?= $sessionFilter == $s['id'] ? 'selected' : '' ?>><?= e($s['session_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="filter-group">
    <button type="submit" class="btn btn-secondary">Filter</button>
    <?php if (!empty($search) || $deptFilter || $progFilter || $levelFilter || $sessionFilter): ?>
      <a href="<?= APP_URL ?>/admin/students.php" class="btn btn-outline">Reset</a>
    <?php endif; ?>
  </div>
</form>

<!-- Student Data Table -->
<div class="card">
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Matric Number</th>
          <th>Student Full Name</th>
          <th>Department & Programme</th>
          <th>Level</th>
          <th>Session</th>
          <th>Status</th>
          <th class="no-print" style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($students)): ?>
          <tr>
            <td colspan="8">
              <div class="empty-state">
                <div class="empty-icon">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                </div>
                <div class="empty-title">No student records found</div>
                <div class="empty-desc">Try adjusting your search criteria or register a new student using the button above.</div>
                <a href="<?= APP_URL ?>/admin/add-student.php" class="btn btn-primary btn-sm">Register Student</a>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php $idx = $offset + 1; foreach ($students as $st): ?>
            <tr>
              <td><?= $idx++ ?></td>
              <td>
                <a href="<?= APP_URL ?>/admin/view-student.php?id=<?= $st['id'] ?>" style="font-weight:700;">
                  <?= e($st['matric_no']) ?>
                </a>
              </td>
              <td>
                <strong><?= e($st['first_name'] . ' ' . ($st['middle_name'] ? $st['middle_name'] . ' ' : '') . $st['last_name']) ?></strong><br>
                <small style="color:var(--text-muted);"><?= e($st['email']) ?> | <?= e($st['phone']) ?></small>
              </td>
              <td>
                <span class="badge badge-secondary"><?= e($st['dept_code']) ?></span>
                <small style="display:block;color:var(--text-muted);margin-top:2px;"><?= e($st['prog_name']) ?></small>
              </td>
              <td><span class="badge badge-info"><?= e($st['level_code']) ?></span></td>
              <td><?= e($st['session_name']) ?></td>
              <td><?= renderStatusBadge($st['status']) ?></td>
              <td class="no-print" style="text-align:right;">
                <div class="btn-group">
                  <a href="<?= APP_URL ?>/admin/view-student.php?id=<?= $st['id'] ?>" class="btn btn-sm btn-outline-primary" title="View details">
                    View
                  </a>
                  <form action="<?= APP_URL ?>/actions/student-actions.php?action=delete" method="POST" style="display:inline;" onsubmit="return submitWithConfirm(this, 'Delete student <?= e($st['matric_no']) ?>? All associated courses, results, and clearance records will be permanently removed.');">
                    <?php csrfField(); ?>
                    <input type="hidden" name="student_id" value="<?= $st['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete record">
                      Delete
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Pagination Controls -->
<?php if ($totalPages > 1): ?>
  <div class="pagination-container no-print">
    <div class="pagination-info">
      Showing <strong><?= min($offset + 1, $totalRecords) ?></strong> to <strong><?= min($offset + $perPage, $totalRecords) ?></strong> of <strong><?= $totalRecords ?></strong> students
    </div>
    <ul class="pagination">
      <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
        <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&department_id=<?= $deptFilter ?>&level_id=<?= $levelFilter ?>&session_id=<?= $sessionFilter ?>">&laquo; Prev</a>
      </li>
      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <li class="page-item <?= $page == $i ? 'active' : '' ?>">
          <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&department_id=<?= $deptFilter ?>&level_id=<?= $levelFilter ?>&session_id=<?= $sessionFilter ?>"><?= $i ?></a>
        </li>
      <?php endfor; ?>
      <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
        <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&department_id=<?= $deptFilter ?>&level_id=<?= $levelFilter ?>&session_id=<?= $sessionFilter ?>">Next &raquo;</a>
      </li>
    </ul>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
