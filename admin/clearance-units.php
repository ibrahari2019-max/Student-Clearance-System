<?php
/**
 * Administrator Clearance Units Management
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Clearance Units';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$db = getDBConnection();

$sql = "SELECT cu.*, 
               (SELECT COUNT(*) FROM clearance_officers co WHERE co.unit_id = cu.id) AS officer_count,
               (SELECT COUNT(*) FROM clearance_history ch WHERE ch.unit_id = cu.id) AS requests_handled 
        FROM clearance_units cu 
        ORDER BY cu.display_order ASC";
$units = $db->query($sql)->fetchAll();
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Statutory Clearance Units</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Configure institutional clearance desks, vetting rules, and requirements</p>
  </div>
  <button type="button" class="btn btn-primary" data-modal-open="addUnitModal">
    <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
    <span>Add Clearance Unit</span>
  </button>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Order</th>
          <th>Code</th>
          <th>Unit Name</th>
          <th>Requirement Specifics</th>
          <th>Assigned Officers</th>
          <th>Processed</th>
          <th>Status</th>
          <th style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($units as $u): ?>
          <tr>
            <td><strong>#<?= (int)$u['display_order'] ?></strong></td>
            <td><span class="badge badge-primary"><?= e($u['unit_code']) ?></span></td>
            <td><strong><?= e($u['unit_name']) ?></strong></td>
            <td style="max-width:320px;font-size:0.82rem;color:var(--text-muted);"><?= e($u['requirement_details'] ?: 'No custom requirements specified.') ?></td>
            <td><span class="badge badge-info"><?= (int)$u['officer_count'] ?> Officers</span></td>
            <td><?= (int)$u['requests_handled'] ?></td>
            <td><?= $u['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Disabled</span>' ?></td>
            <td style="text-align:right;">
              <button type="button" class="btn btn-sm btn-outline-primary" onclick="openEditUnit(<?= htmlspecialchars(json_encode($u), ENT_QUOTES) ?>)">
                Edit
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add/Edit Unit Modal -->
<div class="modal-overlay" id="addUnitModal">
  <div class="modal-dialog">
    <div class="modal-header">
      <h3 class="modal-title" id="unitModalTitle">Add Clearance Unit</h3>
      <button type="button" class="modal-close-btn" data-modal-close aria-label="Close">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
      </button>
    </div>
    <form action="<?= APP_URL ?>/actions/clearance-actions.php?action=save_unit" method="POST" data-validate>
      <?php csrfField(); ?>
      <input type="hidden" name="unit_id" id="modal_unit_id" value="0">

      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Unit Code <span class="required">*</span></label>
            <input type="text" name="unit_code" id="modal_unit_code" class="form-control" required placeholder="e.g. LIB, BUR, ICT">
          </div>
          <div class="form-group">
            <label class="form-label">Display Order</label>
            <input type="number" name="display_order" id="modal_unit_order" class="form-control" value="1" min="1" max="20">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Clearance Unit Full Name <span class="required">*</span></label>
          <input type="text" name="unit_name" id="modal_unit_name" class="form-control" required placeholder="e.g. Institute Library">
        </div>

        <div class="form-group">
          <label class="form-label">Unit Description</label>
          <input type="text" name="description" id="modal_unit_desc" class="form-control" placeholder="Brief scope...">
        </div>

        <div class="form-group">
          <label class="form-label">Requirement Details / Instructions for Students</label>
          <textarea name="requirement_details" id="modal_unit_reqs" class="form-control" rows="3" placeholder="List items, receipts, tools, or library cards to surrender..."></textarea>
        </div>

        <div class="form-group">
          <label style="display:flex;align-items:center;gap:0.5rem;cursor:pointer;">
            <input type="checkbox" name="is_active" id="modal_unit_active" value="1" checked>
            <span>Unit is active in clearance workflows</span>
          </label>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary" id="unitSubmitBtn">Save Clearance Unit</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditUnit(unit) {
  document.getElementById('modal_unit_id').value = unit.id;
  document.getElementById('modal_unit_code').value = unit.unit_code;
  document.getElementById('modal_unit_name').value = unit.unit_name;
  document.getElementById('modal_unit_desc').value = unit.description || '';
  document.getElementById('modal_unit_reqs').value = unit.requirement_details || '';
  document.getElementById('modal_unit_order').value = unit.display_order;
  document.getElementById('modal_unit_active').checked = unit.is_active == 1;
  document.getElementById('unitModalTitle').textContent = 'Edit Clearance Unit';
  document.getElementById('unitSubmitBtn').textContent = 'Update Clearance Unit';
  document.getElementById('addUnitModal').classList.add('active');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
