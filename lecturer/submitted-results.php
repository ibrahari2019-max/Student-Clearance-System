<?php
/**
 * Lecturer — Submitted Results & Approval Status
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Submitted Results';
require_once __DIR__ . '/../includes/header.php';
requireRole('lecturer');

$db = getDBConnection();
$user = getCurrentUser();
$lecturer = $user['profile'] ?? [];
$lecturerId = (int)($lecturer['id'] ?? 0);

// Get all submissions
$stmt = $db->prepare("SELECT ra.*, c.course_code, c.course_title, c.course_unit,
                             ses.session_name, sem.semester_name,
                             d.name AS dept_name,
                             -- Count of students scored
                             (SELECT COUNT(DISTINCT r.student_id) FROM results r WHERE r.course_id = ra.course_id AND r.session_id = ra.session_id AND r.semester_id = ra.semester_id AND r.lecturer_id = ?) AS scored_students,
                             -- Reviewer info
                             u.username AS reviewer_username
                      FROM result_approvals ra
                      JOIN courses c ON ra.course_id = c.id
                      JOIN academic_sessions ses ON ra.session_id = ses.id
                      JOIN semesters sem ON ra.semester_id = sem.id
                      LEFT JOIN departments d ON c.department_id = d.id
                      LEFT JOIN users u ON ra.reviewed_by = u.id
                      WHERE ra.submitted_by = ?
                      ORDER BY ra.submitted_at DESC");
$stmt->execute([$lecturerId, $lecturerId]);
$submissions = $stmt->fetchAll();

$pendingCount = count(array_filter($submissions, fn($s) => $s['status'] === 'pending'));
$approvedCount = count(array_filter($submissions, fn($s) => $s['status'] === 'approved'));
$rejectedCount = count(array_filter($submissions, fn($s) => $s['status'] === 'rejected'));
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Submitted Results</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Track the approval status of your result submissions</p>
  </div>
  <a href="<?= APP_URL ?>/lecturer/enter-results.php" class="btn btn-primary">
    <svg viewBox="0 0 24 24"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
    <span>Enter New Results</span>
  </a>
</div>

<!-- Status Summary -->
<div class="metrics-grid" style="margin-bottom:1.5rem;">
  <div class="metric-card card-navy">
    <div class="metric-info">
      <span class="metric-title">Total Submissions</span>
      <span class="metric-value" data-count="<?= count($submissions) ?>"><?= count($submissions) ?></span>
      <span class="metric-subtitle">All Time</span>
    </div>
    <div class="metric-icon-wrap icon-navy">
      <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
    </div>
  </div>
  <div class="metric-card card-orange">
    <div class="metric-info">
      <span class="metric-title">Pending Review</span>
      <span class="metric-value" data-count="<?= $pendingCount ?>"><?= $pendingCount ?></span>
      <span class="metric-subtitle">Awaiting Admin</span>
    </div>
    <div class="metric-icon-wrap icon-orange">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
    </div>
  </div>
  <div class="metric-card card-green">
    <div class="metric-info">
      <span class="metric-title">Approved</span>
      <span class="metric-value" data-count="<?= $approvedCount ?>"><?= $approvedCount ?></span>
      <span class="metric-subtitle">Published Results</span>
    </div>
    <div class="metric-icon-wrap icon-green">
      <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
    </div>
  </div>
  <div class="metric-card" style="border-left-color:var(--color-danger);">
    <div class="metric-info">
      <span class="metric-title">Rejected</span>
      <span class="metric-value" data-count="<?= $rejectedCount ?>" style="color:var(--color-danger);"><?= $rejectedCount ?></span>
      <span class="metric-subtitle">Needs Correction</span>
    </div>
    <div class="metric-icon-wrap" style="background:rgba(239,68,68,0.1);color:var(--color-danger);">
      <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
    </div>
  </div>
</div>

<!-- Submissions Table -->
<div class="card">
  <div class="card-header">
    <div class="card-title">Submission History</div>
  </div>
  <?php if (empty($submissions)): ?>
    <div class="card-body" style="text-align:center;padding:3rem;">
      <svg viewBox="0 0 24 24" width="64" height="64" fill="none" stroke="var(--text-light)" stroke-width="1.5" style="margin-bottom:1rem;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
      <h3 style="font-size:1.1rem;font-weight:700;color:var(--text-muted);margin:0 0 0.5rem;">No Submissions Yet</h3>
      <p style="font-size:0.9rem;color:var(--text-light);margin:0 0 1.5rem;">Enter scores for your assigned courses and submit them for administrative review.</p>
      <a href="<?= APP_URL ?>/lecturer/enter-results.php" class="btn btn-primary">Start Entering Results</a>
    </div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Course Code</th>
          <th>Course Title</th>
          <th>Session</th>
          <th>Semester</th>
          <th>Students Scored</th>
          <th>Submitted On</th>
          <th>Status</th>
          <th>Reviewed By</th>
          <th>Review Date</th>
          <th>Notes</th>
          <th class="no-print">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($submissions as $i => $s): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><strong style="color:var(--color-primary);"><?= e($s['course_code']) ?></strong></td>
          <td><?= e($s['course_title']) ?></td>
          <td style="font-size:0.82rem;"><?= e($s['session_name']) ?></td>
          <td style="font-size:0.82rem;"><?= e($s['semester_name']) ?></td>
          <td style="text-align:center;"><span class="badge badge-primary"><?= (int)$s['scored_students'] ?></span></td>
          <td style="font-size:0.82rem;"><?= formatDate($s['submitted_at'], true) ?></td>
          <td><?= renderStatusBadge($s['status']) ?></td>
          <td style="font-size:0.82rem;">
            <?= $s['reviewer_username'] ? e($s['reviewer_username']) : '<span style="color:var(--text-light);">—</span>' ?>
          </td>
          <td style="font-size:0.82rem;"><?= formatDate($s['reviewed_at'], true) ?></td>
          <td style="font-size:0.82rem;max-width:200px;">
            <?php if (!empty($s['review_notes'])): ?>
              <div style="padding:4px 8px;border-radius:4px;background:<?= $s['status'] === 'rejected' ? 'var(--color-danger-bg)' : 'var(--bg-alt)' ?>;color:<?= $s['status'] === 'rejected' ? 'var(--color-danger)' : 'var(--text-main)' ?>;font-size:0.8rem;">
                <?= e($s['review_notes']) ?>
              </div>
            <?php else: ?>
              <span style="color:var(--text-light);">—</span>
            <?php endif; ?>
          </td>
          <td class="no-print">
            <a href="<?= APP_URL ?>/lecturer/enter-results.php?course_id=<?= (int)$s['course_id'] ?>" 
               class="btn btn-sm <?= $s['status'] === 'rejected' ? 'btn-primary' : 'btn-outline' ?>"
               title="<?= $s['status'] === 'rejected' ? 'Edit & Resubmit' : 'View/Edit Scores' ?>">
              <svg viewBox="0 0 24 24"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
