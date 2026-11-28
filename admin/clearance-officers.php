<?php
/**
 * Administrator Clearance Officers Management
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Clearance Officers';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$db = getDBConnection();

$sql = "SELECT co.*, cu.unit_name, cu.unit_code, u.username, u.status AS user_status 
        FROM clearance_officers co 
        JOIN users u ON co.user_id = u.id 
        JOIN clearance_units cu ON co.unit_id = cu.id 
        ORDER BY cu.display_order ASC";
$officers = $db->query($sql)->fetchAll();
$units = $db->query("SELECT id, unit_name, unit_code FROM clearance_units WHERE is_active = 1 ORDER BY display_order ASC")->fetchAll();
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Clearance Unit Officers</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Manage unit officers responsible for vetting and approving student clearance requests</p>
  </div>
  <button type="button" class="btn btn-primary" data-modal-open="addOfficerModal">
    <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
    <span>Add Clearance Officer</span>
  </button>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Staff ID</th>
          <th>Officer Name</th>
          <th>Assigned Clearance Unit</th>
          <th>Designation</th>
          <th>Username</th>
          <th>Account Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($officers)): ?>
          <tr><td colspan="7" class="text-center" style="padding:2rem;color:var(--text-muted);">No clearance officers assigned yet.</td></tr>
        <?php else: ?>
          <?php $i = 1; foreach ($officers as $off): ?>
            <tr>
              <td><?= $i++ ?></td>
              <td><strong><?= e($off['staff_no']) ?></strong></td>
              <td>
                <strong><?= e($off['first_name'] . ' ' . $off['last_name']) ?></strong><br>
                <small style="color:var(--text-muted);"><?= e($off['email']) ?> | <?= e($off['phone']) ?></small>
              </td>
              <td>
                <span class="badge badge-primary"><?= e($off['unit_code']) ?></span>
                <strong><?= e($off['unit_name']) ?></strong>
              </td>
              <td><?= e($off['designation'] ?: 'Clearance Officer') ?></td>
              <td><code><?= e($off['username']) ?></code></td>
              <td><?= renderStatusBadge($off['user_status']) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Officer Modal -->
<div class="modal-overlay" id="addOfficerModal">
  <div class="modal-dialog">
    <div class="modal-header">
      <h3 class="modal-title">Assign New Clearance Officer</h3>
      <button type="button" class="modal-close-btn" data-modal-close aria-label="Close">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
      </button>
    </div>
    <form action="<?= APP_URL ?>/actions/user-actions.php?action=create_staff" method="POST" data-validate>
      <?php csrfField(); ?>
      <input type="hidden" name="role" value="officer">

      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Staff ID <span class="required">*</span></label>
            <input type="text" name="staff_no" class="form-control" required placeholder="e.g. STF/BUR/012">
          </div>
          <div class="form-group">
            <label class="form-label">Portal Username <span class="required">*</span></label>
            <input type="text" name="username" class="form-control" required placeholder="e.g. off.bursar">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">First Name <span class="required">*</span></label>
            <input type="text" name="first_name" class="form-control" required placeholder="First name">
          </div>
          <div class="form-group">
            <label class="form-label">Last Name <span class="required">*</span></label>
            <input type="text" name="last_name" class="form-control" required placeholder="Last name">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Official Email <span class="required">*</span></label>
            <input type="email" name="email" class="form-control" required placeholder="officer@nilest.edu.ng">
          </div>
          <div class="form-group">
            <label class="form-label">Phone Number</label>
            <input type="tel" name="phone" class="form-control" placeholder="08031234567">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Assigned Clearance Unit <span class="required">*</span></label>
            <select name="unit_id" class="form-select" required>
              <option value="">Select Clearance Unit</option>
              <?php foreach ($units as $u): ?>
                <option value="<?= $u['id'] ?>"><?= e($u['unit_code']) ?> &mdash; <?= e($u['unit_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Designation / Role Title</label>
            <input type="text" name="designation" class="form-control" placeholder="e.g. Senior Librarian / Accountant">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Initial Password</label>
          <input type="text" name="password" class="form-control" value="Password@123">
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Create Officer Account</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
