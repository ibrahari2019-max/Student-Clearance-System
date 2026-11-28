<?php
/**
 * Clearance Officer Dashboard
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Clearance Officer Dashboard';
require_once __DIR__ . '/../includes/header.php';
requireRole('officer');

$db = getDBConnection();
$user = getCurrentUser();
$officer = $user['profile'] ?? [];
$officerId = (int)($officer['id'] ?? 0);
$unitId = (int)($officer['unit_id'] ?? 0);

// Stats for this unit
$pendingStmt = $db->prepare("SELECT COUNT(*) FROM clearance_history WHERE unit_id = ? AND status = 'pending'");
$pendingStmt->execute([$unitId]);
$pendingCount = (int)$pendingStmt->fetchColumn();

$approvedStmt = $db->prepare("SELECT COUNT(*) FROM clearance_history WHERE unit_id = ? AND status = 'approved'");
$approvedStmt->execute([$unitId]);
$approvedCount = (int)$approvedStmt->fetchColumn();

$rejectedStmt = $db->prepare("SELECT COUNT(*) FROM clearance_history WHERE unit_id = ? AND status = 'rejected'");
$rejectedStmt->execute([$unitId]);
$rejectedCount = (int)$rejectedStmt->fetchColumn();

$totalStmt = $db->prepare("SELECT COUNT(*) FROM clearance_history WHERE unit_id = ?");
$totalStmt->execute([$unitId]);
$totalCount = (int)$totalStmt->fetchColumn();

// Recent pending requests
$recentPending = $db->prepare("SELECT ch.*, cr.id AS request_id, cr.submitted_at,
                                       s.matric_no, s.first_name, s.last_name, s.phone,
                                       d.name AS dept_name, p.name AS prog_name, l.level_code,
                                       ses.session_name
                                FROM clearance_history ch
                                JOIN clearance_requests cr ON ch.request_id = cr.id
                                JOIN students s ON cr.student_id = s.id
                                LEFT JOIN departments d ON s.department_id = d.id
                                LEFT JOIN programmes p ON s.programme_id = p.id
                                LEFT JOIN academic_levels l ON s.level_id = l.id
                                LEFT JOIN academic_sessions ses ON cr.session_id = ses.id
                                WHERE ch.unit_id = ? AND ch.status = 'pending'
                                ORDER BY cr.submitted_at ASC LIMIT 5");
$recentPending->execute([$unitId]);
$pendingList = $recentPending->fetchAll();

// Recent approvals/rejections
$recentProcessed = $db->prepare("SELECT ch.*, s.matric_no, s.first_name, s.last_name, ses.session_name
                                   FROM clearance_history ch
                                   JOIN clearance_requests cr ON ch.request_id = cr.id
                                   JOIN students s ON cr.student_id = s.id
                                   LEFT JOIN academic_sessions ses ON cr.session_id = ses.id
                                   WHERE ch.unit_id = ? AND ch.status != 'pending'
                                   ORDER BY ch.processed_at DESC LIMIT 5");
$recentProcessed->execute([$unitId]);
$processedList = $recentProcessed->fetchAll();
?>

<!-- Welcome Banner -->
<div class="card" style="background:linear-gradient(135deg,#0A2540 0%,#1E40AF 100%);color:#FFF;border:none;margin-bottom:1.5rem;">
  <div class="card-body" style="padding:1.75rem 2rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1.25rem;">
    <div>
      <div style="font-size:0.8rem;text-transform:uppercase;letter-spacing:0.06em;color:#93C5FD;font-weight:700;">NILEST Clearance Officer Portal</div>
      <h2 style="font-size:1.75rem;font-weight:900;margin:0.25rem 0 0.5rem;color:#FFF;">
        Welcome, <?= e($officer['first_name'] . ' ' . $officer['last_name']) ?>
      </h2>
      <div style="font-size:0.9rem;color:#E2E8F0;">
        <strong><?= e($officer['unit_name']) ?></strong> (<?= e($officer['unit_code']) ?>) &bull;
        <?= e($officer['designation'] ?? 'Clearance Officer') ?>
      </div>
    </div>
    <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
      <?php if ($pendingCount > 0): ?>
        <a href="<?= APP_URL ?>/officer/requests.php" class="btn btn-warning">
          <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
          <span>Process <?= $pendingCount ?> Pending</span>
        </a>
      <?php endif; ?>
      <a href="<?= APP_URL ?>/officer/history.php" class="btn btn-outline" style="color:#FFF;border-color:rgba(255,255,255,0.4);">
        View History
      </a>
    </div>
  </div>
</div>

<!-- Metric Cards -->
<div class="metrics-grid">
  <div class="metric-card card-orange">
    <div class="metric-info">
      <span class="metric-title">Pending Requests</span>
      <span class="metric-value" data-count="<?= $pendingCount ?>" style="color:var(--color-warning);"><?= $pendingCount ?></span>
      <span class="metric-subtitle">Awaiting Your Review</span>
    </div>
    <div class="metric-icon-wrap icon-orange">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
    </div>
  </div>
  <div class="metric-card card-green">
    <div class="metric-info">
      <span class="metric-title">Approved</span>
      <span class="metric-value" data-count="<?= $approvedCount ?>"><?= $approvedCount ?></span>
      <span class="metric-subtitle">Clearances Granted</span>
    </div>
    <div class="metric-icon-wrap icon-green">
      <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
    </div>
  </div>
  <div class="metric-card" style="border-left-color:var(--color-danger);">
    <div class="metric-info">
      <span class="metric-title">Rejected</span>
      <span class="metric-value" data-count="<?= $rejectedCount ?>" style="color:var(--color-danger);"><?= $rejectedCount ?></span>
      <span class="metric-subtitle">Clearances Denied</span>
    </div>
    <div class="metric-icon-wrap" style="background:rgba(239,68,68,0.1);color:var(--color-danger);">
      <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
    </div>
  </div>
  <div class="metric-card card-navy">
    <div class="metric-info">
      <span class="metric-title">Total Processed</span>
      <span class="metric-value" data-count="<?= $totalCount ?>"><?= $totalCount ?></span>
      <span class="metric-subtitle">All Clearance Records</span>
    </div>
    <div class="metric-icon-wrap icon-navy">
      <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
    </div>
  </div>
</div>

<!-- Unit Info Card -->
<div class="card" style="margin-bottom:1.5rem;background:var(--bg-alt);">
  <div class="card-body" style="padding:1rem 1.5rem;display:flex;gap:2rem;flex-wrap:wrap;font-size:0.88rem;align-items:center;">
    <div>
      <span style="color:var(--text-muted);">Assigned Unit:</span>
      <strong style="color:var(--color-primary);font-size:1rem;margin-left:4px;"><?= e($officer['unit_name']) ?></strong>
    </div>
    <div><span style="color:var(--text-muted);">Unit Code:</span> <strong><?= e($officer['unit_code']) ?></strong></div>
    <div><span style="color:var(--text-muted);">Description:</span> <?= e($officer['unit_desc'] ?? 'N/A') ?></div>
    <div class="stat-progress-track" style="flex:1;min-width:200px;height:8px;">
      <?php $processedPct = $totalCount > 0 ? round((($approvedCount + $rejectedCount) / $totalCount) * 100) : 0; ?>
      <div class="stat-progress-fill fill-green" style="width:<?= $processedPct ?>%;"></div>
    </div>
    <span style="font-size:0.8rem;color:var(--text-muted);"><?= $processedPct ?>% processed</span>
  </div>
</div>

<!-- Pending List & Recent Activity -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">

  <!-- Pending Requests -->
  <div class="card">
    <div class="card-header">
      <div>
        <div class="card-title">Pending Clearance Requests</div>
        <div class="card-subtitle">Students awaiting your review</div>
      </div>
      <a href="<?= APP_URL ?>/officer/requests.php" class="btn btn-sm btn-primary">View All (<?= $pendingCount ?>)</a>
    </div>
    <?php if (empty($pendingList)): ?>
      <div class="card-body" style="text-align:center;padding:2rem;color:var(--text-muted);">
        <svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="var(--color-success)" stroke-width="1.5" style="margin-bottom:0.75rem;"><polyline points="20 6 9 17 4 12"></polyline></svg>
        <div style="font-weight:600;color:var(--color-success);">All caught up! No pending requests.</div>
      </div>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Matric No</th><th>Name</th><th>Programme</th><th>Submitted</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($pendingList as $p): ?>
          <tr>
            <td style="font-size:0.82rem;"><strong style="color:var(--color-primary);"><?= e($p['matric_no']) ?></strong></td>
            <td><?= e($p['first_name'] . ' ' . $p['last_name']) ?></td>
            <td style="font-size:0.8rem;"><?= e($p['prog_name']) ?></td>
            <td style="font-size:0.8rem;"><?= formatDate($p['submitted_at']) ?></td>
            <td>
              <a href="<?= APP_URL ?>/officer/student-details.php?ch_id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-primary">Review</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- Recently Processed -->
  <div class="card">
    <div class="card-header">
      <div>
        <div class="card-title">Recently Processed</div>
        <div class="card-subtitle">Your recent decisions</div>
      </div>
      <a href="<?= APP_URL ?>/officer/history.php" class="btn btn-sm btn-outline">View All</a>
    </div>
    <?php if (empty($processedList)): ?>
      <div class="card-body" style="text-align:center;padding:2rem;color:var(--text-muted);">No processed requests yet.</div>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Matric No</th><th>Name</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
          <?php foreach ($processedList as $p): ?>
          <tr>
            <td style="font-size:0.82rem;"><strong style="color:var(--color-primary);"><?= e($p['matric_no']) ?></strong></td>
            <td><?= e($p['first_name'] . ' ' . $p['last_name']) ?></td>
            <td><?= renderStatusBadge($p['status']) ?></td>
            <td style="font-size:0.8rem;"><?= formatDate($p['processed_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
