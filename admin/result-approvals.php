<?php
/**
 * Administrator Result Submissions & Approval Review
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Submitted Course Result Approvals';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$db = getDBConnection();

$sql = "SELECT ra.*, c.course_code, c.course_title, c.course_unit, d.name AS dept_name,
               CONCAT(l.first_name, ' ', l.last_name) AS lecturer_name, l.staff_no,
               ses.session_name, sm.semester_name, u.username AS reviewer_name 
        FROM result_approvals ra 
        JOIN courses c ON ra.course_id = c.id 
        JOIN departments d ON c.department_id = d.id 
        JOIN lecturers l ON ra.lecturer_id = l.id 
        JOIN academic_sessions ses ON ra.session_id = ses.id 
        JOIN semesters sm ON ra.semester_id = sm.id 
        LEFT JOIN users u ON ra.approved_by = u.id 
        ORDER BY ra.submitted_at DESC";
$approvals = $db->query($sql)->fetchAll();
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Academic Result Review & Publishing</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Vetting course submissions from lecturers before releasing to student portal</p>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Course</th>
          <th>Lecturer</th>
          <th>Session / Term</th>
          <th>Department</th>
          <th>Student Count</th>
          <th>Submission Status</th>
          <th>Submitted Date</th>
          <th style="text-align:right;">Administrative Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($approvals)): ?>
          <tr><td colspan="8" class="text-center" style="padding:2rem;color:var(--text-muted);">No result submissions pending review.</td></tr>
        <?php else: ?>
          <?php foreach ($approvals as $ap): ?>
            <tr>
              <td>
                <strong style="color:var(--color-primary);"><?= e($ap['course_code']) ?></strong><br>
                <small style="color:var(--text-muted);"><?= e($ap['course_title']) ?> (<?= (int)$ap['course_unit'] ?> Units)</small>
              </td>
              <td>
                <strong><?= e($ap['lecturer_name']) ?></strong><br>
                <small style="color:var(--text-muted);"><?= e($ap['staff_no']) ?></small>
              </td>
              <td>
                <?= e($ap['session_name']) ?><br>
                <small style="color:var(--text-muted);"><?= e($ap['semester_name']) ?></small>
              </td>
              <td><?= e($ap['dept_name']) ?></td>
              <td><span class="badge badge-secondary"><?= (int)$ap['total_students'] ?> Enrolled</span></td>
              <td>
                <?= renderStatusBadge($ap['status']) ?>
                <?php if ($ap['status'] === 'rejected' && $ap['rejection_reason']): ?>
                  <div style="font-size:0.75rem;color:var(--color-danger);margin-top:4px;">
                    <strong>Reason:</strong> <?= e($ap['rejection_reason']) ?>
                  </div>
                <?php elseif ($ap['status'] === 'approved' && $ap['reviewer_name']): ?>
                  <div style="font-size:0.72rem;color:var(--text-muted);margin-top:2px;">
                    by <?= e($ap['reviewer_name']) ?> on <?= formatDate($ap['reviewed_at']) ?>
                  </div>
                <?php endif; ?>
              </td>
              <td><?= formatDate($ap['submitted_at'], true) ?></td>
              <td style="text-align:right;">
                <?php if ($ap['status'] === 'pending'): ?>
                  <div class="btn-group">
                    <!-- Approve Button -->
                    <form action="<?= APP_URL ?>/actions/result-actions.php?action=admin_review" method="POST" style="display:inline;" onsubmit="return submitWithConfirm(this, 'Approve and publish results for <?= e($ap['course_code']) ?>? They will become immediately visible to all students.');">
                      <?php csrfField(); ?>
                      <input type="hidden" name="approval_id" value="<?= $ap['id'] ?>">
                      <input type="hidden" name="status" value="approved">
                      <button type="submit" class="btn btn-sm btn-success">
                        Approve & Publish
                      </button>
                    </form>

                    <!-- Reject Button -->
                    <button type="button" class="btn btn-sm btn-outline-danger" 
                            onclick="openRejectModal(<?= $ap['id'] ?>, '<?= e($ap['course_code']) ?>')">
                      Reject
                    </button>
                  </div>
                <?php else: ?>
                  <span style="font-size:0.8rem;color:var(--text-muted);">Processed</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Reject Modal -->
<div class="modal-overlay" id="rejectResultModal">
  <div class="modal-dialog">
    <div class="modal-header">
      <h3 class="modal-title">Reject Submitted Course Result</h3>
      <button type="button" class="modal-close-btn" data-modal-close aria-label="Close">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
      </button>
    </div>
    <form action="<?= APP_URL ?>/actions/result-actions.php?action=admin_review" method="POST" data-validate>
      <?php csrfField(); ?>
      <input type="hidden" name="approval_id" id="modal_reject_id" value="0">
      <input type="hidden" name="status" value="rejected">

      <div class="modal-body">
        <p style="font-size:0.88rem;color:var(--text-muted);margin-bottom:1rem;">
          Please state the reason for rejecting course results for <strong id="modal_reject_course"></strong>. The lecturer will be notified to review and re-enter scores.
        </p>

        <div class="form-group">
          <label class="form-label">Reason / Correction Notes <span class="required">*</span></label>
          <textarea name="rejection_reason" class="form-control" rows="3" required placeholder="e.g. CA scores exceed institutional 40% cap, or missing examination scores for 3 students..."></textarea>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-danger">Confirm Rejection</button>
      </div>
    </form>
  </div>
</div>

<script>
function openRejectModal(id, courseCode) {
  document.getElementById('modal_reject_id').value = id;
  document.getElementById('modal_reject_course').textContent = courseCode;
  document.getElementById('rejectResultModal').classList.add('active');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
