<?php
/**
 * Administrator Courses & Assignments
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Courses & Lecturer Assignments';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$db = getDBConnection();

$sql = "SELECT c.*, d.name AS dept_name, d.code AS dept_code, p.name AS prog_name, l.level_code, sm.semester_name,
               (SELECT GROUP_CONCAT(CONCAT(lec.first_name, ' ', lec.last_name) SEPARATOR ', ')
                FROM lecturer_courses lc 
                JOIN lecturers lec ON lc.lecturer_id = lec.id 
                WHERE lc.course_id = c.id) AS assigned_lecturers 
        FROM courses c 
        JOIN departments d ON c.department_id = d.id 
        JOIN programmes p ON c.programme_id = p.id 
        JOIN academic_levels l ON c.level_id = l.id 
        JOIN semesters sm ON c.semester_id = sm.id 
        ORDER BY c.course_code ASC";
$courses = $db->query($sql)->fetchAll();

$departments = $db->query("SELECT id, name, code FROM departments ORDER BY name ASC")->fetchAll();
$programmes = $db->query("SELECT id, name, code FROM programmes ORDER BY name ASC")->fetchAll();
$levels = $db->query("SELECT id, level_code FROM academic_levels ORDER BY rank_order ASC")->fetchAll();
$semesters = $db->query("SELECT id, semester_name FROM semesters ORDER BY id ASC")->fetchAll();
$sessions = $db->query("SELECT id, session_name, is_current FROM academic_sessions ORDER BY id DESC")->fetchAll();
$lecturers = $db->query("SELECT id, first_name, last_name, staff_no FROM lecturers ORDER BY first_name ASC")->fetchAll();
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Course Registry & Lecturer Allocations</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Manage academic courses, credit units, and assign instructors</p>
  </div>
  <div class="btn-group">
    <button type="button" class="btn btn-secondary" data-modal-open="assignCourseModal">
      <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
      <span>Assign Course to Lecturer</span>
    </button>
    <button type="button" class="btn btn-primary" data-modal-open="addCourseModal">
      <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
      <span>Add New Course</span>
    </button>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Code</th>
          <th>Course Title</th>
          <th>Units</th>
          <th>Department & Programme</th>
          <th>Level / Term</th>
          <th>Assigned Lecturer(s)</th>
          <th style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($courses)): ?>
          <tr><td colspan="7" class="text-center" style="padding:2rem;color:var(--text-muted);">No courses configured yet.</td></tr>
        <?php else: ?>
          <?php foreach ($courses as $c): ?>
            <tr>
              <td><strong style="color:var(--color-primary);font-size:0.95rem;"><?= e($c['course_code']) ?></strong></td>
              <td><strong><?= e($c['course_title']) ?></strong></td>
              <td><span class="badge badge-secondary"><?= (int)$c['course_unit'] ?> Units</span></td>
              <td>
                <span class="badge badge-info"><?= e($c['dept_code']) ?></span><br>
                <small style="color:var(--text-muted);"><?= e($c['prog_name']) ?></small>
              </td>
              <td>
                <?= e($c['level_code']) ?><br>
                <small style="color:var(--text-muted);"><?= e($c['semester_name']) ?></small>
              </td>
              <td>
                <?php if ($c['assigned_lecturers']): ?>
                  <span class="badge badge-success"><?= e($c['assigned_lecturers']) ?></span>
                <?php else: ?>
                  <span class="badge badge-warning">Unassigned</span>
                <?php endif; ?>
              </td>
              <td style="text-align:right;">
                <form action="<?= APP_URL ?>/actions/academic-actions.php?action=delete_course" method="POST" style="display:inline;" onsubmit="return submitWithConfirm(this, 'Delete course <?= e($c['course_code']) ?>?');">
                  <?php csrfField(); ?>
                  <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Course Modal -->
<div class="modal-overlay" id="addCourseModal">
  <div class="modal-dialog">
    <div class="modal-header">
      <h3 class="modal-title">Create New Academic Course</h3>
      <button type="button" class="modal-close-btn" data-modal-close aria-label="Close">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
      </button>
    </div>
    <form action="<?= APP_URL ?>/actions/academic-actions.php?action=save_course" method="POST" data-validate>
      <?php csrfField(); ?>
      <input type="hidden" name="course_id" value="0">

      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Course Code <span class="required">*</span></label>
            <input type="text" name="course_code" class="form-control" required placeholder="e.g. LTE 214">
          </div>
          <div class="form-group">
            <label class="form-label">Credit Units <span class="required">*</span></label>
            <input type="number" name="course_unit" class="form-control" required value="2" min="1" max="6">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Course Title <span class="required">*</span></label>
          <input type="text" name="course_title" class="form-control" required placeholder="e.g. Environmental Leather Waste Management">
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Department <span class="required">*</span></label>
            <select name="department_id" class="form-select" required>
              <?php foreach ($departments as $d): ?>
                <option value="<?= $d['id'] ?>"><?= e($d['code']) ?> &mdash; <?= e($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Programme <span class="required">*</span></label>
            <select name="programme_id" class="form-select" required>
              <?php foreach ($programmes as $p): ?>
                <option value="<?= $p['id'] ?>"><?= e($p['name']) ?> (<?= e($p['code']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Level <span class="required">*</span></label>
            <select name="level_id" class="form-select" required>
              <?php foreach ($levels as $l): ?>
                <option value="<?= $l['id'] ?>"><?= e($l['level_code']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Semester <span class="required">*</span></label>
            <select name="semester_id" class="form-select" required>
              <?php foreach ($semesters as $sm): ?>
                <option value="<?= $sm['id'] ?>"><?= e($sm['semester_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Save Course</button>
      </div>
    </form>
  </div>
</div>

<!-- Assign Course to Lecturer Modal -->
<div class="modal-overlay" id="assignCourseModal">
  <div class="modal-dialog">
    <div class="modal-header">
      <h3 class="modal-title">Allocate Course to Lecturer</h3>
      <button type="button" class="modal-close-btn" data-modal-close aria-label="Close">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
      </button>
    </div>
    <form action="<?= APP_URL ?>/actions/academic-actions.php?action=assign_course" method="POST" data-validate>
      <?php csrfField(); ?>

      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Select Lecturer <span class="required">*</span></label>
          <select name="lecturer_id" class="form-select" required>
            <option value="">Select Lecturer</option>
            <?php foreach ($lecturers as $lec): ?>
              <option value="<?= $lec['id'] ?>"><?= e($lec['first_name'] . ' ' . $lec['last_name']) ?> (<?= e($lec['staff_no']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Select Course <span class="required">*</span></label>
          <select name="course_id" class="form-select" required>
            <option value="">Select Course</option>
            <?php foreach ($courses as $c): ?>
              <option value="<?= $c['id'] ?>"><?= e($c['course_code']) ?> &mdash; <?= e($c['course_title']) ?> (<?= (int)$c['course_unit'] ?> Units)</option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Academic Session <span class="required">*</span></label>
            <select name="session_id" class="form-select" required>
              <?php foreach ($sessions as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $s['is_current'] ? 'selected' : '' ?>><?= e($s['session_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Semester <span class="required">*</span></label>
            <select name="semester_id" class="form-select" required>
              <?php foreach ($semesters as $sm): ?>
                <option value="<?= $sm['id'] ?>"><?= e($sm['semester_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-secondary">Assign Course</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
