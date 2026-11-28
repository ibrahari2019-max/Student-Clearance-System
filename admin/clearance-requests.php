<?php
/**
 * Administrator Clearance Requests Master Tracker
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Institutional Clearance Tracker';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$db = getDBConnection();

$statusFilter = sanitizeInput($_GET['status'] ?? '');
$search = sanitizeInput($_GET['search'] ?? '');

$where = ["1=1"];
$params = [];

if (!empty($statusFilter)) {
    $where[] = "cr.overall_status = ?";
    $params[] = $statusFilter;
}
if (!empty($search)) {
    $where[] = "(s.matric_no LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ?)";
    $term = "%{$search}%";
    $params = array_merge($params, [$term, $term, $term]);
}

$whereSql = implode(" AND ", $where);

$sql = "SELECT cr.*, s.matric_no, s.first_name, s.middle_name, s.last_name, s.phone, d.code AS dept_code, p.name AS prog_name, ses.session_name,
               (SELECT COUNT(*) FROM clearance_history ch WHERE ch.request_id = cr.id AND ch.status = 'approved') AS approved_units,
               (SELECT COUNT(*) FROM clearance_history ch WHERE ch.request_id = cr.id) AS total_units 
        FROM clearance_requests cr 
        JOIN students s ON cr.student_id = s.id 
        LEFT JOIN departments d ON s.department_id = d.id 
        LEFT JOIN programmes p ON s.programme_id = p.id 
        JOIN academic_sessions ses ON cr.session_id = ses.id 
        WHERE {$whereSql} 
        ORDER BY cr.id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Central Clearance Tracker</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Real-time monitoring of institutional clearance workflows across all units</p>
  </div>
  <button type="button" class="btn btn-outline" data-action="print">
    <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
    <span>Print Clearance Roster</span>
  </button>
</div>

<!-- Search & Status Filter -->
<form action="<?= APP_URL ?>/admin/clearance-requests.php" method="GET" class="filter-bar no-print">
  <div class="filter-group">
    <input type="text" name="search" class="form-control" placeholder="Search matric or name..." value="<?= e($search) ?>" style="min-width:220px;">
    
    <select name="status" class="form-select" style="min-width:180px;">
      <option value="">All Statuses</option>
      <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending Review</option>
      <option value="in_progress" <?= $statusFilter === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
      <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
      <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Rejected / Issues</option>
    </select>
  </div>

  <div class="filter-group">
    <button type="submit" class="btn btn-secondary">Filter</button>
    <?php if ($statusFilter || $search): ?>
      <a href="<?= APP_URL ?>/admin/clearance-requests.php" class="btn btn-outline">Reset</a>
    <?php endif; ?>
  </div>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Application #</th>
          <th>Matric Number</th>
          <th>Student Name</th>
          <th>Programme</th>
          <th>Session</th>
          <th>Approved Progress</th>
          <th>Overall Status</th>
          <th>Submitted On</th>
          <th class="no-print" style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($requests)): ?>
          <tr><td colspan="9" class="text-center" style="padding:2rem;color:var(--text-muted);">No clearance requests matching criteria.</td></tr>
        <?php else: ?>
          <?php foreach ($requests as $r): 
            $tot = (int)$r['total_units'];
            $app = (int)$r['approved_units'];
            $pct = ($tot > 0) ? round(($app / $tot) * 100) : 0;
          ?>
            <tr>
              <td><strong>#CR-<?= str_pad($r['id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
              <td>
                <a href="<?= APP_URL ?>/admin/view-student.php?id=<?= $r['student_id'] ?>" style="font-weight:700;">
                  <?= e($r['matric_no']) ?>
                </a>
              </td>
              <td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td>
              <td><span class="badge badge-secondary"><?= e($r['dept_code']) ?></span> <?= e($r['prog_name']) ?></td>
              <td><?= e($r['session_name']) ?></td>
              <td>
                <div style="display:flex;align-items:center;gap:0.5rem;">
                  <div class="stat-progress-track" style="width:75px;height:7px;">
                    <div class="stat-progress-fill fill-green" style="width:<?= $pct ?>%;"></div>
                  </div>
                  <small style="font-weight:700;"><?= $app ?> / <?= $tot ?></small>
                </div>
              </td>
              <td><?= renderStatusBadge($r['overall_status']) ?></td>
              <td><?= formatDate($r['submitted_at']) ?></td>
              <td class="no-print" style="text-align:right;">
                <a href="<?= APP_URL ?>/admin/view-student.php?id=<?= $r['student_id'] ?>" class="btn btn-sm btn-outline-primary">
                  Inspect File
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
