<?php
/**
 * Modern Split-Screen Authentication Page
 * NILEST Student's Clearance & Result Processing System
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/notifications.php';

// Redirect if already authenticated
if (isLoggedIn()) {
    $role = $_SESSION['user_role'] ?? '';
    switch ($role) {
        case 'admin':    header('Location: ' . APP_URL . '/admin/dashboard.php'); exit;
        case 'student':  header('Location: ' . APP_URL . '/student/dashboard.php'); exit;
        case 'lecturer': header('Location: ' . APP_URL . '/lecturer/dashboard.php'); exit;
        case 'officer':  header('Location: ' . APP_URL . '/officer/dashboard.php'); exit;
    }
}

$instName = getSystemSetting('institution_name', 'Nigerian Institute of Leather and Science Technology');
$instAbbr = getSystemSetting('institution_abbr', 'NILEST');
$systemTitle = getSystemSetting('system_title', 'Student\'s Clearance & Result Processing System');

$error = '';
$usernameVal = '';

// Handle Login Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();

    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = !empty($_POST['remember']);
    $usernameVal = $username;

    if (empty($username) || empty($password)) {
        $_SESSION['flash_error'] = 'Please provide both your username/matriculation number and password.';
    } else {
        $db = getDBConnection();
        // Look up by username or matric_no or email
        $stmt = $db->prepare("SELECT u.* FROM users u 
                              LEFT JOIN students s ON u.id = s.user_id
                              WHERE u.username = ? OR u.email = ? OR s.matric_no = ? 
                              LIMIT 1");
        $stmt->execute([$username, $username, $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] !== 'active') {
                $_SESSION['flash_error'] = 'Your account has been deactivated or suspended. Please contact the administrator.';
                logActivity($user['id'], 'LOGIN_FAILED', 'Account inactive or suspended');
            } else {
                // Successful Login
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];

                logActivity($user['id'], 'LOGIN_SUCCESS', 'Successful authentication as ' . $user['role']);
                $_SESSION['flash_success'] = 'Welcome back, ' . htmlspecialchars($user['username']) . '!';

                // Role-based redirection
                switch ($user['role']) {
                    case 'admin':
                        header('Location: ' . APP_URL . '/admin/dashboard.php');
                        exit;
                    case 'student':
                        header('Location: ' . APP_URL . '/student/dashboard.php');
                        exit;
                    case 'lecturer':
                        header('Location: ' . APP_URL . '/lecturer/dashboard.php');
                        exit;
                    case 'officer':
                        header('Location: ' . APP_URL . '/officer/dashboard.php');
                        exit;
                    default:
                        header('Location: ' . APP_URL . '/index.php');
                        exit;
                }
            }
        } else {
            $_SESSION['flash_error'] = 'Invalid username/matriculation number or password. Please try again.';
            logActivity(null, 'LOGIN_FAILED', 'Failed login attempt for identifier: ' . $username);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — <?= e($instAbbr) ?> Clearance & Results System</title>
  
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/izitoast/iziToast.min.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/dashboard.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/forms.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animations.css">
  <link rel="icon" type="image/svg+xml" href="<?= APP_URL ?>/assets/images/logo.PNG">
</head>
<body>

<div class="login-container">
  
  <!-- Left Side: Visual Brand & Highlights -->
  <div class="login-side-brand">
    <div class="login-brand-header">
      <img src="<?= APP_URL ?>/assets/images/logo.PNG" alt="NILEST Crest" class="login-brand-logo">
      <div class="login-brand-title">NILEST PORTAL</div>
    </div>

    <div class="login-hero-content animate-fade-up">
      <h1 class="login-hero-heading">Centralized Academic Records & Digital Clearance</h1>
      <p class="login-hero-sub">
        Sign in to access student clearance verification, semester results, course allocations, and administrative academic workflows.
      </p>

   
    </div>

    <div class="login-brand-footer">
      &copy; <?= date('Y') ?> Nigerian Institute of Leather and Science Technology, Zaria.
    </div>
  </div>

  <!-- Right Side: Clean Login Form -->
  <div class="login-side-form animate-fade-in">
    <div class="login-card">
      <div class="login-header-text">
        <a href="<?= APP_URL ?>/index.php" style="display:inline-flex;align-items:center;gap:0.4rem;font-size:0.8rem;color:var(--text-muted);margin-bottom:1rem;">
          <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
          Back to Homepage
        </a>
        <h2>Welcome to Portal</h2>
        <p>Please enter your credentials to authenticate into the system.</p>
      </div>

      <form action="<?= APP_URL ?>/login.php" method="POST" data-validate>
        <?php csrfField(); ?>

        <div class="form-group">
          <label for="username" class="form-label">Username or Matric Number <span class="required">*</span></label>
          <div class="input-group">
            <input type="text" 
                   name="username" 
                   id="username" 
                   class="form-control" 
                   required 
                   autocomplete="username" 
                   value="<?= e($usernameVal) ?>" 
                   placeholder="e.g. admin or NIL/2023/ND/LT/001">
          </div>
        </div>

        <div class="form-group">
          <label for="password" class="form-label">Password <span class="required">*</span></label>
          <div class="input-group">
            <input type="password" 
                   name="password" 
                   id="password" 
                   class="form-control" 
                   required 
                   autocomplete="current-password" 
                   placeholder="Enter your secret password">
            <button type="button" class="input-group-addon-btn" data-toggle="password" data-target="password" aria-label="Toggle password visibility">
              <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
            </button>
          </div>
        </div>

        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;font-size:0.85rem;">
          <label style="display:flex;align-items:center;gap:0.45rem;cursor:pointer;color:var(--text-muted);">
            <input type="checkbox" name="remember" value="1">
            <span>Remember me</span>
          </label>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg">
          <svg viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
          <span>Sign In to Account</span>
        </button>
      </form>

      
    </div>
  </div>

</div>

<!-- iziToast JS -->
<script src="<?= APP_URL ?>/assets/vendor/izitoast/iziToast.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/main.js"></script>

<?php renderFlashNotifications(); ?>

</body>
</html>
