<?php
/**
 * Public Landing Page
 * NILEST Student's Clearance & Result Processing System
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$instName = getSystemSetting('institution_name', 'Nigerian Institute of Leather and Science Technology (NILEST)');
$instAbbr = getSystemSetting('institution_abbr', 'NILEST');
$systemTitle = getSystemSetting('system_title', 'Student\'s Clearance & Result Processing System');
$contactEmail = getSystemSetting('contact_email', 'clearance@nilest.edu.ng');
$contactPhone = getSystemSetting('contact_phone', '+234 803 123 4567');
$address = getSystemSetting('address', 'PMB 1052, Zaria, Kaduna State, Nigeria');

// Check if user is already logged in
$redirectUrl = null;
if (!empty($_SESSION['user_id']) && !empty($_SESSION['user_role'])) {
    switch ($_SESSION['user_role']) {
        case 'admin':    $redirectUrl = APP_URL . '/admin/dashboard.php'; break;
        case 'student':  $redirectUrl = APP_URL . '/student/dashboard.php'; break;
        case 'lecturer': $redirectUrl = APP_URL . '/lecturer/dashboard.php'; break;
        case 'officer':  $redirectUrl = APP_URL . '/officer/dashboard.php'; break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($instAbbr) ?> — Student Clearance & Result Processing System</title>
  
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/izitoast/iziToast.min.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/dashboard.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/forms.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/animations.css">
  <link rel="icon" type="image/svg+xml" href="<?= APP_URL ?>/assets/images/logo.PNG">

  <style>
    /* Dedicated Landing Page Styles */
    .landing-nav {
      background: rgba(10, 37, 64, 0.96);
      backdrop-filter: blur(8px);
      padding: 1.1rem 2.5rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      position: sticky;
      top: 0;
      z-index: 100;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
    }
    .landing-brand {
      display: flex;
      align-items: center;
      gap: 0.85rem;
      color: #FFFFFF;
      text-decoration: none;
    }
    .landing-brand img {
      width: 44px;
      height: 44px;
    }
    .landing-brand-text h1 {
      font-size: 1.15rem;
      font-weight: 800;
      letter-spacing: 0.02em;
      color: #FFFFFF;
      line-height: 1.1;
    }
    .landing-brand-text p {
      font-size: 0.72rem;
      color: #94A3B8;
    }
    .landing-hero {
      background: linear-gradient(135deg, #07192C 0%, #0A2540 50%, #1E40AF 100%);
      color: #FFFFFF;
      padding: 5.5rem 2.5rem 6.5rem;
      position: relative;
      overflow: hidden;
      text-align: center;
    }
    .landing-hero::before {
      content: "";
      position: absolute;
      top: -100px;
      left: 50%;
      transform: translateX(-50%);
      width: 800px;
      height: 400px;
      background: radial-gradient(circle, rgba(56, 189, 248, 0.18) 0%, transparent 70%);
      pointer-events: none;
    }
    .hero-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      background: rgba(255, 255, 255, 0.12);
      border: 1px solid rgba(255, 255, 255, 0.2);
      border-radius: var(--border-radius-full);
      padding: 0.4rem 1.1rem;
      font-size: 0.85rem;
      font-weight: 600;
      color: #F8FAFC;
      margin-bottom: 1.75rem;
    }
    .hero-title {
      font-size: 3.2rem;
      font-weight: 900;
      line-height: 1.2;
      margin-bottom: 1.4rem;
      max-width: 880px;
      margin-left: auto;
      margin-right: auto;
      letter-spacing: -0.02em;
    }
    .hero-title span {
      background: linear-gradient(90deg, #60A5FA, #38BDF8);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }
    .hero-subtitle {
      font-size: 1.2rem;
      color: #CBD5E1;
      max-width: 720px;
      margin: 0 auto 2.5rem;
      line-height: 1.6;
    }
    .hero-actions {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 1.25rem;
      flex-wrap: wrap;
    }
    .landing-section {
      padding: 5rem 2.5rem;
      max-width: 1200px;
      margin: 0 auto;
    }
    .section-header {
      text-align: center;
      margin-bottom: 3.5rem;
    }
    .section-title {
      font-size: 2.1rem;
      font-weight: 800;
      color: var(--color-primary);
      margin-bottom: 0.6rem;
    }
    .section-subtitle {
      font-size: 1.05rem;
      color: var(--text-muted);
      max-width: 650px;
      margin: 0 auto;
    }
    .features-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 1.75rem;
    }
    .feature-card {
      background: #FFFFFF;
      border: 1px solid var(--border-color);
      border-radius: var(--border-radius-md);
      padding: 2rem;
      box-shadow: var(--shadow-card);
      transition: all var(--transition-speed);
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }
    .feature-card:hover {
      transform: translateY(-5px);
      box-shadow: var(--shadow-lg);
      border-color: var(--color-secondary);
    }
    .feature-icon-box {
      width: 52px;
      height: 52px;
      border-radius: var(--border-radius-md);
      background: #EFF6FF;
      color: var(--color-secondary);
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .feature-icon-box svg {
      width: 26px;
      height: 26px;
    }
    .feature-title {
      font-size: 1.15rem;
      font-weight: 700;
      color: var(--color-primary);
    }
    .feature-text {
      color: var(--text-muted);
      font-size: 0.92rem;
      line-height: 1.55;
    }
    .steps-section {
      background: var(--bg-alt);
      border-top: 1px solid var(--border-color);
      border-bottom: 1px solid var(--border-color);
    }
    .workflow-timeline {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 1.5rem;
      position: relative;
    }
    .workflow-step {
      background: #FFFFFF;
      padding: 1.75rem;
      border-radius: var(--border-radius-md);
      border: 1px solid var(--border-color);
      position: relative;
    }
    .step-badge {
      width: 36px;
      height: 36px;
      background: var(--color-secondary);
      color: #FFFFFF;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 800;
      font-size: 0.9rem;
      margin-bottom: 1rem;
    }
    .landing-footer {
      background: var(--color-primary-dark);
      color: #E2E8F0;
      padding: 4rem 2.5rem 2rem;
    }
    .footer-grid {
      max-width: 1200px;
      margin: 0 auto 3rem;
      display: grid;
      grid-template-columns: 2fr 1fr 1fr;
      gap: 2.5rem;
    }
    .footer-bottom {
      border-top: 1px solid rgba(255, 255, 255, 0.1);
      padding-top: 1.5rem;
      text-align: center;
      font-size: 0.85rem;
      color: #94A3B8;
      max-width: 1200px;
      margin: 0 auto;
    }
    @media (max-width: 768px) {
      .hero-title { font-size: 2.2rem; }
      .footer-grid { grid-template-columns: 1fr; }
      .landing-nav { padding: 1rem 1.25rem; }
      .landing-hero { padding: 3.5rem 1.25rem; }
      .landing-section { padding: 3rem 1.25rem; }
    }
  </style>
</head>
<body>

  <!-- Navigation Bar -->
  <header class="landing-nav">
    <a href="<?= APP_URL ?>/index.php" class="landing-brand">
      <img src="<?= APP_URL ?>/assets/images/logo.PNG" alt="NILEST Logo">
      <div class="landing-brand-text">
        <h1>NILEST</h1>
        <p>Clearance & Result Processing</p>
      </div>
    </a>

    <div>
      <?php if ($redirectUrl): ?>
        <a href="<?= $redirectUrl ?>" class="btn btn-secondary">
          <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
          <span>Go to My Dashboard</span>
        </a>
      <?php else: ?>
        <a href="<?= APP_URL ?>/login.php" class="btn btn-secondary">
          <svg viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
          <span>Sign In to Portal</span>
        </a>
      <?php endif; ?>
    </div>
  </header>

  <!-- Hero Section -->
  <section class="landing-hero animate-fade-in">
    <div class="hero-badge">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
      Official NILEST Academic & Clearance Services
    </div>
    <h2 class="hero-title">Your Academic Records, <span>Simplified</span>.</h2>
    <p class="hero-subtitle">
      A centralized platform for managing student clearance and academic result processing at the Nigerian Institute of Leather and Science Technology.
    </p>

    <div class="hero-actions">
      <?php if ($redirectUrl): ?>
        <a href="<?= $redirectUrl ?>" class="btn btn-lg btn-success">Open Dashboard</a>
      <?php else: ?>
        <a href="<?= APP_URL ?>/login.php" class="btn btn-lg btn-secondary">Access Portal</a>
        <a href="#features" class="btn btn-lg btn-outline" style="color:#FFF;border-color:rgba(255,255,255,0.3);">Learn More</a>
      <?php endif; ?>
    </div>
  </section>

  <!-- Features Section -->
  <section class="landing-section" id="features">
    <div class="section-header">
      <h3 class="section-title">Streamlined Academic Operations</h3>
      <p class="section-subtitle">Designed to eliminate manual paperwork, long queues, and processing bottlenecks across the entire institution.</p>
    </div>

    <div class="features-grid">
      <div class="feature-card">
        <div class="feature-icon-box">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
        </div>
        <h4 class="feature-title">Digital Clearance Workflow</h4>
        <p class="feature-text">Seamless clearance requests submitted directly to assigned units: Department, Library, Bursary, Student Affairs, Exams & Records, Central Lab, and ICT.</p>
      </div>

      <div class="feature-card">
        <div class="feature-icon-box">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
        </div>
        <h4 class="feature-title">Academic Result Processing</h4>
        <p class="feature-text">Automated score computation (CA + Exam), grade allocation based on configurable grading scales, and instant calculation of semester GPA and CGPA.</p>
      </div>

      <div class="feature-card">
        <div class="feature-icon-box">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
        </div>
        <h4 class="feature-title">Role-Based Access Control</h4>
        <p class="feature-text">Dedicated interfaces for Administrators, Lecturers, Students, and Clearance Officers with strict authorization safeguards on every action.</p>
      </div>

      <div class="feature-card">
        <div class="feature-icon-box">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
        </div>
        <h4 class="feature-title">Official Printable Documents</h4>
        <p class="feature-text">Generate and print clean, verified official semester result transcripts and certified final clearance certificates complete with security timestamps.</p>
      </div>

      <div class="feature-card">
        <div class="feature-icon-box">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
        </div>
        <h4 class="feature-title">Administrative Scrutiny</h4>
        <p class="feature-text">Lecturers submit results for rigorous administrative vetting. Once approved, results instantly publish securely to student dashboards.</p>
      </div>

      <div class="feature-card">
        <div class="feature-icon-box">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
        </div>
        <h4 class="feature-title">Audit Trail & Activity Logs</h4>
        <p class="feature-text">Every sensitive operation &mdash; from score uploads to clearance approvals &mdash; is recorded with user identity, IP address, and timestamp.</p>
      </div>
    </div>
  </section>

  <!-- Step Workflow Section -->
  <section class="landing-section steps-section">
    <div class="section-header">
      <h3 class="section-title">How Clearance Works</h3>
      <p class="section-subtitle">Clearance simplified in four straightforward steps for graduating students.</p>
    </div>

    <div class="workflow-timeline">
      <div class="workflow-step">
        <div class="step-badge">1</div>
        <h4 class="feature-title">Login & Request</h4>
        <p class="feature-text">Sign in with your matriculation number and submit your clearance application to all required institutional units.</p>
      </div>

      <div class="workflow-step">
        <div class="step-badge">2</div>
        <h4 class="feature-title">Unit Review</h4>
        <p class="feature-text">Clearance officers review departmental dues, library cards, tuition receipts, lab equipment, and hostel status.</p>
      </div>

      <div class="workflow-step">
        <div class="step-badge">3</div>
        <h4 class="feature-title">Real-Time Tracking</h4>
        <p class="feature-text">Monitor each unit's decision in real-time. If any unit rejects a request, view the exact remarks to resolve quickly.</p>
      </div>

      <div class="workflow-step">
        <div class="step-badge">4</div>
        <h4 class="feature-title">Official Certificate</h4>
        <p class="feature-text">Once all units have approved, your clearance automatically marks as COMPLETED. Download and print your final clearance slip.</p>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer class="landing-footer">
    <div class="footer-grid">
      <div>
        <div class="landing-brand" style="margin-bottom: 1rem;">
          <img src="<?= APP_URL ?>/assets/images/logo.PNG" alt="NILEST Logo">
          <div class="landing-brand-text">
            <h1><?= e($instAbbr) ?></h1>
            <p><?= e($systemTitle) ?></p>
          </div>
        </div>
        <p style="color:#94A3B8;font-size:0.9rem;max-width:380px;line-height:1.6;">
          Nigerian Institute of Leather and Science Technology is Nigeria's premier polytechnic and research institute dedicated to leather science, applied technology, and footwear engineering.
        </p>
      </div>

      <div>
        <h4 style="color:#FFF;margin-bottom:1rem;font-size:1rem;">Campus Location</h4>
        <p style="color:#94A3B8;font-size:0.9rem;line-height:1.6;">
          <?= e($address) ?><br>
          Kaduna State, Nigeria
        </p>
      </div>

      <div>
        <h4 style="color:#FFF;margin-bottom:1rem;font-size:1rem;">Direct Contact</h4>
        <p style="color:#94A3B8;font-size:0.9rem;line-height:1.6;">
          Email: <a href="mailto:<?= e($contactEmail) ?>" style="color:#60A5FA;"><?= e($contactEmail) ?></a><br>
          Phone: <?= e($contactPhone) ?><br>
          Portal: <a href="<?= APP_URL ?>/login.php" style="color:#60A5FA;">Access Login</a>
        </p>
      </div>
    </div>

    <div class="footer-bottom">
      &copy; <?= date('Y') ?> <?= e($instName) ?>. All rights reserved. Powered by NILEST ICT & Academic Directorate.
    </div>
  </footer>

  <script src="<?= APP_URL ?>/assets/vendor/izitoast/iziToast.min.js"></script>
  <script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body>
</html>
