<?php
/**
 * Administrator Lecturer Management
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Lecturer Management';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$db = getDBConnection();

// Fetch all lecturers with department and assigned courses count
$sql = "SELECT l.*, d.name AS dept_name, d.code AS dept_code, u.status AS user_status, 
               (SELECT COUNT(*) FROM lecturer_courses lc WHERE lc.lecturer_id = l.id) AS course_count 
        FROM lecturers l 
        JOIN users u ON l.user_id = u.id 
        LEFT JOIN departments d ON l.department_id = d.id 
        ORDER BY l.id DESC";
$lecturers = $db->query($sql)->fetchAll();
$departments = $db->query("SELECT id, name, code FROM departments ORDER BY name ASC")->fetchAll();
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Academic Lecturers</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Manage academic staff members and their course assignments</p>
  </div>
  <button type="button" class="btn btn-primary" data-modal-open="addLecturerModal">
    <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
    <span>Add New Lecturer</span>
  </button>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Staff Number</th>
          <th>Lecturer Name</th>
          <th>Department</th>
          <th>Qualification</th>
          <th>Assigned Courses</th>
          <th>Account Status</th>
          <th style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($lecturers)): ?>
          <tr><td colspan="8" class="text-center" style="padding:2rem;color:var(--text-muted);">No lecturers registered yet.</td></tr>
        <?php else: ?>
          <?php $i = 1; foreach ($lecturers as $lec): ?>
            <tr>
              <td><?= $i++ ?></td>
              <td><strong><?= e($lec['staff_no']) ?></strong></td>
              <td>
                <strong><?= e(($lec['title'] ?? '') . ' ' . $lec['first_name'] . ' ' . $lec['last_name']) ?></strong><br>
                <small style="color:var(--text-muted);"><?= e($lec['email']) ?> | <?= e($lec['phone']) ?></small>
              </td>
              <td><span class="badge badge-secondary"><?= e($lec['dept_code']) ?></span> <?= e($lec['dept_name']) ?></td>
              <td><?= e($lec['qualification'] ?: '—') ?></td>
              <td>
                <a href="<?= APP_URL ?>/admin/courses.php" class="badge badge-info" style="font-size:0.8rem;">
                  <?= (int)$lec['course_count'] ?> Courses
                </a>
              </td>
              <td><?= renderStatusBadge($lec['user_status']) ?></td>
              <td style="text-align:right;">
                <a href="<?= APP_URL ?>/admin/courses.php" class="btn btn-sm btn-outline-primary">
                  Assign Course
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Lecturer Modal -->
<div class="modal-overlay" id="addLecturerModal">
  <div class="modal-dialog">
    <div class="modal-header">
      <h3 class="modal-title">Create Lecturer Account</h3>
      <button type="button" class="modal-close-btn" data-modal-close aria-label="Close">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
      </button>
    </div>
    <form action="<?= APP_URL ?>/actions/user-actions.php?action=create_staff" method="POST" data-validate>
      <?php csrfField(); ?>
      <input type="hidden" name="role" value="lecturer">

      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Staff Number <span class="required">*</span></label>
            <input type="text" name="staff_no" class="form-control" required placeholder="e.g. STF/LTE/035">
          </div>
          <div class="form-group">
            <label class="form-label">Username <span class="required">*</span></label>
            <input type="text" name="username" class="form-control" required placeholder="e.g. lec.danladi">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" value="Mr." placeholder="Dr. / Engr. / Prof. / Mr.">
          </div>
          <div class="form-group">
            <label class="form-label">First Name <span class="required">*</span></label>
            <input type="text" name="first_name" class="form-control" required placeholder="e.g. Danladi">
          </div>
          <div class="form-group">
            <label class="form-label">Last Name <span class="required">*</span></label>
            <input type="text" name="last_name" class="form-control" required placeholder="e.g. Aliyu">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Email <span class="required">*</span></label>
            <input type="email" name="email" class="form-control" required placeholder="danladi@nilest.edu.ng">
          </div>
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="tel" name="phone" class="form-control" placeholder="08030000000">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Academic Department <span class="required">*</span></label>
            <select name="department_id" class="form-select" required>
              <?php foreach ($departments as $d): ?>
                <option value="<?= $d['id'] ?>"><?= e($d['code']) ?> &mdash; <?= e($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Highest Qualification</label>
            <input type="text" name="qualification" class="form-control" placeholder="e.g. Ph.D / M.Sc Polymer Tech">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Initial Password</label>
          <input type="text" name="password" class="form-control" value="Password@123">
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Create Lecturer</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
