<?php
/**
 * Shared Application Footer
 * NILEST Student's Clearance & Result Processing System
 */

require_once __DIR__ . '/notifications.php';
$instAbbr = getSystemSetting('institution_abbr', 'NILEST');
?>
    </div><!-- End page-content -->

    <!-- App Footer -->
    <footer class="app-footer">
      <div>
        <strong><?= e($instAbbr) ?></strong> &mdash; Student's Clearance Processing System
      </div>
      <div>
        &copy; <?= date('Y') ?> Nigerian Institute of Leather and Science Technology, Zaria.
      </div>
    </footer>
  </main>
</div><!-- End app-container -->

<!-- Global Change Password Modal -->
<div class="modal-overlay" id="changePasswordModal">
  <div class="modal-dialog">
    <div class="modal-header">
      <h3 class="modal-title">Change Account Password</h3>
      <button type="button" class="modal-close-btn" data-modal-close aria-label="Close modal">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
      </button>
    </div>
    <form action="<?= APP_URL ?>/actions/user-actions.php?action=change_password" method="POST" data-validate>
      <?php csrfField(); ?>
      <div class="modal-body">
        <div class="form-group">
          <label for="current_password" class="form-label">Current Password <span class="required">*</span></label>
          <div class="input-group">
            <input type="password" name="current_password" id="current_password" class="form-control" required placeholder="Enter current password">
            <button type="button" class="input-group-addon-btn" data-toggle="password" data-target="current_password">
              <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
            </button>
          </div>
        </div>

        <div class="form-group">
          <label for="new_password" class="form-label">New Password <span class="required">*</span></label>
          <div class="input-group">
            <input type="password" name="new_password" id="new_password" class="form-control" required minlength="6" placeholder="At least 6 characters">
            <button type="button" class="input-group-addon-btn" data-toggle="password" data-target="new_password">
              <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
            </button>
          </div>
          <div class="form-hint">Use a combination of uppercase, lowercase, numbers, and symbols.</div>
        </div>

        <div class="form-group">
          <label for="confirm_password" class="form-label">Confirm New Password <span class="required">*</span></label>
          <div class="input-group">
            <input type="password" name="confirm_password" id="confirm_password" class="form-control" required placeholder="Repeat new password">
            <button type="button" class="input-group-addon-btn" data-toggle="password" data-target="confirm_password">
              <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
            </button>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Update Password</button>
      </div>
    </form>
  </div>
</div>

<!-- iziToast JS (Offline Local Vendor) -->
<script src="<?= APP_URL ?>/assets/vendor/izitoast/iziToast.min.js"></script>

<!-- Custom Vanilla JavaScript Interaction Scripts -->
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
<script src="<?= APP_URL ?>/assets/js/dashboard.js"></script>
<script src="<?= APP_URL ?>/assets/js/interactions.js"></script>

<!-- Render Dynamic iziToast Flash Notifications -->
<?php renderFlashNotifications(); ?>

</body>
</html>
