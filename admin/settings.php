<?php
/**
 * Administrator System Settings & Grading Configuration
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'Institutional Settings & Grading Scale';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$db = getDBConnection();

$instName = getSystemSetting('institution_name', 'Nigerian Institute of Leather and Science Technology (NILEST)');
$instAbbr = getSystemSetting('institution_abbr', 'NILEST');
$systemTitle = getSystemSetting('system_title', 'Student\'s Clearance & Result Processing System');
$contactEmail = getSystemSetting('contact_email', 'clearance@nilest.edu.ng');
$contactPhone = getSystemSetting('contact_phone', '+234 803 123 4567');
$address = getSystemSetting('address', 'PMB 1052, Zaria, Kaduna State, Nigeria');
$maxCa = getSystemSetting('max_ca_score', '40');
$maxExam = getSystemSetting('max_exam_score', '60');

$gradingScales = $db->query("SELECT * FROM grading_scales ORDER BY min_score DESC")->fetchAll();
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">System Configuration & Grading System</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Manage institution identity, assessment weights, and grade boundaries</p>
  </div>
</div>

<form action="<?= APP_URL ?>/actions/academic-actions.php?action=save_settings" method="POST" data-validate>
  <?php csrfField(); ?>

  <!-- Institution Information Card -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">Institutional Identity</div>
      <span class="badge badge-primary">NILEST</span>
    </div>
    <div class="card-body">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Institution Full Name <span class="required">*</span></label>
          <input type="text" name="institution_name" class="form-control" required value="<?= e($instName) ?>">
        </div>

        <div class="form-group">
          <label class="form-label">Abbreviation <span class="required">*</span></label>
          <input type="text" name="institution_abbr" class="form-control" required value="<?= e($instAbbr) ?>" style="max-width:140px;">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">System Title <span class="required">*</span></label>
          <input type="text" name="system_title" class="form-control" required value="<?= e($systemTitle) ?>">
        </div>

        <div class="form-group">
          <label class="form-label">Support Email <span class="required">*</span></label>
          <input type="email" name="contact_email" class="form-control" required value="<?= e($contactEmail) ?>">
        </div>

        <div class="form-group">
          <label class="form-label">Support Phone</label>
          <input type="tel" name="contact_phone" class="form-control" value="<?= e($contactPhone) ?>">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Physical Campus Address</label>
        <input type="text" name="address" class="form-control" value="<?= e($address) ?>">
      </div>
    </div>
  </div>

  <!-- Score Bounds & Weights -->
  <!-- <div class="card">
    <div class="card-header">
      <div class="card-title">Score Weighting Configuration</div>
    </div>
    <div class="card-body">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Maximum Continuous Assessment (CA) Score <span class="required">*</span></label>
          <input type="number" name="max_ca_score" class="form-control" required value="<?= e($maxCa) ?>" min="10" max="50">
          <div class="form-hint">Standard NILEST CA allocation is 40 points.</div>
        </div>

        <div class="form-group">
          <label class="form-label">Maximum Semester Examination Score <span class="required">*</span></label>
          <input type="number" name="max_exam_score" class="form-control" required value="<?= e($maxExam) ?>" min="50" max="90">
          <div class="form-hint">Standard NILEST Exam allocation is 60 points.</div>
        </div>
      </div>
    </div>
  </div> -->

  <!-- Grading Scale Card -->
  <!-- <div class="card">
    <div class="card-header">
      <div>
        <div class="card-title">Institution-Configurable Grading Scale</div>
        <div class="card-subtitle">Adjust minimum score, maximum score, and quality grade points for each letter grade</div>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Grade Letter</th>
            <th>Min Score (%)</th>
            <th>Max Score (%)</th>
            <th>Grade Point (GP)</th>
            <th>Classification / Description</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($gradingScales as $scale): ?>
            <tr>
              <td>
                <span class="badge badge-primary" style="font-size:1rem;padding:0.4rem 0.8rem;">
                  <?= e($scale['grade_letter']) ?>
                </span>
              </td>
              <td style="width:160px;">
                <input type="number" step="0.01" name="grades[<?= $scale['id'] ?>][min_score]" class="form-control" value="<?= (float)$scale['min_score'] ?>" required>
              </td>
              <td style="width:160px;">
                <input type="number" step="0.01" name="grades[<?= $scale['id'] ?>][max_score]" class="form-control" value="<?= (float)$scale['max_score'] ?>" required>
              </td>
              <td style="width:160px;">
                <input type="number" step="0.01" name="grades[<?= $scale['id'] ?>][grade_point]" class="form-control" value="<?= (float)$scale['grade_point'] ?>" required>
              </td>
              <td><?= e($scale['description']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div> -->
    <div class="card-footer" style="justify-content:flex-end;">
      <button type="submit" class="btn btn-primary btn-lg">
        <svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
        <span>Save All Settings</span>
      </button>
    </div>
  </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
