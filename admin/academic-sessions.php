<?php
/**
 * Administrator Academic Sessions & Semesters
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Sessions & Semesters';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$db = getDBConnection();

$sessions = $db->query("SELECT * FROM academic_sessions ORDER BY id DESC")->fetchAll();
$semesters = $db->query("SELECT * FROM semesters ORDER BY id ASC")->fetchAll();
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Academic Calendar & Terms</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Set the current institution-wide academic session and active semester</p>
  </div>
  <button type="button" class="btn btn-primary" data-modal-open="addSessionModal">
    <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
    <span>Add Academic Session</span>
  </button>
</div>

<!-- Current Term Activation Card -->
<div class="card">
  <div class="card-header">
    <div class="card-title">Active Calendar Configuration</div>
    <span class="badge badge-success">System Active</span>
  </div>
  <form action="<?= APP_URL ?>/actions/academic-actions.php?action=set_current_session" method="POST" data-validate>
    <?php csrfField(); ?>
    <div class="card-body">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Active Academic Session <span class="required">*</span></label>
          <select name="session_id" class="form-select" required>
            <?php foreach ($sessions as $s): ?>
              <option value="<?= $s['id'] ?>" <?= $s['is_current'] ? 'selected' : '' ?>><?= e($s['session_name']) ?> <?= $s['is_current'] ? '(Active Current)' : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Active Semester <span class="required">*</span></label>
          <select name="semester_id" class="form-select" required>
            <?php foreach ($semesters as $sm): ?>
              <option value="<?= $sm['id'] ?>" <?= $sm['is_current'] ? 'selected' : '' ?>><?= e($sm['semester_name']) ?> <?= $sm['is_current'] ? '(Active Current)' : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <p style="font-size:0.8rem;color:var(--text-muted);">
        Switching the active session or semester dynamically updates all course registrations, result entries, and clearance windows across the institution.
      </p>
    </div>
    <div class="card-footer" style="justify-content:flex-end;">
      <button type="submit" class="btn btn-secondary">Apply Active Calendar</button>
    </div>
  </form>
</div>

<!-- Sessions Table -->
<div class="card">
  <div class="card-header">
    <div class="card-title">All Academic Sessions</div>
  </div>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Session Name</th>
          <th>Status</th>
          <th>Is Current?</th>
          <th>Created On</th>
        </tr>
      </thead>
      <tbody>
        <?php $i = 1; foreach ($sessions as $ses): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td><strong><?= e($ses['session_name']) ?></strong></td>
            <td><?= renderStatusBadge($ses['status']) ?></td>
            <td>
              <?php if ($ses['is_current']): ?>
                <span class="badge badge-success">Current Active</span>
              <?php else: ?>
                <span class="badge badge-secondary">Past / Inactive</span>
              <?php endif; ?>
            </td>
            <td><?= formatDate($ses['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Session Modal -->
<div class="modal-overlay" id="addSessionModal">
  <div class="modal-dialog">
    <div class="modal-header">
      <h3 class="modal-title">Create New Academic Session</h3>
      <button type="button" class="modal-close-btn" data-modal-close aria-label="Close">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
      </button>
    </div>
    <form action="<?= APP_URL ?>/actions/academic-actions.php?action=save_session" method="POST" data-validate>
      <?php csrfField(); ?>
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Session Name (e.g., 2025/2026) <span class="required">*</span></label>
          <input type="text" name="session_name" class="form-control" required placeholder="YYYY/YYYY">
        </div>

        <div class="form-group">
          <label style="display:flex;align-items:center;gap:0.5rem;cursor:pointer;">
            <input type="checkbox" name="is_current" value="1">
            <span>Set as current active session immediately</span>
          </label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Create Session</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
