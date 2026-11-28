<?php
/**
 * Administrator Programmes Management
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Academic Programmes';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$db = getDBConnection();

$sql = "SELECT p.*, d.name AS dept_name, d.code AS dept_code,
               (SELECT COUNT(*) FROM students s WHERE s.programme_id = p.id) AS student_count,
               (SELECT COUNT(*) FROM courses c WHERE c.programme_id = p.id) AS course_count 
        FROM programmes p 
        JOIN departments d ON p.department_id = d.id 
        ORDER BY d.name ASC, p.name ASC";
$programmes = $db->query($sql)->fetchAll();
$departments = $db->query("SELECT id, name, code FROM departments ORDER BY name ASC")->fetchAll();
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Academic Programmes</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Manage ND, HND, and Diploma curriculum pathways</p>
  </div>
  <button type="button" class="btn btn-primary" data-modal-open="addProgModal">
    <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
    <span>Add Programme</span>
  </button>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Code</th>
          <th>Programme Title</th>
          <th>Department</th>
          <th>Qualification</th>
          <th>Duration</th>
          <th>Courses</th>
          <th>Students</th>
          <th style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($programmes)): ?>
          <tr><td colspan="9" class="text-center" style="padding:2rem;color:var(--text-muted);">No programmes created yet.</td></tr>
        <?php else: ?>
          <?php $i = 1; foreach ($programmes as $prog): ?>
            <tr>
              <td><?= $i++ ?></td>
              <td><strong><?= e($prog['code']) ?></strong></td>
              <td><strong><?= e($prog['name']) ?></strong></td>
              <td><span class="badge badge-secondary"><?= e($prog['dept_code']) ?></span> <?= e($prog['dept_name']) ?></td>
              <td><span class="badge badge-info"><?= e($prog['degree_type']) ?></span></td>
              <td><?= (int)$prog['duration_years'] ?> Years</td>
              <td><?= (int)$prog['course_count'] ?> Courses</td>
              <td><?= (int)$prog['student_count'] ?> Students</td>
              <td style="text-align:right;">
                <div class="btn-group">
                  <button type="button" class="btn btn-sm btn-outline-primary" 
                          onclick="openEditProg(<?= htmlspecialchars(json_encode($prog), ENT_QUOTES) ?>)">
                    Edit
                  </button>
                  <form action="<?= APP_URL ?>/actions/academic-actions.php?action=delete_programme" method="POST" style="display:inline;" onsubmit="return submitWithConfirm(this, 'Delete programme <?= e($prog['name']) ?>?');">
                    <?php csrfField(); ?>
                    <input type="hidden" name="prog_id" value="<?= $prog['id'] ?>">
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

<!-- Add/Edit Programme Modal -->
<div class="modal-overlay" id="addProgModal">
  <div class="modal-dialog">
    <div class="modal-header">
      <h3 class="modal-title" id="progModalTitle">Add Academic Programme</h3>
      <button type="button" class="modal-close-btn" data-modal-close aria-label="Close">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
      </button>
    </div>
    <form action="<?= APP_URL ?>/actions/academic-actions.php?action=save_programme" method="POST" data-validate>
      <?php csrfField(); ?>
      <input type="hidden" name="prog_id" id="modal_prog_id" value="0">

      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Department <span class="required">*</span></label>
          <select name="department_id" id="modal_prog_dept" class="form-select" required>
            <?php foreach ($departments as $d): ?>
              <option value="<?= $d['id'] ?>"><?= e($d['code']) ?> &mdash; <?= e($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Programme Code <span class="required">*</span></label>
            <input type="text" name="code" id="modal_prog_code" class="form-control" required placeholder="e.g. ND-LTE, HND-SLT">
          </div>
          <div class="form-group">
            <label class="form-label">Award Type <span class="required">*</span></label>
            <select name="degree_type" id="modal_prog_type" class="form-select" required>
              <option value="ND">National Diploma (ND)</option>
              <option value="HND">Higher National Diploma (HND)</option>
              <option value="Diploma">Professional Diploma</option>
              <option value="Certificate">Certificate</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Programme Full Name <span class="required">*</span></label>
          <input type="text" name="name" id="modal_prog_name" class="form-control" required placeholder="e.g. National Diploma in Leather Technology">
        </div>

        <div class="form-group">
          <label class="form-label">Duration (Years)</label>
          <input type="number" name="duration_years" id="modal_prog_duration" class="form-control" value="2" min="1" max="5">
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary" id="progSubmitBtn">Save Programme</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditProg(prog) {
  document.getElementById('modal_prog_id').value = prog.id;
  document.getElementById('modal_prog_dept').value = prog.department_id;
  document.getElementById('modal_prog_code').value = prog.code;
  document.getElementById('modal_prog_name').value = prog.name;
  document.getElementById('modal_prog_type').value = prog.degree_type;
  document.getElementById('modal_prog_duration').value = prog.duration_years;
  document.getElementById('progModalTitle').textContent = 'Edit Academic Programme';
  document.getElementById('progSubmitBtn').textContent = 'Update Programme';
  document.getElementById('addProgModal').classList.add('active');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
