<?php
/**
 * Clearance Officer — Review Student Details & Approve/Reject
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Review Clearance Request';
require_once __DIR__ . '/../includes/header.php';
requireRole('officer');

$db = getDBConnection();
$user = getCurrentUser();
$officer = $user['profile'] ?? [];
$officerId = (int)($officer['id'] ?? 0);
$unitId = (int)($officer['unit_id'] ?? 0);

$chId = (int)($_GET['ch_id'] ?? 0);
if (!$chId) {
    redirectWithMessage(APP_URL . '/officer/requests.php', 'error', 'Invalid request ID.');
}

// Fetch clearance history record (must belong to this unit)
$chStmt = $db->prepare("SELECT ch.*, cr.id AS request_id, cr.student_id, cr.submitted_at,
                                cr.student_note, cr.overall_status, cr.session_id,
                                cu.unit_name, cu.unit_code, cu.requirement_details, cu.description AS unit_desc,
                                ses.session_name
                         FROM clearance_history ch
                         JOIN clearance_requests cr ON ch.request_id = cr.id
                         JOIN clearance_units cu ON ch.unit_id = cu.id
                         LEFT JOIN academic_sessions ses ON cr.session_id = ses.id
                         WHERE ch.id = ? AND ch.unit_id = ?");
$chStmt->execute([$chId, $unitId]);
$ch = $chStmt->fetch();

if (!$ch) {
    redirectWithMessage(APP_URL . '/officer/requests.php', 'error', 'Clearance record not found or does not belong to your unit.');
}

// Get student full profile
$sStmt = $db->prepare("SELECT s.*, d.name AS dept_name, p.name AS prog_name, l.level_name, l.level_code
                        FROM students s
                        LEFT JOIN departments d ON s.department_id = d.id
                        LEFT JOIN programmes p ON s.programme_id = p.id
                        LEFT JOIN academic_levels l ON s.level_id = l.id
                        WHERE s.id = ?");
$sStmt->execute([$ch['student_id']]);
$student = $sStmt->fetch();

// Get student's approved results (brief overview)
$rStmt = $db->prepare("SELECT r.*, c.course_code, c.course_title, c.course_unit, sem.semester_name
                        FROM results r
                        JOIN courses c ON r.course_id = c.id
                        JOIN semesters sem ON r.semester_id = sem.id
                        WHERE r.student_id = ? AND r.is_approved = 1
                        ORDER BY r.id DESC LIMIT 10");
$rStmt->execute([$ch['student_id']]);
$results = $rStmt->fetchAll();

// CGPA
$cgpaData = computeStudentCGPA((int)$ch['student_id']);

// All clearance history for this request
$allUnitsStmt = $db->prepare("SELECT ch2.*, cu.unit_name, cu.unit_code
                               FROM clearance_history ch2
                               JOIN clearance_units cu ON ch2.unit_id = cu.id
                               WHERE ch2.request_id = ?
                               ORDER BY cu.display_order");
$allUnitsStmt->execute([$ch['request_id']]);
$allUnitsStatus = $allUnitsStmt->fetchAll();

$canProcess = ($ch['status'] === 'pending');
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Review Clearance Request</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">
      <?= e($officer['unit_name']) ?> (<?= e($officer['unit_code']) ?>) &bull; 
      Request #CR-<?= str_pad($ch['request_id'], 5, '0', STR_PAD_LEFT) ?>
    </p>
  </div>
  <div style="display:flex;gap:0.75rem;">
    <a href="<?= APP_URL ?>/officer/requests.php" class="btn btn-outline">
      <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"></polyline></svg>
      <span>Back to Queue</span>
    </a>
    <button onclick="window.print()" class="btn btn-sm btn-outline no-print">
      <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
      <span>Print</span>
    </button>
  </div>
</div>

<!-- Status Alert -->
<?php if (!$canProcess): ?>
<div class="card" style="background:<?= $ch['status'] === 'approved' ? '#ECFDF5' : '#FEF2F2' ?>;border-color:<?= $ch['status'] === 'approved' ? '#A7F3D0' : '#FECACA' ?>;margin-bottom:1.25rem;">
  <div class="card-body" style="display:flex;align-items:center;gap:1rem;padding:1rem 1.5rem;">
    <strong style="color:<?= $ch['status'] === 'approved' ? '#065F46' : '#991B1B' ?>;">
      This request has already been <?= strtoupper(e($ch['status'])) ?> by your unit.
    </strong>
    <?php if ($ch['remarks']): ?>
      <span style="font-size:0.85rem;color:var(--text-muted);">Remarks: <?= e($ch['remarks']) ?></span>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">

  <!-- Student Bio-Data -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">Student Information</div>
      <div><?= renderStatusBadge($ch['overall_status']) ?></div>
    </div>
    <div class="card-body">
      <table style="width:100%;font-size:0.88rem;border-collapse:collapse;">
        <?php $rows = [
          ['Matric Number', e($student['matric_no'])],
          ['Full Name', e($student['first_name'] . ' ' . ($student['middle_name'] ? $student['middle_name'] . ' ' : '') . $student['last_name'])],
          ['Gender', e(ucfirst($student['gender'] ?? '—'))],
          ['Date of Birth', formatDate($student['date_of_birth'])],
          ['Phone', e($student['phone'] ?? '—')],
          ['Email', e($student['email'] ?? '—')],
          ['Department', e($student['dept_name'])],
          ['Programme', e($student['prog_name'])],
          ['Level', e($student['level_code'])],
          ['Session', e($ch['session_name'])],
          ['Application Submitted', formatDate($ch['submitted_at'], true)],
        ];
        foreach ($rows as [$label, $val]): ?>
        <tr>
          <td style="padding:5px 10px;font-weight:700;color:var(--text-muted);width:40%;border-bottom:1px solid var(--border-color);"><?= $label ?></td>
          <td style="padding:5px 10px;border-bottom:1px solid var(--border-color);"><?= $val ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if ($student['cgpa'] ?? false || true): ?>
        <tr>
          <td style="padding:5px 10px;font-weight:700;color:var(--text-muted);border-bottom:1px solid var(--border-color);">CGPA</td>
          <td style="padding:5px 10px;border-bottom:1px solid var(--border-color);">
            <strong style="color:var(--color-primary);"><?= number_format($cgpaData['cgpa'], 2) ?></strong>
            <span style="font-size:0.8rem;color:var(--text-muted);margin-left:4px;"><?= e($cgpaData['classification']) ?></span>
          </td>
        </tr>
        <?php endif; ?>
        <?php if ($ch['student_note']): ?>
        <tr>
          <td style="padding:5px 10px;font-weight:700;color:var(--text-muted);">Student Note</td>
          <td style="padding:5px 10px;font-style:italic;"><?= e($ch['student_note']) ?></td>
        </tr>
        <?php endif; ?>
      </table>
    </div>
  </div>

  <!-- Right Column: Unit Status + Action Form -->
  <div>
    <!-- Overall Clearance Progress -->
    <div class="card" style="margin-bottom:1.25rem;">
      <div class="card-header">
        <div class="card-title" style="font-size:0.9rem;">Overall Clearance Progress</div>
      </div>
      <div class="card-body" style="padding:1rem 1.5rem;">
        <div style="display:flex;flex-direction:column;gap:0.5rem;">
          <?php foreach ($allUnitsStatus as $u): ?>
          <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.85rem;">
            <span><?= e($u['unit_code']) ?> — <?= e($u['unit_name']) ?></span>
            <span><?= renderStatusBadge($u['status']) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Action Form -->
    <?php if ($canProcess): ?>
    <div class="card">
      <div class="card-header" style="background:var(--bg-alt);">
        <div class="card-title">Process This Clearance</div>
      </div>
      <form action="<?= APP_URL ?>/actions/clearance-actions.php?action=officer_action" method="POST" data-validate>
        <?php csrfField(); ?>
        <input type="hidden" name="ch_id" value="<?= (int)$chId ?>">
        <input type="hidden" name="request_id" value="<?= (int)$ch['request_id'] ?>">
        <input type="hidden" name="unit_id" value="<?= (int)$unitId ?>">
        <input type="hidden" name="officer_id" value="<?= (int)$officerId ?>">

        <div class="card-body">
          <!-- Requirements Reminder -->
          <div style="background:var(--bg-alt);border-radius:var(--border-radius-sm);padding:0.75rem 1rem;margin-bottom:1.25rem;font-size:0.85rem;">
            <strong style="color:var(--color-primary);">Unit Requirements:</strong>
            <div style="color:var(--text-muted);margin-top:0.3rem;line-height:1.5;"><?= e($ch['requirement_details'] ?: $ch['unit_desc']) ?></div>
          </div>

          <div class="form-group">
            <label class="form-label">Your Decision <span class="required">*</span></label>
            <div style="display:flex;gap:1rem;">
              <label style="display:flex;align-items:center;gap:0.5rem;cursor:pointer;padding:0.75rem 1.25rem;border:2px solid var(--border-color);border-radius:var(--border-radius-sm);flex:1;transition:border-color 0.2s;" id="approveLabel">
                <input type="radio" name="decision" value="approved" required onchange="document.getElementById('approveLabel').style.borderColor='var(--color-success)';document.getElementById('rejectLabel').style.borderColor='var(--border-color)';document.getElementById('rejectRemarksWrap').style.display='none';document.getElementById('remarks').removeAttribute('required');">
                <span style="font-weight:700;color:var(--color-success);">
                  <svg viewBox="0 0 24 24" style="width:16px;height:16px;display:inline;vertical-align:middle;margin-right:4px;"><polyline points="20 6 9 17 4 12"></polyline></svg>
                  Approve
                </span>
              </label>
              <label style="display:flex;align-items:center;gap:0.5rem;cursor:pointer;padding:0.75rem 1.25rem;border:2px solid var(--border-color);border-radius:var(--border-radius-sm);flex:1;transition:border-color 0.2s;" id="rejectLabel">
                <input type="radio" name="decision" value="rejected" onchange="document.getElementById('rejectLabel').style.borderColor='var(--color-danger)';document.getElementById('approveLabel').style.borderColor='var(--border-color)';document.getElementById('rejectRemarksWrap').style.display='block';document.getElementById('remarks').setAttribute('required','required');">
                <span style="font-weight:700;color:var(--color-danger);">
                  <svg viewBox="0 0 24 24" style="width:16px;height:16px;display:inline;vertical-align:middle;margin-right:4px;"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                  Reject
                </span>
              </label>
            </div>
          </div>

          <div class="form-group" id="rejectRemarksWrap" style="display:none;">
            <label class="form-label" for="remarks">Reason for Rejection <span class="required">*</span></label>
            <textarea name="remarks" id="remarks" class="form-control" rows="3" placeholder="Explain why this clearance is being rejected (e.g. outstanding library fine, unreturned equipment, unpaid fees, etc.)..."></textarea>
            <div class="form-hint">The student will see this reason. Be specific and constructive.</div>
          </div>

          <div class="form-group" id="approveRemarksWrap">
            <label class="form-label" for="approve_remarks">Remarks (Optional — for Approval)</label>
            <textarea name="approve_remarks" id="approve_remarks" class="form-control" rows="2" placeholder="Optional note for the student or admin..."></textarea>
          </div>
        </div>

        <div class="card-body" style="border-top:1px solid var(--border-color);display:flex;justify-content:flex-end;gap:0.75rem;padding:1rem 1.5rem;">
          <a href="<?= APP_URL ?>/officer/requests.php" class="btn btn-outline">Cancel</a>
          <button type="submit" class="btn btn-primary">
            <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
            <span>Submit Decision</span>
          </button>
        </div>
      </form>
    </div>
    <?php else: ?>
    <div class="card">
      <div class="card-body" style="text-align:center;padding:2rem;">
        <?= renderStatusBadge($ch['status']) ?>
        <div style="margin-top:1rem;font-size:0.9rem;color:var(--text-muted);">
          This request was processed on <?= formatDate($ch['processed_at'], true) ?>.
          <?php if ($ch['remarks']): ?>
            <div style="margin-top:0.5rem;padding:0.5rem 1rem;background:var(--bg-alt);border-radius:4px;font-style:italic;">"<?= e($ch['remarks']) ?>"</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Student Results -->
<?php if (!empty($results)): ?>
<div class="card" style="margin-top:1.5rem;">
  <div class="card-header">
    <div class="card-title">Student Approved Academic Results</div>
  </div>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr><th>Course Code</th><th>Course Title</th><th>Units</th><th>Semester</th><th>CA</th><th>Exam</th><th>Total</th><th>Grade</th><th>QP</th></tr>
      </thead>
      <tbody>
        <?php foreach ($results as $r): ?>
        <tr>
          <td><strong style="color:var(--color-primary);"><?= e($r['course_code']) ?></strong></td>
          <td><?= e($r['course_title']) ?></td>
          <td style="text-align:center;"><?= (int)$r['course_unit'] ?></td>
          <td style="font-size:0.82rem;"><?= e($r['semester_name']) ?></td>
          <td style="text-align:center;"><?= number_format($r['ca_score'], 1) ?></td>
          <td style="text-align:center;"><?= number_format($r['exam_score'], 1) ?></td>
          <td style="text-align:center;font-weight:700;"><?= number_format($r['total_score'], 1) ?></td>
          <td style="text-align:center;"><span class="badge <?= $r['grade'] === 'F' ? 'badge-danger' : 'badge-primary' ?>"><?= e($r['grade']) ?></span></td>
          <td style="text-align:center;"><?= number_format($r['quality_points'], 2) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
