<?php
/**
 * Administrator Departments Management
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Academic Departments';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$db = getDBConnection();

$sql = "SELECT d.*, 
               (SELECT COUNT(*) FROM programmes p WHERE p.department_id = d.id) AS prog_count,
               (SELECT COUNT(*) FROM students s WHERE s.department_id = d.id) AS student_count 
        FROM departments d 
        ORDER BY d.name ASC";
$departments = $db->query($sql)->fetchAll();
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Academic Departments</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Organize institutional departments and faculties</p>
  </div>
  <button type="button" class="btn btn-primary" data-modal-open="addDeptModal">
    <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
    <span>Add Department</span>
  </button>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Code</th>
          <th>Department Name</th>
          <th>Description</th>
          <th>Programmes</th>
          <th>Enrolled Students</th>
          <th style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($departments)): ?>
          <tr><td colspan="7" class="text-center" style="padding:2rem;color:var(--text-muted);">No departments found.</td></tr>
        <?php else: ?>
          <?php $i = 1; foreach ($departments as $dept): ?>
            <tr>
              <td><?= $i++ ?></td>
              <td><strong><?= e($dept['code']) ?></strong></td>
              <td><strong><?= e($dept['name']) ?></strong></td>
              <td><?= e($dept['description'] ?: '—') ?></td>
              <td><span class="badge badge-info"><?= (int)$dept['prog_count'] ?> Programmes</span></td>
              <td><span class="badge badge-secondary"><?= (int)$dept['student_count'] ?> Students</span></td>
              <td style="text-align:right;">
                <div class="btn-group">
                  <button type="button" class="btn btn-sm btn-outline-primary" 
                          onclick="openEditDept(<?= htmlspecialchars(json_encode($dept), ENT_QUOTES) ?>)">
                    Edit
                  </button>
                  <form action="<?= APP_URL ?>/actions/academic-actions.php?action=delete_department" method="POST" style="display:inline;" onsubmit="return submitWithConfirm(this, 'Delete department <?= e($dept['name']) ?>?');">
                    <?php csrfField(); ?>
                    <input type="hidden" name="dept_id" value="<?= $dept['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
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

<!-- Add/Edit Department Modal -->
<div class="modal-overlay" id="addDeptModal">
  <div class="modal-dialog">
    <div class="modal-header">
      <h3 class="modal-title" id="deptModalTitle">Add Academic Department</h3>
      <button type="button" class="modal-close-btn" data-modal-close aria-label="Close">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
      </button>
    </div>
    <form action="<?= APP_URL ?>/actions/academic-actions.php?action=save_department" method="POST" data-validate>
      <?php csrfField(); ?>
      <input type="hidden" name="dept_id" id="modal_dept_id" value="0">

      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Department Code <span class="required">*</span></label>
          <input type="text" name="code" id="modal_dept_code" class="form-control" required placeholder="e.g. LTE, SLT, CPS">
        </div>

        <div class="form-group">
          <label class="form-label">Department Name <span class="required">*</span></label>
          <input type="text" name="name" id="modal_dept_name" class="form-control" required placeholder="e.g. Leather Technology">
        </div>

        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" id="modal_dept_desc" class="form-control" rows="3" placeholder="Brief scope and focus..."></textarea>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary" id="deptSubmitBtn">Save Department</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditDept(dept) {
  document.getElementById('modal_dept_id').value = dept.id;
  document.getElementById('modal_dept_code').value = dept.code;
  document.getElementById('modal_dept_name').value = dept.name;
  document.getElementById('modal_dept_desc').value = dept.description || '';
  document.getElementById('deptModalTitle').textContent = 'Edit Academic Department';
  document.getElementById('deptSubmitBtn').textContent = 'Update Department';
  document.getElementById('addDeptModal').classList.add('active');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
