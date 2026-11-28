<?php
/**
 * Role-Based Responsive Sidebar Navigation
 * NILEST Student's Clearance & Result Processing System
 */

$user = getCurrentUser();
$role = $user['role'] ?? 'guest';
$currentScript = basename($_SERVER['PHP_SELF']);

// Count pending badges dynamically if logged in
$pendingClearanceCount = 0;
$pendingResultsCount = 0;

if ($user) {
    $db = getDBConnection();
    if ($role === 'admin') {
        $pendingClearanceCount = (int)$db->query("SELECT COUNT(*) FROM clearance_requests WHERE overall_status = 'pending' OR overall_status = 'in_progress'")->fetchColumn();
        $pendingResultsCount = (int)$db->query("SELECT COUNT(*) FROM result_approvals WHERE status = 'pending'")->fetchColumn();
    } elseif ($role === 'officer' && !empty($user['profile']['unit_id'])) {
        $unitId = (int)$user['profile']['unit_id'];
        $stmtBadge = $db->prepare("SELECT COUNT(*) FROM clearance_history WHERE unit_id = ? AND status = 'pending'");
        $stmtBadge->execute([$unitId]);
        $pendingClearanceCount = (int)$stmtBadge->fetchColumn();
    }
}

// User display initials
$displayName = $user['username'] ?? 'User';
if ($role === 'student' && !empty($user['profile']['first_name'])) {
    $displayName = $user['profile']['first_name'] . ' ' . $user['profile']['last_name'];
} elseif ($role === 'lecturer' && !empty($user['profile']['last_name'])) {
    $displayName = ($user['profile']['title'] ?? 'Mr.') . ' ' . $user['profile']['last_name'];
} elseif ($role === 'officer' && !empty($user['profile']['last_name'])) {
    $displayName = $user['profile']['first_name'] . ' ' . $user['profile']['last_name'];
}
$initial = strtoupper(substr($displayName, 0, 1));
?>

