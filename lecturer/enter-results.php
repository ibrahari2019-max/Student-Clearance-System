<?php
/**
 * Lecturer — Enter / Edit Student Results
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Enter Student Results';
require_once __DIR__ . '/../includes/header.php';
requireRole('lecturer');

$db = getDBConnection();
$user = getCurrentUser();
$lecturer = $user['profile'] ?? [];
$lecturerId = (int)($lecturer['id'] ?? 0);

// Get this lecturer's courses for the selector
$myCourses = $db->prepare("SELECT lc.*, c.course_code, c.course_title, c.course_unit, c.id AS course_id,
                                    d.name AS dept_name, sem.id AS semester_id, sem.semester_name,
                                    ses.id AS session_id, ses.session_name
                             FROM lecturer_courses lc
                             JOIN courses c ON lc.course_id = c.id
                             LEFT JOIN departments d ON c.department_id = d.id
                             LEFT JOIN semesters sem ON c.semester_id = sem.id
                             LEFT JOIN academic_sessions ses ON lc.session_id = ses.id
                             WHERE lc.lecturer_id = ?
                             ORDER BY ses.session_name DESC, sem.id ASC, c.course_code");
$myCourses->execute([$lecturerId]);
$courseList = $myCourses->fetchAll();

// Selected course
$selCourseId = (int)($_GET['course_id'] ?? 0);
$selCourse = null;
if ($selCourseId) {
    foreach ($courseList as $cl) {
        if ((int)$cl['course_id'] === $selCourseId) {
            $selCourse = $cl;
            break;
        }
    }
    if (!$selCourse) $selCourseId = 0; // Invalid / doesn't belong to this lecturer
}

$students = [];
$existingResults = [];
if ($selCourse) {
    // Get registered students
    $sStmt = $db->prepare("SELECT s.id AS student_id, s.matric_no, s.first_name, s.last_name, s.middle_name
                            FROM course_registrations cr
                            JOIN students s ON cr.student_id = s.id
                            WHERE cr.course_id = ?
                            ORDER BY s.last_name, s.first_name");
    $sStmt->execute([$selCourseId]);
    $students = $sStmt->fetchAll();

    // Get existing results (approved or unapproved)
    $rStmt = $db->prepare("SELECT * FROM results WHERE course_id = ? AND session_id = ? AND semester_id = ? ORDER BY student_id");
    $rStmt->execute([$selCourseId, $selCourse['session_id'], $selCourse['semester_id']]);
    foreach ($rStmt->fetchAll() as $r) {
        $existingResults[$r['student_id']] = $r;
    }
}

// Check if already submitted (pending approval)
$isSubmitted = false;
if ($selCourse) {
    $subStmt = $db->prepare("SELECT id, status FROM result_approvals WHERE course_id = ? AND session_id = ? AND semester_id = ? AND submitted_by = ? ORDER BY id DESC LIMIT 1");
    $subStmt->execute([$selCourseId, $selCourse['session_id'], $selCourse['semester_id'], $lecturerId]);
    $existingApproval = $subStmt->fetch();
    $isSubmitted = $existingApproval && $existingApproval['status'] === 'pending';
}
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Enter Student Results</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Select a course to enter or edit CA and examination scores</p>
  </div>
  <?php if ($selCourse): ?>
    <div style="display:flex;gap:0.75rem;">
      <button onclick="window.print()" class="btn btn-sm btn-outline no-print">
        <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
        <span>Print Sheet</span>
      </button>
    </div>
  <?php endif; ?>
</div>

<!-- Course Selector -->
<div class="card" style="margin-bottom:1.5rem;">
  <div class="card-body" style="padding:1rem 1.5rem;">
    <form method="GET" style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap;">
      <div class="form-group" style="flex:1;min-width:300px;margin:0;">
        <label class="form-label" style="margin-bottom:4px;">Select Course</label>
        <select name="course_id" class="form-control" required onchange="this.form.submit()">
          <option value="">— Select a Course —</option>
          <?php foreach ($courseList as $cl): ?>
            <option value="<?= (int)$cl['course_id'] ?>" <?= $selCourseId === (int)$cl['course_id'] ? 'selected' : '' ?>>
              <?= e($cl['course_code'] . ' — ' . $cl['course_title'] . ' (' . $cl['session_name'] . ')') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>
  </div>
</div>

<?php if (!$selCourse): ?>
  <div class="card">
    <div class="card-body" style="text-align:center;padding:3rem;">
      <svg viewBox="0 0 24 24" width="64" height="64" fill="none" stroke="var(--text-light)" stroke-width="1.5" style="margin-bottom:1rem;"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
      <h3 style="font-size:1.1rem;font-weight:700;color:var(--text-muted);margin:0 0 0.5rem;">Select a Course Above</h3>
      <p style="font-size:0.9rem;color:var(--text-light);margin:0;">Choose one of your assigned courses to view enrolled students and enter results.</p>
    </div>
  </div>

<?php elseif (empty($students)): ?>
  <div class="card">
    <div class="card-header">
      <div class="card-title"><?= e($selCourse['course_code'] . ' — ' . $selCourse['course_title']) ?></div>
    </div>
    <div class="card-body" style="text-align:center;padding:3rem;">
      <p style="color:var(--text-muted);">No students are registered for this course yet.</p>
    </div>
  </div>

<?php else: ?>

  <!-- Course Info Banner -->
  <div class="card" style="background:var(--bg-alt);margin-bottom:1.25rem;">
    <div class="card-body" style="padding:1rem 1.5rem;display:flex;gap:2rem;flex-wrap:wrap;font-size:0.88rem;">
      <div><span style="color:var(--text-muted);">Course:</span> <strong><?= e($selCourse['course_code'] . ' — ' . $selCourse['course_title']) ?></strong></div>
      <div><span style="color:var(--text-muted);">Units:</span> <strong><?= (int)$selCourse['course_unit'] ?></strong></div>
      <div><span style="color:var(--text-muted);">Department:</span> <strong><?= e($selCourse['dept_name']) ?></strong></div>
      <div><span style="color:var(--text-muted);">Semester:</span> <strong><?= e($selCourse['semester_name']) ?></strong></div>
      <div><span style="color:var(--text-muted);">Session:</span> <strong><?= e($selCourse['session_name']) ?></strong></div>
      <div><span style="color:var(--text-muted);">Students:</span> <strong><?= count($students) ?></strong></div>
    </div>
  </div>

  <?php if ($isSubmitted): ?>
    <div class="card" style="background:#FFF7ED;border-color:#FED7AA;margin-bottom:1.25rem;">
      <div class="card-body" style="padding:1rem 1.5rem;display:flex;align-items:center;gap:1rem;">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#F97316" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
        <div>
          <strong style="color:#C2410C;">Results Already Submitted for Administrative Review</strong>
          <div style="font-size:0.85rem;color:#9A3412;">These results are pending admin approval. You can still save score edits below, but a new submission will replace the current one.</div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- Score Entry Form -->
  <div class="card">
    <div class="card-header">
      <div>
        <div class="card-title">Score Entry Sheet — <?= e($selCourse['course_code']) ?></div>
        <div class="card-subtitle">CA Maximum: 40 &bull; Examination Maximum: 60 &bull; Total: 100</div>
      </div>
    </div>
    <form action="<?= APP_URL ?>/actions/result-actions.php?action=save_scores" method="POST" id="scoreEntryForm" data-validate>
      <?php csrfField(); ?>
      <input type="hidden" name="course_id" value="<?= (int)$selCourseId ?>">
      <input type="hidden" name="session_id" value="<?= (int)$selCourse['session_id'] ?>">
      <input type="hidden" name="semester_id" value="<?= (int)$selCourse['semester_id'] ?>">
      <input type="hidden" name="lecturer_id" value="<?= $lecturerId ?>">
      <input type="hidden" name="course_unit" value="<?= (int)$selCourse['course_unit'] ?>">

      <div class="table-responsive">
        <table class="table" id="scoreTable">
          <thead>
            <tr>
              <th>#</th>
              <th>Matric No</th>
              <th>Student Name</th>
              <th>CA Score (Max 40)</th>
              <th>Exam Score (Max 60)</th>
              <th>Total Score (%)</th>
              <th>Grade</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($students as $i => $s): 
              $existing = $existingResults[$s['student_id']] ?? null;
              $existingCa = $existing ? number_format($existing['ca_score'], 1) : '';
              $existingExam = $existing ? number_format($existing['exam_score'], 1) : '';
              $existingTotal = $existing ? number_format($existing['total_score'], 1) : '—';
              $existingGrade = $existing['grade'] ?? '—';
              $isApproved = $existing && $existing['is_approved'];
            ?>
            <tr data-course-unit="<?= (int)$selCourse['course_unit'] ?>">
              <td><?= $i + 1 ?></td>
              <td style="font-size:0.85rem;"><strong style="color:var(--color-primary);"><?= e($s['matric_no']) ?></strong></td>
              <td><strong><?= e($s['last_name'] . ', ' . $s['first_name'] . ($s['middle_name'] ? ' ' . $s['middle_name'] : '')) ?></strong></td>
              <td>
                <input type="hidden" name="student_id[]" value="<?= (int)$s['student_id'] ?>">
                <?php if ($isApproved): ?>
                  <input type="text" class="form-control ca-score-input" value="<?= $existingCa ?>" readonly style="background:#F0FDF4;color:var(--color-success);">
                  <input type="hidden" name="ca_score[]" value="<?= htmlspecialchars($existing['ca_score']) ?>">
                <?php else: ?>
                  <input type="number" name="ca_score[]" class="form-control ca-score-input" 
                         min="0" max="40" step="0.5" placeholder="0–40"
                         value="<?= $existingCa ?>" required>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($isApproved): ?>
                  <input type="text" class="form-control exam-score-input" value="<?= $existingExam ?>" readonly style="background:#F0FDF4;color:var(--color-success);">
                  <input type="hidden" name="exam_score[]" value="<?= htmlspecialchars($existing['exam_score']) ?>">
                <?php else: ?>
                  <input type="number" name="exam_score[]" class="form-control exam-score-input"
                         min="0" max="60" step="0.5" placeholder="0–60"
                         value="<?= $existingExam ?>" required>
                <?php endif; ?>
              </td>
              <td>
                <span class="total-score-display" style="font-weight:800;font-size:1rem;color:var(--color-primary);">
                  <?= $existingTotal ?>
                </span>
              </td>
              <td>
                <span class="grade-display">
                  <?php if ($existingGrade !== '—'): ?>
                    <span class="badge <?= $existingGrade === 'F' ? 'badge-danger' : 'badge-primary' ?>"><?= e($existingGrade) ?></span>
                  <?php else: ?>
                    <span style="color:var(--text-light);">—</span>
                  <?php endif; ?>
                </span>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Form Actions -->
      <div class="card-body" style="border-top:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;">
        <div style="font-size:0.85rem;color:var(--text-muted);">
          <strong>Tip:</strong> Save as Draft to preserve scores without formal submission. Submit for Approval to send to Admin for validation and publishing.
        </div>
        <div style="display:flex;gap:0.75rem;">
          <button type="submit" name="submit_action" value="save_draft" class="btn btn-outline">
            <svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
            <span>Save as Draft</span>
          </button>
          <button type="submit" name="submit_action" value="submit_approval" class="btn btn-primary"
                  onclick="return confirm('Are you sure you want to submit these results for administrative approval? This will make them available for review.');">
            <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
            <span>Submit for Approval</span>
          </button>
        </div>
      </div>
    </form>
  </div>

  <!-- Grading Reference -->
  <div class="card no-print" style="margin-top:1rem;">
    <div class="card-header">
      <div class="card-title" style="font-size:0.9rem;">Grading Scale Reference</div>
    </div>
    <div class="card-body" style="padding:1rem 1.5rem;">
      <?php
      $scales = $db->query("SELECT * FROM grading_scales WHERE is_active = 1 ORDER BY min_score DESC")->fetchAll();
      ?>
      <div style="display:flex;gap:1rem;flex-wrap:wrap;">
        <?php foreach ($scales as $gs): ?>
          <div style="text-align:center;padding:0.5rem 0.75rem;background:var(--bg-alt);border-radius:var(--border-radius-sm);border:1px solid var(--border-color);">
            <div style="font-size:1.1rem;font-weight:900;color:var(--color-primary);"><?= e($gs['grade_letter']) ?></div>
            <div style="font-size:0.75rem;color:var(--text-muted);"><?= (int)$gs['min_score'] ?>–<?= (int)$gs['max_score'] ?>%</div>
            <div style="font-size:0.72rem;color:var(--text-light);"><?= e($gs['description']) ?></div>
            <div style="font-size:0.75rem;font-weight:700;color:var(--color-secondary);"><?= number_format($gs['grade_point'], 1) ?> GP</div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
