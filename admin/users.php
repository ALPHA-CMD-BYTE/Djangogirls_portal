<?php
$base = '../';
require_once __DIR__ . '/../includes/functions.php';
require_permission('users.manage');

$me  = current_user();
$myId = (int) $me['id'];

if (post_guard()) {
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $stmt = db()->prepare('SELECT id, role, status, profile_picture, is_platform_owner FROM users WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $target = $stmt->fetch();

    if (!$target) {
        set_flash('error', 'User not found.');
    } elseif ($id === $myId) {
        set_flash('error', 'You cannot change your own account here. Use your profile page.');
    } elseif (!empty($target['is_platform_owner'])) {
        set_flash('error', 'The Main Administrator account is protected from this action.');
    } elseif ($action === 'set_role' && isset(ROLES[$_POST['role'] ?? '']) && is_platform_owner()) {
        $newRole = (string) $_POST['role'];
        $beforeRole = $target['role'];
        if ($newRole === 'admin' && $beforeRole !== 'admin') {
            set_flash('error', 'Use Administrator Management to promote a user and assign restricted permissions.');
        } else {
            if ($beforeRole === 'admin' && $newRole !== 'admin') {
                db()->prepare('DELETE FROM user_admin_roles WHERE user_id = :id')->execute([':id' => $id]);
                db()->prepare('DELETE FROM user_permission_overrides WHERE user_id = :id')->execute([':id' => $id]);
                db()->prepare('UPDATE users SET role = :r, admin_previous_role = NULL WHERE id = :id')->execute([':r' => $newRole, ':id' => $id]);
            } else {
                db()->prepare('UPDATE users SET role = :r WHERE id = :id')->execute([':r' => $newRole, ':id' => $id]);
            }
            audit_log('user.role_changed', 'user', $id, ['role' => $beforeRole], ['role' => $newRole]);
            set_flash('success', 'Role updated.');
        }
    } elseif ($action === 'set_role') {
        set_flash('error', 'Only the Main Administrator can promote or demote administrators.');
    } elseif ($target['role'] === 'admin' && !is_platform_owner()) {
        set_flash('error', 'Only the Main Administrator can modify a delegated administrator account.');
    } elseif ($action === 'toggle_status') {
        $new = $target['status'] === 'active' ? 'suspended' : 'active';
        db()->prepare('UPDATE users SET status = :s WHERE id = :id')->execute([':s' => $new, ':id' => $id]);
        audit_log('user.status_changed', 'user', $id, ['status' => $target['status']], ['status' => $new]);
        set_flash('success', 'Account ' . ($new === 'active' ? 'reactivated.' : 'suspended.'));
    } elseif ($action === 'delete') {
        if ($target['role'] === 'admin' && !is_platform_owner()) {
            set_flash('error', 'Only the Main Administrator can remove delegated administrators.');
            redirect(self_url());
        }
        delete_avatar($target['profile_picture']);
        db()->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $id]);
        audit_log('user.deleted', 'user', $id, ['role' => $target['role']], null);
        set_flash('success', 'User deleted.');
    }
    redirect(self_url());
}

$q = trim($_GET['q'] ?? '');
$role = $_GET['role'] ?? '';
$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = "(first_name LIKE :q1 OR last_name LIKE :q2 OR email LIKE :q3)";
    $params[':q1'] = $params[':q2'] = $params[':q3'] = '%' . $q . '%';
}
if (isset(ROLES[$role])) {
    $where[] = 'role = :role';
    $params[':role'] = $role;
}
$stmt = db()->prepare('SELECT * FROM users WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC LIMIT 200');
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle   = 'Manage users';
$activePage  = 'admin';
$adminActive = 'users';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin_nav.php';
?>
<div class="page-head"><div><h1>Manage members and mentors</h1><p class="muted"><?= count($users) ?> account<?= count($users) === 1 ? '' : 's' ?> shown.</p></div></div>

<form class="filters" method="get">
  <div class="field"><label for="q">Search name or email</label><input id="q" name="q" value="<?= e($q) ?>"></div>
  <div class="field"><label for="role">Role</label>
    <select id="role" name="role"><option value="">All roles</option>
      <?php foreach (ROLES as $k => $label): ?><option value="<?= e($k) ?>" <?= $role === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select></div>
  <span></span>
  <button class="btn btn-small" type="submit">Filter</button>
</form>

<div class="table-wrap"><table class="table">
  <thead><tr><th>User</th><th>Track</th><th>Role</th><th>Status</th><th>Joined</th><th>Last login</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($users as $u): $self = (int) $u['id'] === $myId; ?>
    <tr>
      <td><div class="meta" style="margin:0"><?= avatar($u, 'xs') ?>
        <div><a href="<?= e(base()) ?>member.php?id=<?= (int) $u['id'] ?>"><?= e(full_name($u)) ?></a><br><span class="muted small"><?= e($u['email']) ?></span></div></div></td>
      <td><?= e($u['track']) ?></td>
      <td>
        <?php if ($self): ?>
          <span class="badge badge-ok"><?= e(role_label($u['role'])) ?></span> <span class="muted small">(you)</span>
        <?php elseif (is_platform_owner()): ?>
          <form method="post" class="inline-form"><?= csrf_field() ?>
            <input type="hidden" name="action" value="set_role"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
            <select name="role" aria-label="Role for <?= e(full_name($u)) ?>" onchange="this.form.submit()">
              <?php foreach (ROLES as $k => $label): if ($k === 'admin' && $u['role'] !== 'admin') continue; ?><option value="<?= e($k) ?>" <?= $u['role'] === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
          </form>
        <?php else: ?>
          <span class="badge"><?= e(role_label($u['role'])) ?></span>
        <?php endif; ?>
      </td>
      <td><span class="badge <?= $u['status'] === 'active' ? 'badge-ok' : 'badge-bad' ?>"><?= e(ucfirst($u['status'])) ?></span></td>
      <td><?= e(date('d M Y', strtotime($u['created_at']))) ?></td>
      <td><?= e(fmt_datetime($u['last_login'])) ?></td>
      <td>
        <?php if (!$self && ($u['role'] !== 'admin' || is_platform_owner())): ?>
          <div class="actions">
            <form method="post" class="inline-form"><?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle_status"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
              <button class="btn btn-small btn-outline" type="submit"><?= $u['status'] === 'active' ? 'Suspend' : 'Reactivate' ?></button></form>
            <form method="post" class="inline-form" onsubmit="return confirm('Delete this user and all their activity?');"><?= csrf_field() ?>
              <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
              <button class="btn btn-small btn-danger" type="submit">Delete</button></form>
          </div>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$users): ?><tr><td colspan="7" class="empty">No users found.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
