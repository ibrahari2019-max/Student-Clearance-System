<?php
/**
 * Student Personal & Academic Profile
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'My Academic Profile';
require_once __DIR__ . '/../includes/header.php';
requireRole('student');

$user = getCurrentUser();
$student = $user['profile'] ?? [];
$studentId = (int)($student['id'] ?? 0);
$cgpaData = computeStudentCGPA($studentId);
?>

<div style="max-width:960px;margin:0 auto;">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
    <div>
      <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">Official Student Profile</h2>
      <p style="font-size:0.85rem;color:var(--text-muted);">Verified institutional records from the Office of Examination and Records</p>
    </div>
    <div class="btn-group no-print">
      <button type="button" class="btn btn-outline" data-action="print">
        <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
        <span>Print Profile</span>
      </button>
      <button type="button" class="btn btn-secondary" data-modal-open="changePasswordModal">
        Change Password
      </button>
    </div>
  </div>

  <div class="card print-document-sheet">
    <div class="card-header">
      <div class="card-title">Bio-Data & Identity Information</div>
      <div><?= renderStatusBadge($student['status'] ?? 'active') ?></div>
    </div>
    <div class="card-body">
      <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));gap:1.5rem;">
        <div>
          <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Full Name</div>
          <div style="font-size:1.1rem;font-weight:700;color:var(--color-primary);margin-top:2px;">
            <?= e($student['first_name'] . ' ' . $student['middle_name'] . ' ' . $student['last_name']) ?>
          </div>
        </div>

        <div>
          <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Matriculation Number</div>
          <div style="font-size:1.1rem;font-weight:800;color:var(--color-secondary);margin-top:2px;">
            <?= e($student['matric_no']) ?>
          </div>
        </div>

        <div>
          <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Gender</div>
          <div style="font-size:0.95rem;font-weight:600;margin-top:2px;"><?= e($student['gender']) ?></div>
        </div>

        <div>
          <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Date of Birth</div>
          <div style="font-size:0.95rem;font-weight:600;margin-top:2px;"><?= formatDate($student['dob']) ?></div>
        </div>

        <div>
          <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Institutional Email</div>
          <div style="font-size:0.95rem;font-weight:600;margin-top:2px;"><?= e($student['email']) ?></div>
        </div>

        <div>
          <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Phone Number</div>
          <div style="font-size:0.95rem;font-weight:600;margin-top:2px;"><?= e($student['phone'] ?: '—') ?></div>
        </div>
      </div>

      <div style="margin-top:1.5rem;padding-top:1.5rem;border-top:1px solid var(--border-color);">
        <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Residential Address</div>
        <div style="font-size:0.95rem;margin-top:2px;"><?= e($student['address'] ?: 'Campus / Private Hostel, Zaria') ?></div>
      </div>
    </div>
  </div>

  <div class="card print-document-sheet">
    <div class="card-header">
      <div class="card-title">Academic Placement & Standing</div>
      <span class="badge badge-info"><?= e($student['level_code']) ?></span>
    </div>
    <div class="card-body">
      <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));gap:1.5rem;">
        <div>
          <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Department</div>
          <div style="font-size:1.05rem;font-weight:700;color:var(--color-primary);margin-top:2px;">
            <?= e($student['dept_name']) ?> (<?= e($student['dept_code']) ?>)
          </div>
        </div>

        <div>
          <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Degree Programme</div>
          <div style="font-size:1.05rem;font-weight:700;color:var(--color-primary);margin-top:2px;">
            <?= e($student['prog_name']) ?>
          </div>
        </div>

        <div>
          <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Current Academic Session</div>
          <div style="font-size:0.95rem;font-weight:600;margin-top:2px;"><?= e($student['session_name']) ?></div>
        </div>

        <div>
          <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Admission Year</div>
          <div style="font-size:0.95rem;font-weight:600;margin-top:2px;"><?= e($student['admission_year']) ?></div>
        </div>

        <div>
          <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Cumulative Units Passed</div>
          <div style="font-size:1.1rem;font-weight:800;color:var(--color-primary);margin-top:2px;">
            <?= (int)$cgpaData['total_units'] ?> Credit Units
          </div>
        </div>

        <div>
          <div style="font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Cumulative GPA (CGPA)</div>
          <div style="font-size:1.3rem;font-weight:900;color:var(--color-secondary);margin-top:2px;">
            <?= number_format($cgpaData['cgpa'], 2) ?>
            <span class="badge badge-success" style="font-size:0.75rem;vertical-align:middle;margin-left:5px;"><?= e($cgpaData['classification']) ?></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