<aside class="app-sidebar">
  <!-- Brand / Header -->
  <div class="sidebar-header">
    <img src="<?= APP_URL ?>/assets/images/logo.PNG" alt="NILEST Crest" class="sidebar-logo">
    <div class="sidebar-brand-text">
      <span class="sidebar-brand-name">NILEST</span>
      <span class="sidebar-brand-desc">Clearance Portal</span>
    </div>
  </div>

  <!-- Role Navigation Links -->
  <nav class="sidebar-nav">
    
    <?php if ($role === 'admin'): ?>
      <!-- ================= ADMIN NAVIGATION ================= -->
      <div class="nav-section-title">Core Management</div>
      <a href="<?= APP_URL ?>/admin/dashboard.php" class="nav-item <?= $currentScript === 'dashboard.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
        <span>Dashboard</span>
      </a>
      
      <a href="<?= APP_URL ?>/admin/students.php" class="nav-item <?= in_array($currentScript, ['students.php', 'add-student.php', 'view-student.php']) ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
        <span>Students</span>
      </a>

      <a href="<?= APP_URL ?>/admin/clearance-officers.php" class="nav-item <?= $currentScript === 'clearance-officers.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
        <span>Clearance Officers</span>
      </a>

      <div class="nav-section-title">Academic Setup</div>
      <a href="<?= APP_URL ?>/admin/departments.php" class="nav-item <?= $currentScript === 'departments.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="2" ry="2"></rect><rect x="9" y="9" width="6" height="6"></rect><line x1="9" y1="1" x2="9" y2="4"></line><line x1="15" y1="1" x2="15" y2="4"></line><line x1="9" y1="20" x2="9" y2="23"></line><line x1="15" y1="20" x2="15" y2="23"></line></svg>
        <span>Departments</span>
      </a>

      <a href="<?= APP_URL ?>/admin/programmes.php" class="nav-item <?= $currentScript === 'programmes.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path></svg>
        <span>Programmes</span>
      </a>

      <a href="<?= APP_URL ?>/admin/academic-sessions.php" class="nav-item <?= $currentScript === 'academic-sessions.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
        <span>Sessions & Semesters</span>
      </a>

      <div class="nav-section-title">Clearance & Results</div>
      <a href="<?= APP_URL ?>/admin/clearance-units.php" class="nav-item <?= $currentScript === 'clearance-units.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
        <span>Clearance Units</span>
      </a>

      <a href="<?= APP_URL ?>/admin/clearance-requests.php" class="nav-item <?= $currentScript === 'clearance-requests.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
        <span>Clearance Requests</span>
        <?php if ($pendingClearanceCount > 0): ?>
          <span class="nav-badge badge-pending"><?= $pendingClearanceCount ?></span>
        <?php endif; ?>
      </a>


      <div class="nav-section-title">Administration</div>
      <a href="<?= APP_URL ?>/admin/users.php" class="nav-item <?= $currentScript === 'users.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
        <span>User Accounts</span>
      </a>

      <a href="<?= APP_URL ?>/admin/settings.php" class="nav-item <?= $currentScript === 'settings.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
        <span>Settings</span>
      </a>

      <a href="<?= APP_URL ?>/admin/activity-logs.php" class="nav-item <?= $currentScript === 'activity-logs.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
        <span>Audit Logs</span>
      </a>

    <?php elseif ($role === 'student'): ?>
      <!-- ================= STUDENT NAVIGATION ================= -->
      <div class="nav-section-title">Student Portal</div>
      <a href="<?= APP_URL ?>/student/dashboard.php" class="nav-item <?= $currentScript === 'dashboard.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
        <span>Dashboard</span>
      </a>

      <div class="nav-section-title">Clearance</div>
      <a href="<?= APP_URL ?>/student/clearance.php" class="nav-item <?= $currentScript === 'clearance.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
        <span>Clearance Request</span>
      </a>

      <a href="<?= APP_URL ?>/student/clearance-history.php" class="nav-item <?= $currentScript === 'clearance-history.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
        <span>Clearance History & Slip</span>
      </a>

   

    <?php elseif ($role === 'lecturer'): ?>
      <!-- ================= LECTURER NAVIGATION ================= -->
      <div class="nav-section-title">Lecturer Portal</div>
      <a href="<?= APP_URL ?>/lecturer/dashboard.php" class="nav-item <?= $currentScript === 'dashboard.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
        <span>Dashboard</span>
      </a>

      <a href="<?= APP_URL ?>/lecturer/courses.php" class="nav-item <?= $currentScript === 'courses.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
        <span>My Assigned Courses</span>
      </a>

      <a href="<?= APP_URL ?>/lecturer/students.php" class="nav-item <?= $currentScript === 'students.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
        <span>Registered Students</span>
      </a>

      <div class="nav-section-title">Result Management</div>
      <a href="<?= APP_URL ?>/lecturer/enter-results.php" class="nav-item <?= $currentScript === 'enter-results.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
        <span>Enter Course Scores</span>
      </a>

      <a href="<?= APP_URL ?>/lecturer/submitted-results.php" class="nav-item <?= $currentScript === 'submitted-results.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
        <span>Submitted Results</span>
      </a>

    <?php elseif ($role === 'officer'): ?>
      <!-- ================= CLEARANCE OFFICER NAVIGATION ================= -->
      <div class="nav-section-title">Officer Desk</div>
      <a href="<?= APP_URL ?>/officer/dashboard.php" class="nav-item <?= $currentScript === 'dashboard.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
        <span>Dashboard</span>
      </a>

      <a href="<?= APP_URL ?>/officer/requests.php" class="nav-item <?= in_array($currentScript, ['requests.php', 'student-details.php']) ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
        <span>Pending Clearance</span>
        <?php if ($pendingClearanceCount > 0): ?>
          <span class="nav-badge badge-pending"><?= $pendingClearanceCount ?></span>
        <?php endif; ?>
      </a>

      <a href="<?= APP_URL ?>/officer/history.php" class="nav-item <?= $currentScript === 'history.php' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
        <span>Processed Requests</span>
      </a>
    <?php endif; ?>

  </nav>

  <!-- User Card Footer in Sidebar -->
  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="user-avatar-pill"><?= $initial ?></div>
      <div class="user-meta">
        <div class="user-name"><?= e($displayName) ?></div>
        <div class="user-role-tag"><?= e(ucfirst($role)) ?></div>
      </div>
    </div>
  </div>
</aside>
