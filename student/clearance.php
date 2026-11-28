<?php
/**
 * Student Clearance Application & Tracker
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Clearance Application & Tracker';
require_once __DIR__ . '/../includes/header.php';
requireRole('student');

$db = getDBConnection();
$user = getCurrentUser();
$student = $user['profile'] ?? [];
$studentId = (int)($student['id'] ?? 0);

// Check if open request exists
$stmt = $db->prepare("SELECT cr.*, ses.session_name 
                      FROM clearance_requests cr 
                      JOIN academic_sessions ses ON cr.session_id = ses.id 
                      WHERE cr.student_id = ? 
                      ORDER BY cr.id DESC LIMIT 1");
$stmt->execute([$studentId]);
$clearanceRequest = $stmt->fetch();

$allUnits = $db->query("SELECT * FROM clearance_units WHERE is_active = 1 ORDER BY display_order ASC")->fetchAll();

$clearanceHistory = [];
$approvedCount = 0;
$rejectedCount = 0;
$pendingCount = 0;

if ($clearanceRequest) {
    $hStmt = $db->prepare("SELECT ch.*, cu.unit_name, cu.unit_code, cu.description, cu.requirement_details,
                                  co.first_name AS off_first, co.last_name AS off_last, co.designation 
                           FROM clearance_history ch 
                           JOIN clearance_units cu ON ch.unit_id = cu.id 
                           LEFT JOIN clearance_officers co ON ch.officer_id = co.id 
                           WHERE ch.request_id = ? 
                           ORDER BY cu.display_order ASC");
    $hStmt->execute([$clearanceRequest['id']]);
    $clearanceHistory = $hStmt->fetchAll();

    foreach ($clearanceHistory as $ch) {
        if ($ch['status'] === 'approved') $approvedCount++;
        elseif ($ch['status'] === 'rejected') $rejectedCount++;
        else $pendingCount++;
    }
}
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Graduation & Exit Clearance Portal</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Institutional sign-off across all mandatory academic and administrative divisions</p>
  </div>
  <?php if ($clearanceRequest && $clearanceRequest['overall_status'] === 'completed'): ?>
    <a href="<?= APP_URL ?>/student/clearance-history.php" class="btn btn-success">
      <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
      <span>Print Certified Clearance Certificate</span>
    </a>
  <?php endif; ?>
</div>

<?php if (!$clearanceRequest): ?>
  <!-- Application Not Yet Submitted -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">Initiate Your Institutional Clearance</div>
      <span class="badge badge-warning">Action Required</span>
    </div>
    <div class="card-body">
      <p style="font-size:0.95rem;color:var(--text-muted);margin-bottom:1.5rem;line-height:1.6;">
        Submitting this request will automatically dispatch your clearance file to all <strong><?= count($allUnits) ?></strong> institutional clearance units listed below. Each assigned clearance officer will review your records, dues, and returns.
      </p>

      <div style="margin-bottom:2rem;">
        <h4 style="font-size:0.95rem;color:var(--color-primary);margin-bottom:1rem;font-weight:700;">Required Clearance Units & Specifics:</h4>
        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(260px, 1fr));gap:1rem;">
          <?php foreach ($allUnits as $u): ?>
            <div style="background:var(--bg-alt);border:1px solid var(--border-color);border-radius:var(--border-radius-sm);padding:1rem;">
              <div style="display:flex;align-items:center;gap:0.5rem;margin-bottom:0.35rem;">
                <span class="badge badge-primary"><?= e($u['unit_code']) ?></span>
                <strong style="font-size:0.92rem;color:var(--color-primary);"><?= e($u['unit_name']) ?></strong>
              </div>
              <p style="font-size:0.8rem;color:var(--text-muted);margin:0;line-height:1.4;">
                <?= e($u['requirement_details'] ?: $u['description']) ?>
              </p>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <form action="<?= APP_URL ?>/actions/clearance-actions.php?action=submit_request" method="POST" data-validate>
        <?php csrfField(); ?>
        <div class="form-group">
          <label class="form-label">Application Notes / Graduation Details (Optional)</label>
          <textarea name="student_note" class="form-control" rows="3" placeholder="Enter any extra notes (e.g. Completed ND II final; applying for ND Certificate clearance)..."></textarea>
        </div>

        <div style="display:flex;justify-content:flex-end;">
          <button type="submit" class="btn btn-primary btn-lg">
            <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
            <span>Submit Clearance Application</span>
          </button>
        </div>
      </form>
    </div>
  </div>

<?php else: ?>
  <!-- Active Clearance Tracker -->

  <?php if ($clearanceRequest['overall_status'] === 'completed'): ?>
    <div class="card" style="background:#ECFDF5;border:1px solid #A7F3D0;margin-bottom:1.5rem;">
      <div class="card-body" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
        <div style="display:flex;align-items:center;gap:1rem;">
          <div style="width:48px;height:48px;border-radius:50%;background:#10B981;color:#FFF;display:flex;align-items:center;justify-content:center;font-size:1.5rem;">
            &check;
          </div>
          <div>
            <h3 style="font-size:1.15rem;font-weight:800;color:#065F46;margin:0;">CLEARANCE COMPLETED & CERTIFIED</h3>
            <div style="font-size:0.85rem;color:#047857;">All <?= count($clearanceHistory) ?> institutional clearance units have fully approved your application.</div>
          </div>
        </div>
        <a href="<?= APP_URL ?>/student/clearance-history.php" class="btn btn-success btn-lg">
          View & Print Clearance Slip
        </a>
      </div>
    </div>
  <?php elseif ($clearanceRequest['overall_status'] === 'rejected'): ?>
    <div class="card" style="background:#FEF2F2;border:1px solid #FECACA;margin-bottom:1.5rem;">
      <div class="card-body" style="display:flex;align-items:center;gap:1rem;">
        <div style="width:44px;height:44px;border-radius:50%;background:#EF4444;color:#FFF;display:flex;align-items:center;justify-content:center;font-size:1.4rem;">
          &times;
        </div>
        <div>
          <h3 style="font-size:1.1rem;font-weight:800;color:#991B1B;margin:0;">Action Required: Clearance Deficiencies Found</h3>
          <div style="font-size:0.85rem;color:#B91C1C;">One or more units have rejected your clearance. Please review the specific remarks below and resolve them with the respective officer.</div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- Progress Bar Overview -->
  <div class="card">
    <div class="card-header">
      <div>
        <div class="card-title">Application #CR-<?= str_pad($clearanceRequest['id'], 5, '0', STR_PAD_LEFT) ?> &mdash; <?= e($clearanceRequest['session_name']) ?></div>
        <div class="card-subtitle">Submitted on <?= formatDate($clearanceRequest['submitted_at'], true) ?></div>
      </div>
      <div><?= renderStatusBadge($clearanceRequest['overall_status']) ?></div>
    </div>
    <div class="card-body">
      <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.85rem;margin-bottom:0.4rem;font-weight:700;">
        <span>Progress: <?= $approvedCount ?> of <?= count($clearanceHistory) ?> Units Approved</span>
        <span><?= round(($approvedCount / max(1, count($clearanceHistory))) * 100) ?>% Complete</span>
      </div>
      <div class="stat-progress-track" style="height:12px;">
        <div class="stat-progress-fill fill-green" style="width: <?= ($approvedCount / max(1, count($clearanceHistory))) * 100 ?>%;"></div>
      </div>
    </div>
  </div>

  <!-- Detailed Units List -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">Clearance Unit Decisions & Officer Feedback</div>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Unit Code</th>
            <th>Clearance Unit Name</th>
            <th>Required Verification</th>
            <th>Status</th>
            <th>Reviewing Officer</th>
            <th>Officer Remarks / Reasons</th>
            <th>Processed On</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($clearanceHistory as $ch): ?>
            <tr>
              <td><strong><?= e($ch['unit_code']) ?></strong></td>
              <td><strong><?= e($ch['unit_name']) ?></strong></td>
              <td style="max-width:260px;font-size:0.8rem;color:var(--text-muted);"><?= e($ch['requirement_details'] ?: $ch['description']) ?></td>
              <td><?= renderStatusBadge($ch['status']) ?></td>
              <td>
                <?php if ($ch['off_first']): ?>
                  <?= e($ch['off_first'] . ' ' . $ch['off_last']) ?><br>
                  <small style="color:var(--text-muted);"><?= e($ch['designation']) ?></small>
                <?php else: ?>
                  <span style="color:var(--text-light);font-style:italic;">Awaiting Officer</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if (!empty($ch['remarks'])): ?>
                  <div style="padding:4px 8px;border-radius:4px;font-size:0.82rem;background:<?= $ch['status'] === 'rejected' ? 'var(--color-danger-bg)' : 'var(--bg-alt)' ?>;color:<?= $ch['status'] === 'rejected' ? 'var(--color-danger)' : 'var(--text-main)' ?>;">
                    <?= e($ch['remarks']) ?>
                  </div>
                <?php else: ?>
                  <span style="color:var(--text-light);">—</span>
                <?php endif; ?>
              </td>
              <td><?= formatDate($ch['processed_at'], true) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
