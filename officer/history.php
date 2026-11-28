<?php
/**
 * Clearance Officer — Processed Requests History
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Clearance Processing History';
require_once __DIR__ . '/../includes/header.php';
requireRole('officer');

$db = getDBConnection();
$user = getCurrentUser();
$officer = $user['profile'] ?? [];
$officerId = (int)($officer['id'] ?? 0);
$unitId = (int)($officer['unit_id'] ?? 0);

$search = trim($_GET['search'] ?? '');
$filterStatus = $_GET['status'] ?? '';

$sql = "SELECT ch.id AS ch_id, ch.status, ch.processed_at, ch.remarks,
               cr.id AS request_id, cr.submitted_at, cr.overall_status,
               s.matric_no, s.first_name, s.last_name,
               d.name AS dept_name, p.name AS prog_name, l.level_code,
               ses.session_name,
               co.first_name AS off_first, co.last_name AS off_last
        FROM clearance_history ch
        JOIN clearance_requests cr ON ch.request_id = cr.id
        JOIN students s ON cr.student_id = s.id
        LEFT JOIN departments d ON s.department_id = d.id
        LEFT JOIN programmes p ON s.programme_id = p.id
        LEFT JOIN academic_levels l ON s.level_id = l.id
        LEFT JOIN academic_sessions ses ON cr.session_id = ses.id
        LEFT JOIN clearance_officers co ON ch.officer_id = co.id
        WHERE ch.unit_id = ? AND ch.status != 'pending'";

$params = [$unitId];
if ($search) {
    $sql .= " AND (s.matric_no LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ?)";
    $like = "%$search%";
    $params[] = $like; $params[] = $like; $params[] = $like;
}
if ($filterStatus) {
    $sql .= " AND ch.status = ?";
    $params[] = $filterStatus;
}
$sql .= " ORDER BY ch.processed_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$history = $stmt->fetchAll();

$approvedCount = count(array_filter($history, fn($h) => $h['status'] === 'approved'));
$rejectedCount = count(array_filter($history, fn($h) => $h['status'] === 'rejected'));
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">
      <?= e($officer['unit_name']) ?>
    </h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Previously processed clearance decisions for your unit</p>
  </div>
  <button onclick="window.print()" class="btn btn-sm btn-outline no-print">
    <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
    <span>Print Report</span>
  </button>
</div>

<!-- Stats -->
<div class="metrics-grid" style="margin-bottom:1.5rem;">
  <div class="metric-card card-navy">
    <div class="metric-info">
      <span class="metric-title">Total Processed</span>
      <span class="metric-value" data-count="<?= count($history) ?>"><?= count($history) ?></span>
      <span class="metric-subtitle">Historical Records</span>
    </div>
    <div class="metric-icon-wrap icon-navy"><svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg></div>
  </div>
  <div class="metric-card card-green">
    <div class="metric-info">
      <span class="metric-title">Approved</span>
      <span class="metric-value" data-count="<?= $approvedCount ?>"><?= $approvedCount ?></span>
      <span class="metric-subtitle">Clearances Granted</span>
    </div>
    <div class="metric-icon-wrap icon-green"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg></div>
  </div>
  <div class="metric-card" style="border-left-color:var(--color-danger);">
    <div class="metric-info">
      <span class="metric-title">Rejected</span>
      <span class="metric-value" data-count="<?= $rejectedCount ?>" style="color:var(--color-danger);"><?= $rejectedCount ?></span>
      <span class="metric-subtitle">Clearances Denied</span>
    </div>
    <div class="metric-icon-wrap" style="background:rgba(239,68,68,0.1);color:var(--color-danger);"><svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></div>
  </div>
  <div class="metric-card card-blue">
    <div class="metric-info">
      <span class="metric-title">Approval Rate</span>
      <span class="metric-value"><?= count($history) > 0 ? round(($approvedCount / count($history)) * 100) : 0 ?>%</span>
      <span class="metric-subtitle">Clearance Rate</span>
    </div>
    <div class="metric-icon-wrap icon-blue"><svg viewBox="0 0 24 24"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline><polyline points="17 6 23 6 23 12"></polyline></svg></div>
  </div>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:1.5rem;">
  <div class="card-body" style="padding:1rem 1.5rem;">
    <form method="GET" style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap;">
      <div class="form-group" style="flex:2;min-width:220px;margin:0;">
        <label class="form-label" style="margin-bottom:4px;">Search</label>
        <input type="text" name="search" class="form-control" placeholder="Name or matric number..." value="<?= e($search) ?>">
      </div>
      <div class="form-group" style="min-width:160px;margin:0;">
        <label class="form-label" style="margin-bottom:4px;">Status Filter</label>
        <select name="status" class="form-control">
          <option value="">All Statuses</option>
          <option value="approved" <?= $filterStatus === 'approved' ? 'selected' : '' ?>>Approved</option>
          <option value="rejected" <?= $filterStatus === 'rejected' ? 'selected' : '' ?>>Rejected</option>
        </select>
      </div>
      <div style="display:flex;gap:0.5rem;align-self:flex-end;">
        <button type="submit" class="btn btn-primary">Filter</button>
        <?php if ($search || $filterStatus): ?>
          <a href="<?= APP_URL ?>/officer/history.php" class="btn btn-outline">Clear</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<!-- History Table -->
<div class="card">
  <div class="card-header">
    <div>
      <div class="card-title">Processing Records</div>
      <div class="card-subtitle"><?= count($history) ?> record(s) found</div>
    </div>
  </div>
  <?php if (empty($history)): ?>
    <div class="card-body" style="text-align:center;padding:3rem;">
      <svg viewBox="0 0 24 24" width="64" height="64" fill="none" stroke="var(--text-light)" stroke-width="1.5" style="margin-bottom:1rem;"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
      <h3 style="font-size:1.1rem;font-weight:700;color:var(--text-muted);margin:0 0 0.5rem;">No Records Found</h3>
      <p style="font-size:0.9rem;color:var(--text-light);margin:0;">No processed clearance records match your criteria.</p>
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
          <th>Level</th>
          <th>Session</th>
          <th>Submitted</th>
          <th>Decision</th>
          <th>Processed On</th>
          <th>Remarks</th>
          <th class="no-print">Details</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($history as $i => $h): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><strong style="color:var(--color-primary);font-size:0.85rem;"><?= e($h['matric_no']) ?></strong></td>
          <td><strong><?= e($h['first_name'] . ' ' . $h['last_name']) ?></strong></td>
          <td style="font-size:0.82rem;"><?= e($h['prog_name']) ?></td>
          <td style="text-align:center;"><span class="badge badge-primary"><?= e($h['level_code']) ?></span></td>
          <td style="font-size:0.82rem;"><?= e($h['session_name']) ?></td>
          <td style="font-size:0.82rem;"><?= formatDate($h['submitted_at']) ?></td>
          <td><?= renderStatusBadge($h['status']) ?></td>
          <td style="font-size:0.82rem;"><?= formatDate($h['processed_at'], true) ?></td>
          <td style="font-size:0.82rem;max-width:200px;">
            <?php if (!empty($h['remarks'])): ?>
              <div style="padding:4px 8px;border-radius:4px;background:<?= $h['status'] === 'rejected' ? 'var(--color-danger-bg)' : 'var(--bg-alt)' ?>;color:<?= $h['status'] === 'rejected' ? 'var(--color-danger)' : 'var(--text-main)' ?>;font-size:0.8rem;">
                <?= e($h['remarks']) ?>
              </div>
            <?php else: ?>
              <span style="color:var(--text-light);">—</span>
            <?php endif; ?>
          </td>
          <td class="no-print">
            <a href="<?= APP_URL ?>/officer/student-details.php?ch_id=<?= (int)$h['ch_id'] ?>" class="btn btn-sm btn-outline" title="View Details">
              <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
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
