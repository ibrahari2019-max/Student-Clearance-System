<?php
/**
 * Student Academic Results — Full Semester View
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'My Academic Results';
require_once __DIR__ . '/../includes/header.php';
requireRole('student');

$db = getDBConnection();
$user = getCurrentUser();
$student = $user['profile'] ?? [];
$studentId = (int)($student['id'] ?? 0);

// Get all approved results grouped by session+semester
$stmt = $db->prepare("SELECT r.*, c.course_code, c.course_title, c.course_unit,
                             ses.id AS session_id, ses.session_name,
                             sem.id AS semester_id, sem.semester_name
                      FROM results r
                      JOIN courses c ON r.course_id = c.id
                      JOIN academic_sessions ses ON r.session_id = ses.id
                      JOIN semesters sem ON r.semester_id = sem.id
                      WHERE r.student_id = ? AND r.is_approved = 1
                      ORDER BY ses.session_name ASC, sem.id ASC, c.course_code ASC");
$stmt->execute([$studentId]);
$allResults = $stmt->fetchAll();

// Group by session → semester
$grouped = [];
foreach ($allResults as $r) {
    $skey = $r['session_id'] . '|' . $r['session_name'];
    $smkey = $r['semester_id'] . '|' . $r['semester_name'];
    $grouped[$skey][$smkey][] = $r;
}

// Compute CGPA
$cgpaData = computeStudentCGPA($studentId);
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">My Academic Results</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">
      Official examination results approved by Academic Registry &bull;
      <strong><?= e($student['prog_name']) ?></strong>
    </p>
  </div>
  <div style="display:flex;gap:0.75rem;">
    <a href="<?= APP_URL ?>/student/result-details.php" class="btn btn-primary">
      <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
      <span>Print Official Transcript</span>
    </a>
    <button onclick="window.print()" class="btn btn-sm btn-outline no-print">
      <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
      <span>Print</span>
    </button>
  </div>
</div>

<!-- CGPA Summary Card -->
<div class="card" style="background:linear-gradient(135deg,#0A2540 0%,#1E40AF 100%);color:#FFF;border:none;margin-bottom:1.75rem;">
  <div class="card-body" style="padding:1.75rem 2rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1.5rem;">
    <div>
      <div style="font-size:0.8rem;text-transform:uppercase;letter-spacing:0.08em;color:#93C5FD;font-weight:700;">Academic Performance Summary</div>
      <div style="font-size:1.1rem;font-weight:800;color:#FFF;margin:0.3rem 0 0.2rem;"><?= e($student['first_name'] . ' ' . $student['last_name']) ?></div>
      <div style="font-size:0.85rem;color:#E2E8F0;"><?= e($student['matric_no']) ?> &bull; <?= e($student['prog_name']) ?> &bull; <?= e($student['dept_name']) ?></div>
    </div>
    <div style="display:flex;gap:2.5rem;flex-wrap:wrap;">
      <div style="text-align:center;">
        <div style="font-size:2.2rem;font-weight:900;color:#FFF;line-height:1;"><?= number_format($cgpaData['cgpa'], 2) ?></div>
        <div style="font-size:0.75rem;color:#93C5FD;text-transform:uppercase;letter-spacing:0.06em;margin-top:4px;">CGPA</div>
      </div>
      <div style="text-align:center;">
        <div style="font-size:2.2rem;font-weight:900;color:#FFF;line-height:1;"><?= (int)$cgpaData['total_units'] ?></div>
        <div style="font-size:0.75rem;color:#93C5FD;text-transform:uppercase;letter-spacing:0.06em;margin-top:4px;">Total Units</div>
      </div>
      <div style="text-align:center;">
        <div style="font-size:1.5rem;font-weight:900;color:#FFF;line-height:1;margin-top:0.35rem;"><?= e($cgpaData['classification']) ?></div>
        <div style="font-size:0.75rem;color:#93C5FD;text-transform:uppercase;letter-spacing:0.06em;margin-top:4px;">Classification</div>
      </div>
    </div>
  </div>
</div>

<?php if (empty($allResults)): ?>
  <div class="card">
    <div class="card-body" style="text-align:center;padding:3rem;">
      <svg viewBox="0 0 24 24" width="64" height="64" fill="none" stroke="var(--text-light)" stroke-width="1.5" style="margin-bottom:1rem;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
      <h3 style="font-size:1.1rem;font-weight:700;color:var(--text-muted);margin:0 0 0.5rem;">No Approved Results Available</h3>
      <p style="font-size:0.9rem;color:var(--text-light);margin:0;">Academic results will appear here once lecturers have submitted scores and the registry has approved them.</p>
    </div>
  </div>
<?php else: ?>

  <?php foreach ($grouped as $skey => $semesters):
    [, $sessionName] = explode('|', $skey, 2);
    $sessionId = (int)explode('|', $skey)[0];
  ?>
    <div style="margin-bottom:2rem;">
      <div style="font-size:1.05rem;font-weight:800;color:var(--color-primary);margin-bottom:1rem;padding-bottom:0.5rem;border-bottom:2px solid var(--border-color);display:flex;align-items:center;gap:0.5rem;">
        <svg viewBox="0 0 24 24" style="width:18px;height:18px;flex-shrink:0;"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
        <?= e($sessionName) ?> Academic Session
      </div>

      <?php foreach ($semesters as $smkey => $results):
        [, $semesterName] = explode('|', $smkey, 2);
        $semesterId = (int)explode('|', $smkey)[0];
        $gpaData = computeStudentGPA($studentId, $sessionId, $semesterId);
      ?>
        <div class="card" style="margin-bottom:1.25rem;">
          <div class="card-header">
            <div>
              <div class="card-title"><?= e($semesterName) ?></div>
              <div class="card-subtitle"><?= count($results) ?> Course(s) &bull; <?= (int)$gpaData['total_units'] ?> Credit Units</div>
            </div>
            <div style="text-align:right;">
              <div style="font-size:0.75rem;text-transform:uppercase;letter-spacing:0.06em;color:var(--text-muted);">Semester GPA</div>
              <div style="font-size:1.5rem;font-weight:900;color:<?= $gpaData['gpa'] >= 3.0 ? 'var(--color-success)' : ($gpaData['gpa'] >= 2.0 ? 'var(--color-warning)' : 'var(--color-danger)') ?>;"><?= number_format($gpaData['gpa'], 2) ?></div>
            </div>
          </div>
          <div class="table-responsive">
            <table class="table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Course Code</th>
                  <th>Course Title</th>
                  <th>Units</th>
                  <th>CA (40)</th>
                  <th>Exam (60)</th>
                  <th>Total (%)</th>
                  <th>Grade</th>
                  <th>Grade Point</th>
                  <th>Quality Points</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($results as $i => $r): ?>
                <tr>
                  <td><?= $i + 1 ?></td>
                  <td><strong style="color:var(--color-primary);"><?= e($r['course_code']) ?></strong></td>
                  <td><?= e($r['course_title']) ?></td>
                  <td style="text-align:center;font-weight:700;"><?= (int)$r['course_unit'] ?></td>
                  <td style="text-align:center;"><?= number_format($r['ca_score'], 1) ?></td>
                  <td style="text-align:center;"><?= number_format($r['exam_score'], 1) ?></td>
                  <td style="text-align:center;">
                    <strong style="font-size:1rem;color:<?= $r['total_score'] >= 50 ? 'var(--color-success)' : 'var(--color-danger)' ?>;"><?= number_format($r['total_score'], 1) ?></strong>
                  </td>
                  <td style="text-align:center;">
                    <span class="badge <?= $r['grade'] === 'F' ? 'badge-danger' : 'badge-primary' ?>"><?= e($r['grade']) ?></span>
                  </td>
                  <td style="text-align:center;"><?= number_format($r['grade_point'], 2) ?></td>
                  <td style="text-align:center;font-weight:700;"><?= number_format($r['quality_points'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot style="background:var(--bg-alt);">
                <tr style="font-weight:700;">
                  <td colspan="3" style="text-align:right;padding-right:1rem;">Semester Summary:</td>
                  <td style="text-align:center;"><?= (int)$gpaData['total_units'] ?></td>
                  <td colspan="5" style="text-align:right;padding-right:1rem;">Total Quality Points:</td>
                  <td style="text-align:center;font-size:1.05rem;color:var(--color-primary);"><?= number_format($gpaData['total_qp'], 2) ?></td>
                </tr>
                <tr style="background:#EFF6FF;">
                  <td colspan="9" style="text-align:right;padding-right:1rem;font-weight:800;color:var(--color-primary);">Semester GPA:</td>
                  <td style="text-align:center;font-size:1.1rem;font-weight:900;color:var(--color-primary);"><?= number_format($gpaData['gpa'], 2) ?></td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>

  <!-- CGPA Footer Summary -->
  <div class="card" style="background:linear-gradient(135deg,#F0F9FF 0%,#E0F2FE 100%);border-color:#BAE6FD;">
    <div class="card-body" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1.25rem;padding:1.5rem 2rem;">
      <div>
        <div style="font-size:0.8rem;text-transform:uppercase;letter-spacing:0.06em;color:var(--color-secondary);font-weight:700;">Cumulative Academic Performance</div>
        <div style="font-size:0.9rem;color:var(--text-muted);margin-top:4px;">Total Quality Points: <strong><?= number_format($cgpaData['total_qp'], 2) ?></strong> &bull; Total Units: <strong><?= (int)$cgpaData['total_units'] ?></strong></div>
      </div>
      <div style="display:flex;align-items:center;gap:1rem;">
        <div style="text-align:center;">
          <div style="font-size:2.5rem;font-weight:900;color:var(--color-primary);"><?= number_format($cgpaData['cgpa'], 2) ?></div>
          <div style="font-size:0.75rem;text-transform:uppercase;color:var(--text-muted);letter-spacing:0.06em;">CGPA</div>
        </div>
        <div style="padding:0.5rem 1rem;border-radius:var(--border-radius-sm);background:<?= $cgpaData['cgpa'] >= 3.5 ? 'var(--color-success-bg)' : ($cgpaData['cgpa'] >= 2.0 ? 'var(--color-warning-bg,#FFF7ED)' : 'var(--color-danger-bg)') ?>;color:<?= $cgpaData['cgpa'] >= 3.5 ? 'var(--color-success)' : ($cgpaData['cgpa'] >= 2.0 ? 'var(--color-warning)' : 'var(--color-danger)') ?>;font-weight:800;">
          <?= e($cgpaData['classification']) ?>
        </div>
      </div>
    </div>
  </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
