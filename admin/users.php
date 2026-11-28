<?php
/**
 * Administrator User Accounts Management
 * NILEST Student's Clearance & Result Processing System
 */

$pageTitle = 'User Accounts Management';
require_once __DIR__ . '/../includes/header.php';
requireRole('admin');

$db = getDBConnection();

$roleFilter = sanitizeInput($_GET['role'] ?? '');
$search = sanitizeInput($_GET['search'] ?? '');

$where = ["1=1"];
$params = [];

if (!empty($roleFilter)) {
    $where[] = "u.role = ?";
    $params[] = $roleFilter;
}
if (!empty($search)) {
    $where[] = "(u.username LIKE ? OR u.email LIKE ?)";
    $term = "%{$search}%";
    $params = array_merge($params, [$term, $term]);
}

$whereSql = implode(" AND ", $where);

$sql = "SELECT u.* FROM users u WHERE {$whereSql} ORDER BY u.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
  <div>
    <h2 style="font-size:1.35rem;font-weight:800;color:var(--color-primary);">System User Registry</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Manage login credentials, security roles, and user status</p>
  </div>
</div>

<!-- Search & Role Filter -->
<form action="<?= APP_URL ?>/admin/users.php" method="GET" class="filter-bar no-print">
  <div class="filter-group">
    <input type="text" name="search" class="form-control" placeholder="Search username or email..." value="<?= e($search) ?>" style="min-width:220px;">

    <select name="role" class="form-select" style="min-width:160px;">
      <option value="">All Roles</option>
      <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Administrator</option>
      <option value="student" <?= $roleFilter === 'student' ? 'selected' : '' ?>>Student</option>
      <option value="lecturer" <?= $roleFilter === 'lecturer' ? 'selected' : '' ?>>Lecturer</option>
      <option value="officer" <?= $roleFilter === 'officer' ? 'selected' : '' ?>>Clearance Officer</option>
    </select>
  </div>

  <div class="filter-group">
    <button type="submit" class="btn btn-secondary">Filter</button>
    <?php if ($roleFilter || $search): ?>
      <a href="<?= APP_URL ?>/admin/users.php" class="btn btn-outline">Reset</a>
    <?php endif; ?>
  </div>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Username / ID</th>
          <th>Email Address</th>
          <th>System Role</th>
          <th>Account Status</th>
          <th>Registered</th>
          <th style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php $i = 1; foreach ($users as $u): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td><strong><?= e($u['username']) ?></strong></td>
            <td><?= e($u['email']) ?></td>
            <td>
              <?php
                $badges = [
                  'admin' => 'badge-danger',
                  'lecturer' => 'badge-primary',
                  'officer' => 'badge-info',
                  'student' => 'badge-secondary'
                ];
                $bClass = $badges[$u['role']] ?? 'badge-secondary';
              ?>
              <span class="badge <?= $bClass ?>"><?= strtoupper(e($u['role'])) ?></span>
            </td>
            <td><?= renderStatusBadge($u['status']) ?></td>
            <td><?= formatDate($u['created_at']) ?></td>
            <td style="text-align:right;">
              <div class="btn-group">
                <!-- Status Toggle -->
                <form action="<?= APP_URL ?>/actions/user-actions.php?action=toggle_status" method="POST" style="display:inline;">
                  <?php csrfField(); ?>
                  <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                  <?php if ($u['status'] === 'active'): ?>
                    <input type="hidden" name="status" value="suspended">
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Suspend Account" <?= $u['id'] === $currentUser['id'] ? 'disabled' : '' ?>>
                      Suspend
                    </button>
                  <?php else: ?>
                    <input type="hidden" name="status" value="active">
                    <button type="submit" class="btn btn-sm btn-outline-success" title="Activate Account">
                      Activate
                    </button>
                  <?php endif; ?>
                </form>

                <!-- Reset Password -->
                <form action="<?= APP_URL ?>/actions/user-actions.php?action=admin_reset_password" method="POST" style="display:inline;" onsubmit="return submitWithConfirm(this, 'Reset password for <?= e($u['username']) ?> to default: Password@123 ?');">
                  <?php csrfField(); ?>
                  <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline">
                    Reset Password
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
