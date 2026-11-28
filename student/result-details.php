<?php
/**
 * Student Official Academic Transcript (Printable)
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Official Academic Transcript';
require_once __DIR__ . '/../includes/header.php';
requireRole('student');

$db = getDBConnection();
$user = getCurrentUser();
$student = $user['profile'] ?? [];
$studentId = (int)($student['id'] ?? 0);

// All approved results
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

$grouped = [];
foreach ($allResults as $r) {
    $skey = $r['session_id'] . '|' . $r['session_name'];
    $smkey = $r['semester_id'] . '|' . $r['semester_name'];
    $grouped[$skey][$smkey][] = $r;
}

$cgpaData = computeStudentCGPA($studentId);
$instName = getSystemSetting('institution_name', 'Nigerian Institute of Leather and Science Technology');
$instAbbr = getSystemSetting('institution_abbr', 'NILEST');
?>

<!-- Action Buttons (no-print) -->
<div class="no-print" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Official Academic Transcript</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Printable official transcript — click print to get the formatted document</p>
  </div>
  <div style="display:flex;gap:0.75rem;">
    <a href="<?= APP_URL ?>/student/results.php" class="btn btn-sm btn-outline">Back to Results</a>
    <button onclick="window.print()" class="btn btn-primary">
      <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
      <span>Print Transcript</span>
    </button>
  </div>
</div>

<!-- Printable Transcript -->
<div id="transcript" style="background:#FFFFFF;padding:0;font-family:Georgia,serif;">

  <!-- Institute Header -->
  <div style="text-align:center;border-bottom:3px double #0A2540;padding-bottom:1.5rem;margin-bottom:1.5rem;">
    <div style="font-size:0.95rem;color:#374151;letter-spacing:0.06em;">FEDERAL GOVERNMENT OF NIGERIA</div>
    <div style="font-size:1.5rem;font-weight:900;color:#0A2540;margin:0.25rem 0;letter-spacing:0.03em;"><?= e($instName) ?></div>
    <div style="font-size:0.85rem;color:#6B7280;"><?= e($instAbbr) ?> &mdash; Zaria, Kaduna State</div>
    <div style="margin-top:0.75rem;font-size:1rem;font-weight:800;color:#1E40AF;text-transform:uppercase;letter-spacing:0.08em;">OFFICIAL ACADEMIC TRANSCRIPT</div>
  </div>

  <!-- Student Bio-Data -->
  <div style="margin-bottom:1.5rem;">
    <table style="width:100%;border-collapse:collapse;font-size:0.88rem;">
      <tr style="background:#F0F4FF;">
        <td style="padding:7px 12px;font-weight:700;color:#374151;border:1px solid #CBD5E1;width:22%;">Full Name</td>
        <td style="padding:7px 12px;border:1px solid #CBD5E1;font-weight:600;"><?= e($student['first_name'] . ' ' . ($student['middle_name'] ? $student['middle_name'] . ' ' : '') . $student['last_name']) ?></td>
        <td style="padding:7px 12px;font-weight:700;color:#374151;border:1px solid #CBD5E1;width:22%;">Matric Number</td>
        <td style="padding:7px 12px;border:1px solid #CBD5E1;font-weight:600;"><?= e($student['matric_no']) ?></td>
      </tr>
      <tr>
        <td style="padding:7px 12px;font-weight:700;color:#374151;border:1px solid #CBD5E1;">Department</td>
        <td style="padding:7px 12px;border:1px solid #CBD5E1;"><?= e($student['dept_name']) ?></td>
        <td style="padding:7px 12px;font-weight:700;color:#374151;border:1px solid #CBD5E1;">Programme</td>
        <td style="padding:7px 12px;border:1px solid #CBD5E1;"><?= e($student['prog_name']) ?></td>
      </tr>
      <tr style="background:#F0F4FF;">
        <td style="padding:7px 12px;font-weight:700;color:#374151;border:1px solid #CBD5E1;">Academic Level</td>
        <td style="padding:7px 12px;border:1px solid #CBD5E1;"><?= e($student['level_name']) ?></td>
        <td style="padding:7px 12px;font-weight:700;color:#374151;border:1px solid #CBD5E1;">Date of Issue</td>
        <td style="padding:7px 12px;border:1px solid #CBD5E1;"><?= date('d F Y') ?></td>
      </tr>
    </table>
  </div>

  <!-- CGPA Summary Banner -->
  <div style="background:#0A2540;color:#FFF;padding:0.75rem 1rem;border-radius:4px;margin-bottom:1.5rem;display:flex;justify-content:space-between;align-items:center;font-size:0.88rem;">
    <span>Cumulative GPA (CGPA): <strong style="font-size:1.1rem;"><?= number_format($cgpaData['cgpa'], 2) ?></strong></span>
    <span>Total Credit Units Earned: <strong><?= (int)$cgpaData['total_units'] ?></strong></span>
    <span>Classification: <strong><?= e($cgpaData['classification']) ?></strong></span>
  </div>

  <?php if (empty($allResults)): ?>
    <div style="text-align:center;padding:2rem;color:#9CA3AF;font-style:italic;">No approved academic results on record.</div>
  <?php else: ?>

    <?php foreach ($grouped as $skey => $semesters):
      [, $sessionName] = explode('|', $skey, 2);
      $sessionId = (int)explode('|', $skey)[0];
    ?>
      <div style="margin-bottom:1.5rem;">
        <div style="font-size:0.95rem;font-weight:800;color:#0A2540;border-bottom:2px solid #0A2540;padding-bottom:0.3rem;margin-bottom:0.75rem;">
          <?= e($sessionName) ?> Academic Session
        </div>

        <?php foreach ($semesters as $smkey => $results):
          [, $semesterName] = explode('|', $smkey, 2);
          $semesterId = (int)explode('|', $smkey)[0];
          $gpaData = computeStudentGPA($studentId, $sessionId, $semesterId);
        ?>
          <div style="margin-bottom:1rem;">
            <div style="font-size:0.85rem;font-weight:700;color:#374151;margin-bottom:0.4rem;"><?= e($semesterName) ?></div>
            <table style="width:100%;border-collapse:collapse;font-size:0.82rem;">
              <thead>
                <tr style="background:#1E3A5F;color:#FFF;">
                  <th style="padding:5px 10px;text-align:left;border:1px solid #CBD5E1;">#</th>
                  <th style="padding:5px 10px;text-align:left;border:1px solid #CBD5E1;">Course Code</th>
                  <th style="padding:5px 10px;text-align:left;border:1px solid #CBD5E1;">Course Title</th>
                  <th style="padding:5px 10px;text-align:center;border:1px solid #CBD5E1;">Units</th>
                  <th style="padding:5px 10px;text-align:center;border:1px solid #CBD5E1;">CA</th>
                  <th style="padding:5px 10px;text-align:center;border:1px solid #CBD5E1;">Exam</th>
                  <th style="padding:5px 10px;text-align:center;border:1px solid #CBD5E1;">Total</th>
                  <th style="padding:5px 10px;text-align:center;border:1px solid #CBD5E1;">Grade</th>
                  <th style="padding:5px 10px;text-align:center;border:1px solid #CBD5E1;">GP</th>
                  <th style="padding:5px 10px;text-align:center;border:1px solid #CBD5E1;">QP</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($results as $i => $r): ?>
                <tr style="<?= $i % 2 === 0 ? 'background:#F8FAFC;' : '' ?>">
                  <td style="padding:5px 10px;border:1px solid #CBD5E1;"><?= $i + 1 ?></td>
                  <td style="padding:5px 10px;border:1px solid #CBD5E1;font-weight:700;"><?= e($r['course_code']) ?></td>
                  <td style="padding:5px 10px;border:1px solid #CBD5E1;"><?= e($r['course_title']) ?></td>
                  <td style="padding:5px 10px;border:1px solid #CBD5E1;text-align:center;"><?= (int)$r['course_unit'] ?></td>
                  <td style="padding:5px 10px;border:1px solid #CBD5E1;text-align:center;"><?= number_format($r['ca_score'], 1) ?></td>
                  <td style="padding:5px 10px;border:1px solid #CBD5E1;text-align:center;"><?= number_format($r['exam_score'], 1) ?></td>
                  <td style="padding:5px 10px;border:1px solid #CBD5E1;text-align:center;font-weight:700;"><?= number_format($r['total_score'], 1) ?></td>
                  <td style="padding:5px 10px;border:1px solid #CBD5E1;text-align:center;font-weight:800;color:<?= $r['grade'] === 'F' ? '#DC2626' : '#0A2540' ?>;"><?= e($r['grade']) ?></td>
                  <td style="padding:5px 10px;border:1px solid #CBD5E1;text-align:center;"><?= number_format($r['grade_point'], 2) ?></td>
                  <td style="padding:5px 10px;border:1px solid #CBD5E1;text-align:center;font-weight:700;"><?= number_format($r['quality_points'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr style="background:#EFF6FF;">
                  <td colspan="3" style="padding:5px 10px;border:1px solid #CBD5E1;font-weight:700;text-align:right;">Semester Total:</td>
                  <td style="padding:5px 10px;border:1px solid #CBD5E1;text-align:center;font-weight:700;"><?= (int)$gpaData['total_units'] ?></td>
                  <td colspan="5" style="padding:5px 10px;border:1px solid #CBD5E1;text-align:right;font-weight:700;">Semester GPA:</td>
                  <td style="padding:5px 10px;border:1px solid #CBD5E1;text-align:center;font-weight:900;font-size:0.95rem;color:#0A2540;"><?= number_format($gpaData['gpa'], 2) ?></td>
                </tr>
              </tfoot>
            </table>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>

    <!-- Final CGPA Row -->
    <div style="border:2px solid #0A2540;padding:0.75rem 1rem;border-radius:4px;text-align:right;font-size:0.9rem;font-weight:700;color:#0A2540;margin-bottom:2rem;">
      Cumulative GPA (CGPA): 
      <span style="font-size:1.3rem;margin-left:0.5rem;"><?= number_format($cgpaData['cgpa'], 2) ?></span>
      &mdash;
      <span style="color:#1E40AF;"><?= e($cgpaData['classification']) ?></span>
    </div>

  <?php endif; ?>

  <!-- Grading Key -->
  <div style="margin-bottom:2rem;">
    <div style="font-size:0.8rem;font-weight:700;color:#374151;margin-bottom:0.4rem;text-transform:uppercase;">Grading Scale Key:</div>
    <?php
    $scales = $db->query("SELECT * FROM grading_scales WHERE is_active = 1 ORDER BY min_score DESC")->fetchAll();
    if ($scales): ?>
    <table style="width:100%;border-collapse:collapse;font-size:0.78rem;">
      <tr>
        <?php foreach ($scales as $gs): ?>
        <td style="border:1px solid #CBD5E1;padding:4px 8px;text-align:center;">
          <strong><?= e($gs['grade_letter']) ?></strong><br>
          <span style="color:#6B7280;"><?= (int)$gs['min_score'] ?>–<?= (int)$gs['max_score'] ?>%</span><br>
          <span style="font-size:0.72rem;color:#9CA3AF;"><?= e($gs['description']) ?></span>
        </td>
        <?php endforeach; ?>
      </tr>
    </table>
    <?php endif; ?>
  </div>

  <!-- Signature Block -->
  <div style="display:flex;justify-content:space-between;margin-top:2rem;padding-top:1.5rem;border-top:1px solid #CBD5E1;gap:2rem;">
    <div style="text-align:center;flex:1;">
      <div style="border-bottom:1px solid #374151;min-height:45px;margin-bottom:0.4rem;"></div>
      <div style="font-size:0.78rem;font-weight:700;color:#374151;">Registrar</div>
      <div style="font-size:0.72rem;color:#6B7280;"><?= e($instName) ?></div>
    </div>
    <div style="text-align:center;flex:1;">
      <div style="border-bottom:1px solid #374151;min-height:45px;margin-bottom:0.4rem;"></div>
      <div style="font-size:0.78rem;font-weight:700;color:#374151;">Head of Department</div>
      <div style="font-size:0.72rem;color:#6B7280;"><?= e($student['dept_name']) ?></div>
    </div>
    <div style="text-align:center;flex:1;">
      <div style="border-bottom:1px solid #374151;min-height:45px;margin-bottom:0.4rem;"></div>
      <div style="font-size:0.78rem;font-weight:700;color:#374151;">Date of Issue</div>
      <div style="font-size:0.72rem;color:#6B7280;"><?= date('d F Y') ?></div>
    </div>
  </div>
  <div style="text-align:center;margin-top:1rem;font-size:0.72rem;color:#9CA3AF;">
    This transcript is an official record of <?= e($instName) ?> and is issued through the NILEST Clearance &amp; Results Information System.
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
