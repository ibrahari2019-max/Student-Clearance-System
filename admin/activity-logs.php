<?php
/**
 * Administrator Audit & Activity Logs
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'System Audit Trail & Activity Logs';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$db = getDBConnection();

$search = sanitizeInput($_GET['search'] ?? '');
$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(al.action LIKE ? OR al.details LIKE ? OR u.username LIKE ?)";
    $term = "%{$search}%";
    $params = [$term, $term, $term];
}

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

$countStmt = $db->prepare("SELECT COUNT(*) FROM activity_logs al LEFT JOIN users u ON al.user_id = u.id WHERE " . implode(" AND ", $where));
$countStmt->execute($params);
$totalRecords = (int)$countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $perPage);

$sql = "SELECT al.*, u.username, u.role 
        FROM activity_logs al 
        LEFT JOIN users u ON al.user_id = u.id 
        WHERE " . implode(" AND ", $where) . " 
        ORDER BY al.id DESC 
        LIMIT {$perPage} OFFSET {$offset}";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Security Audit Logs</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Immutable record of sensitive operations, authentications, score changes, and approvals</p>
  </div>
</div>

<form action="<?= APP_URL ?>/admin/activity-logs.php" method="GET" class="filter-bar no-print">
  <div class="filter-group">
    <input type="text" name="search" class="form-control" placeholder="Search action, details or user..." value="<?= e($search) ?>" style="min-width:280px;">
  </div>
  <div class="filter-group">
    <button type="submit" class="btn btn-secondary">Search Logs</button>
    <?php if ($search): ?>
      <a href="<?= APP_URL ?>/admin/activity-logs.php" class="btn btn-outline">Clear</a>
    <?php endif; ?>
  </div>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Action Type</th>
          <th>User / Operator</th>
          <th>Operation Details</th>
          <th>IP Address</th>
          <th>Date & Time</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($logs)): ?>
          <tr><td colspan="6" class="text-center" style="padding:2rem;color:var(--text-muted);">No activity logs found.</td></tr>
        <?php else: ?>
          <?php $idx = $offset + 1; foreach ($logs as $log): ?>
            <tr>
              <td><?= $idx++ ?></td>
              <td><code><?= e($log['action']) ?></code></td>
              <td>
                <?php if ($log['username']): ?>
                  <strong><?= e($log['username']) ?></strong>
                  <span class="badge badge-secondary" style="font-size:0.7rem;"><?= e($log['role']) ?></span>
                <?php else: ?>
                  <span style="color:var(--text-muted);">System / Anonymous</span>
                <?php endif; ?>
              </td>
              <td><?= e($log['details']) ?></td>
              <td><small><?= e($log['ip_address']) ?></small></td>
              <td><?= formatDate($log['created_at'], true) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($totalPages > 1): ?>
  <div class="pagination-container no-print">
    <div class="pagination-info">Showing <?= $offset + 1 ?> to <?= min($offset + $perPage, $totalRecords) ?> of <?= $totalRecords ?> logs</div>
    <ul class="pagination">
      <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
        <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">&laquo; Prev</a>
      </li>
      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <li class="page-item <?= $page == $i ? 'active' : '' ?>">
          <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
        </li>
      <?php endfor; ?>
      <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
        <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">Next &raquo;</a>
      </li>
    </ul>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
