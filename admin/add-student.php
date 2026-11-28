<?php
/**
 * Register New Student Form
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Register Student';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$db = getDBConnection();

$departments = $db->query("SELECT id, name, code FROM departments ORDER BY name ASC")->fetchAll();
$programmes = $db->query("SELECT id, department_id, name, code FROM programmes ORDER BY name ASC")->fetchAll();
$levels = $db->query("SELECT id, level_code, level_name FROM academic_levels ORDER BY rank_order ASC")->fetchAll();
$sessions = $db->query("SELECT id, session_name, is_current FROM academic_sessions ORDER BY id DESC")->fetchAll();
?>

<div style="max-width:920px;margin:0 auto;">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;">
    <div>
      <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Enroll New Student</h2>
      <p style="font-size:0.85rem;color:var(--text-muted);">Create official student profile and authentication account</p>
    </div>
    <a href="<?= APP_URL ?>/admin/students.php" class="btn btn-outline">
      &larr; Back to Students List
    </a>
  </div>

  <div class="card">
    <div class="card-header">
      <div class="card-title">Student Registration Form</div>
      <span class="badge badge-primary">NILEST Registry</span>
    </div>

    <form action="<?= APP_URL ?>/actions/student-actions.php?action=add" method="POST" data-validate>
      <?php csrfField(); ?>
      <div class="card-body">
        
        <h4 style="font-size:0.95rem;color:var(--color-primary);margin-bottom:1rem;border-bottom:1px solid var(--border-color);padding-bottom:0.4rem;">
          1. Identification & Names
        </h4>
        <div class="form-row">
          <div class="form-group">
            <label for="matric_no" class="form-label">Matriculation Number <span class="required">*</span></label>
            <input type="text" name="matric_no" id="matric_no" class="form-control" required placeholder="e.g. NIL/2024/ND/LT/018">
            <div class="form-hint">Must be unique across the institution.</div>
          </div>

          <div class="form-group">
            <label for="first_name" class="form-label">First Name <span class="required">*</span></label>
            <input type="text" name="first_name" id="first_name" class="form-control" required placeholder="e.g. Abubakar">
          </div>

          <div class="form-group">
            <label for="middle_name" class="form-label">Middle Name</label>
            <input type="text" name="middle_name" id="middle_name" class="form-control" placeholder="e.g. Aliyu">
          </div>

          <div class="form-group">
            <label for="last_name" class="form-label">Last Name (Surname) <span class="required">*</span></label>
            <input type="text" name="last_name" id="last_name" class="form-control" required placeholder="e.g. Yahaya">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="gender" class="form-label">Gender <span class="required">*</span></label>
            <select name="gender" id="gender" class="form-select" required>
              <option value="Male">Male</option>
              <option value="Female">Female</option>
            </select>
          </div>

          <div class="form-group">
            <label for="dob" class="form-label">Date of Birth</label>
            <input type="date" name="dob" id="dob" class="form-control">
          </div>

          <div class="form-group">
            <label for="phone" class="form-label">Phone Number</label>
            <input type="tel" name="phone" id="phone" class="form-control" placeholder="e.g. 08031234567">
          </div>

          <div class="form-group">
            <label for="email" class="form-label">Institutional / Active Email <span class="required">*</span></label>
            <input type="email" name="email" id="email" class="form-control" required placeholder="student@student.nilest.edu.ng">
          </div>
        </div>

        <div class="form-group">
          <label for="address" class="form-label">Residential / Hostel Address</label>
          <textarea name="address" id="address" class="form-control" rows="2" placeholder="Street, Hall of Residence or City address"></textarea>
        </div>

        <h4 style="font-size:0.95rem;color:var(--color-primary);margin:1.5rem 0 1rem;border-bottom:1px solid var(--border-color);padding-bottom:0.4rem;">
          2. Academic Placement
        </h4>
        <div class="form-row">
          <div class="form-group">
            <label for="department_id" class="form-label">Department <span class="required">*</span></label>
            <select name="department_id" id="department_id" class="form-select" required>
              <option value="">Select Academic Department</option>
              <?php foreach ($departments as $d): ?>
                <option value="<?= $d['id'] ?>"><?= e($d['code']) ?> &mdash; <?= e($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="programme_id" class="form-label">Programme of Study <span class="required">*</span></label>
            <select name="programme_id" id="programme_id" class="form-select" required>
              <option value="">Select Programme</option>
              <?php foreach ($programmes as $p): ?>
                <option value="<?= $p['id'] ?>" data-dept="<?= $p['department_id'] ?>"><?= e($p['name']) ?> (<?= e($p['code']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="level_id" class="form-label">Academic Level <span class="required">*</span></label>
            <select name="level_id" id="level_id" class="form-select" required>
              <?php foreach ($levels as $l): ?>
                <option value="<?= $l['id'] ?>"><?= e($l['level_code']) ?> (<?= e($l['level_name']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="session_id" class="form-label">Academic Session <span class="required">*</span></label>
            <select name="session_id" id="session_id" class="form-select" required>
              <?php foreach ($sessions as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $s['is_current'] ? 'selected' : '' ?>><?= e($s['session_name']) ?> <?= $s['is_current'] ? '(Current)' : '' ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="admission_year" class="form-label">Admission Year <span class="required">*</span></label>
            <input type="number" name="admission_year" id="admission_year" class="form-control" required value="<?= date('Y') ?>" min="2000" max="<?= date('Y') + 1 ?>">
          </div>
        </div>

        <h4 style="font-size:0.95rem;color:var(--color-primary);margin:1.5rem 0 1rem;border-bottom:1px solid var(--border-color);padding-bottom:0.4rem;">
          3. Account Security
        </h4>
        <div class="form-row">
          <div class="form-group">
            <label for="password" class="form-label">Initial Password</label>
            <div class="input-group">
              <input type="password" name="password" id="password" class="form-control" value="Password@123" placeholder="Default: Password@123">
              <button type="button" class="input-group-addon-btn" data-toggle="password" data-target="password">
                <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
              </button>
            </div>
            <div class="form-hint">Student can change this password after their first login.</div>
          </div>
        </div>

      </div>

      <div class="card-footer" style="justify-content:flex-end;gap:1rem;">
        <a href="<?= APP_URL ?>/admin/students.php" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary">
          <svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
          <span>Complete Student Registration</span>
        </button>
      </div>
    </form>
  </div>
</div>

<script>
// Filter programme dropdown dynamically when department changes
document.getElementById('department_id')?.addEventListener('change', function() {
  const deptId = this.value;
  const progSelect = document.getElementById('programme_id');
  if (!progSelect) return;

  const options = progSelect.querySelectorAll('option');
  options.forEach(opt => {
    if (!opt.value) return;
    const optDept = opt.getAttribute('data-dept');
    if (!deptId || optDept === deptId) {
      opt.style.display = '';
    } else {
      opt.style.display = 'none';
    }
  });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
