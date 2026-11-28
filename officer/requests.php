<?php
/**
 * Clearance Officer — Pending Requests Queue
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Clearance Requests';
require_once __DIR__ . '/../includes/header.php';
requireRole('officer');

$db = getDBConnection();
$user = getCurrentUser();
$officer = $user['profile'] ?? [];
$officerId = (int)($officer['id'] ?? 0);
$unitId = (int)($officer['unit_id'] ?? 0);

$search = trim($_GET['search'] ?? '');

// Get pending clearance requests for this unit
$sql = "SELECT ch.id AS ch_id, 
               cr.id AS request_id, cr.submitted_at, cr.overall_status,
               s.matric_no, s.first_name, s.last_name, s.gender, s.phone, s.email,
               d.name AS dept_name, p.name AS prog_name, l.level_code,
               ses.session_name
        FROM clearance_history ch
        JOIN clearance_requests cr ON ch.request_id = cr.id
        JOIN students s ON cr.student_id = s.id
        LEFT JOIN departments d ON s.department_id = d.id
        LEFT JOIN programmes p ON s.programme_id = p.id
        LEFT JOIN academic_levels l ON s.level_id = l.id
        LEFT JOIN academic_sessions ses ON cr.session_id = ses.id
        WHERE ch.unit_id = ? AND ch.status = 'pending'";

$params = [$unitId];
if ($search) {
    $sql .= " AND (s.matric_no LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$sql .= " ORDER BY cr.submitted_at ASC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
  
  </div>
  <button onclick="window.print()" class="btn btn-sm btn-outline no-print">
    <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
    <span>Print</span>
  </button>
</div>

<!-- Search -->
<div class="card" style="margin-bottom:1.5rem;">
  <div class="card-body" style="padding:1rem 1.5rem;">
    <form method="GET" style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap;">
      <div class="form-group" style="flex:1;min-width:280px;margin:0;">
        <label class="form-label" style="margin-bottom:4px;">Search Student</label>
        <div class="input-group">
          <input type="text" name="search" class="form-control" placeholder="Name or matriculation number..." value="<?= e($search) ?>">
          <button type="submit" class="btn btn-primary">Search</button>
        </div>
      </div>
      <?php if ($search): ?>
        <a href="<?= APP_URL ?>/officer/requests.php" class="btn btn-outline" style="align-self:flex-end;">Clear</a>
      <?php endif; ?>
    </form>
  </div>
</div>

<!-- Requests Table -->
<div class="card">
  <div class="card-header">
    <div>
      <div class="card-title">Requests Awaiting Review</div>
      <div class="card-subtitle"><?= count($requests) ?> pending request(s)</div>
    </div>
  </div>
  <?php if (empty($requests)): ?>
    <div class="card-body" style="text-align:center;padding:3rem;">
      <svg viewBox="0 0 24 24" width="64" height="64" fill="none" stroke="var(--color-success)" stroke-width="1.5" style="margin-bottom:1rem;"><polyline points="20 6 9 17 4 12"></polyline></svg>
      <h3 style="font-size:1.1rem;font-weight:700;color:var(--color-success);margin:0 0 0.5rem;">All Clear!</h3>
      <p style="font-size:0.9rem;color:var(--text-light);margin:0;">
        <?= $search ? 'No students match your search.' : 'No pending clearance requests in your queue.' ?>
      </p>
    </div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Matric No</th>
          <th>Full Name</th>
          <th>Department</th>
          <th>Programme</th>
          <th>Level</th>
          <th>Session</th>
          <th>Submitted</th>
          <th class="no-print">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($requests as $i => $r): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><strong style="color:var(--color-primary);font-size:0.85rem;"><?= e($r['matric_no']) ?></strong></td>
          <td><strong><?= e($r['first_name'] . ' ' . $r['last_name']) ?></strong></td>
          <td style="font-size:0.82rem;"><?= e($r['dept_name']) ?></td>
          <td style="font-size:0.82rem;"><?= e($r['prog_name']) ?></td>
          <td style="text-align:center;"><span class="badge badge-primary"><?= e($r['level_code']) ?></span></td>
          <td style="font-size:0.82rem;"><?= e($r['session_name']) ?></td>
          <td style="font-size:0.82rem;"><?= formatDate($r['submitted_at'], true) ?></td>
          <td class="no-print">
            <a href="<?= APP_URL ?>/officer/student-details.php?ch_id=<?= (int)$r['ch_id'] ?>" class="btn btn-primary">
              <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
              <span>Review</span>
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
