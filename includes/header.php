<?php
/**
 * Shared Application Header
 * NILEST Student's Clearance & Result Processing System
 */

if (!defined('NILEST_INIT')) {
    require_once __DIR__ . '/../config/database.php';
}
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$currentUser = getCurrentUser();
$currentSession = getCurrentSession();
$currentSemester = getCurrentSemester();
$systemTitle = getSystemSetting('system_title', 'Student\'s Clearance & Result Processing System');
$instName = getSystemSetting('institution_name', 'Nigerian Institute of Leather and Science Technology');
$instAbbr = getSystemSetting('institution_abbr', 'NILEST');

$pageTitle = $pageTitle ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e($instAbbr) ?> Clearance & Results</title>
  
  <!-- iziToast CSS (Offline Local Vendor) -->
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/izitoast/iziToast.min.css">
  
  <!-- Custom Modern Native CSS (Zero External Frameworks) -->
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/dashboard.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/forms.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animations.css">
  
  <link rel="icon" type="image/svg+xml" href="<?= APP_URL ?>/assets/images/logo.PNG">
</head>
<body>

<div class="app-container">
  <!-- Mobile Sidebar Overlay Backdrop -->
  <div class="sidebar-overlay"></div>

  <!-- Include Role-Based Sidebar Navigation -->
  <?php require_once __DIR__ . '/sidebar.php'; ?>

  <!-- Main Content Wrap -->
  <main class="app-main">
    <!-- Top Header Navigation Bar -->
    <header class="app-header">
      <div class="header-left">
        <button class="menu-toggle-btn" id="menuToggleBtn" aria-label="Toggle navigation drawer">
          <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
          </svg>
        </button>
        <div class="header-title-wrap">
          <h1><?= e($pageTitle) ?></h1>
          <div class="header-subtitle"><?= e($instName) ?></div>
        </div>
      </div>

      <div class="header-right">
        <?php if ($currentSession && $currentSemester): ?>
        <?php endif; ?>

        <?php if ($currentUser): ?>
          <div class="btn-group">
            <button type="button" class="btn btn-sm btn-outline" data-modal-open="changePasswordModal" title="Change Account Password">
              <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
              <span>Password</span>
            </button>
            <a href="<?= APP_URL ?>/logout.php" class="btn btn-sm btn-outline-danger" title="Sign out safely">
              <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
              <span>Logout</span>
            </a>
          </div>
        <?php endif; ?>
      </div>
    </header>

    <!-- Page Content Container -->
    <div class="page-content animate-fade-in">
