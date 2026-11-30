<?php
$base = '../';
require_once __DIR__ . '/../includes/functions.php';
owner_only();
$pdo = db();

if (post_guard()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'promote') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT id, role, status FROM users WHERE id = :id");
        $stmt->execute([':id' => $userId]);
        $target = $stmt->fetch();
        $roleIds = array_values(array_unique(array_filter(array_map('intval', $_POST['role_ids'] ?? []))));
        $validRoleIds = [];
        if ($roleIds) {
            $validQuery = $pdo->query('SELECT id FROM admin_roles');
            $validRoleIds = array_map('intval', $validQuery->fetchAll(PDO::FETCH_COLUMN));
            $roleIds = array_values(array_intersect($roleIds, $validRoleIds));
        }
        if (!$target || !in_array($target['role'], ['member', 'mentor'], true) || $target['status'] !== 'active') {
            set_flash('error', 'Choose an active member or mentor who is not already an administrator.');
        } elseif (!$roleIds) {
            set_flash('error', 'Assign at least one administrator responsibility during promotion.');
        } else {
            $pdo->beginTransaction();
            try {
                $pdo->prepare("UPDATE users SET admin_previous_role = :previous_role, role = 'admin' WHERE id = :id")->execute([':previous_role' => $target['role'], ':id' => $userId]);
                $assign = $pdo->prepare('INSERT IGNORE INTO user_admin_roles (user_id, role_id, assigned_by) VALUES (:u, :r, :by)');
                foreach ($roleIds as $rid) $assign->execute([':u' => $userId, ':r' => $rid, ':by' => (int) current_user()['id']]);
                $pdo->commit();
                audit_log('administrator.promoted', 'user', $userId, ['role' => $target['role']], ['role' => 'admin', 'role_ids' => $roleIds]);
                notify_user($userId, 'administrator', 'Administrator access granted', 'You have been appointed as a delegated administrator. Your access is limited to the roles and permissions assigned to you.', 'admin/index.php', (int) current_user()['id']);
                set_flash('success', 'Administrator appointed. Assigned roles and permissions are now active.');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                set_flash('error', 'Administrator promotion could not be completed.');
            }
        }
    } elseif ($action === 'create_role') {
        $name = trim($_POST['role_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $selected = array_values(array_unique(array_filter($_POST['permissions'] ?? [], 'is_string')));
        $all = $pdo->query('SELECT permission_key FROM permissions')->fetchAll(PDO::FETCH_COLUMN);
        $selected = array_values(array_intersect($selected, $all));
        if ($selected && !in_array('admin.access', $selected, true)) $selected[] = 'admin.access';
        if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
            set_flash('error', 'Role names must contain 3 to 100 characters.');
        } else {
            $pdo->beginTransaction();
            try {
                $pdo->prepare('INSERT INTO admin_roles (role_name, description, created_by) VALUES (:n, :d, :u)')
                    ->execute([':n' => $name, ':d' => $description ?: null, ':u' => (int) current_user()['id']]);
                $roleId = (int) $pdo->lastInsertId();
                $ins = $pdo->prepare('INSERT INTO admin_role_permissions (role_id, permission_key) VALUES (:r, :p)');
                foreach ($selected as $permission) $ins->execute([':r' => $roleId, ':p' => $permission]);
                $pdo->commit();
                audit_log('administrator.role_created', 'admin_role', $roleId, null, ['name' => $name, 'permissions' => $selected]);
                set_flash('success', 'Custom administrator role created.');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                set_flash('error', 'The role could not be created. Check that the role name is unique.');
            }
        }
    } elseif ($action === 'update_role') {
        $roleId = (int) ($_POST['role_id'] ?? 0);
        $name = trim($_POST['role_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $selected = array_values(array_unique(array_filter($_POST['permissions'] ?? [], 'is_string')));
        $all = $pdo->query('SELECT permission_key FROM permissions')->fetchAll(PDO::FETCH_COLUMN);
        $selected = array_values(array_intersect($selected, $all));
        if ($selected && !in_array('admin.access', $selected, true)) $selected[] = 'admin.access';
        $exists = $pdo->prepare('SELECT id FROM admin_roles WHERE id = :id');
        $exists->execute([':id' => $roleId]);
        if (!$exists->fetchColumn() || mb_strlen($name) < 3 || mb_strlen($name) > 100) {
            set_flash('error', 'Choose an existing role and provide a valid role name.');
        } else {
            $pdo->beginTransaction();
            try {
                $pdo->prepare('UPDATE admin_roles SET role_name = :n, description = :d WHERE id = :id')
                    ->execute([':n' => $name, ':d' => $description ?: null, ':id' => $roleId]);
                $pdo->prepare('DELETE FROM admin_role_permissions WHERE role_id = :id')->execute([':id' => $roleId]);
                $ins = $pdo->prepare('INSERT INTO admin_role_permissions (role_id, permission_key) VALUES (:r, :p)');
                foreach ($selected as $permission) $ins->execute([':r' => $roleId, ':p' => $permission]);
                $pdo->commit();
                audit_log('administrator.role_updated', 'admin_role', $roleId, null, ['name' => $name, 'permissions' => $selected]);
                set_flash('success', 'Administrator role and duties updated.');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                set_flash('error', 'The role could not be updated. The name may already be in use.');
            }
        }
    } elseif ($action === 'assign_role') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $roleId = (int) ($_POST['role_id'] ?? 0);
        $check = $pdo->prepare("SELECT id FROM users WHERE id = :u AND role = 'admin' AND is_platform_owner = 0");
        $check->execute([':u' => $userId]);
        $validRole = $pdo->prepare('SELECT id FROM admin_roles WHERE id = :r');
        $validRole->execute([':r' => $roleId]);
        if ($check->fetchColumn() && $validRole->fetchColumn()) {
            $pdo->prepare('INSERT IGNORE INTO user_admin_roles (user_id, role_id, assigned_by) VALUES (:u, :r, :by)')
                ->execute([':u' => $userId, ':r' => $roleId, ':by' => (int) current_user()['id']]);
            audit_log('administrator.role_assigned', 'user', $userId, null, ['role_id' => $roleId]);
            set_flash('success', 'Administrator responsibility assigned.');
        } else set_flash('error', 'That delegated administrator could not be found.');
    } elseif ($action === 'permission_override') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $permission = (string) ($_POST['permission_key'] ?? '');
        $allowed = ($_POST['allowed'] ?? '1') === '1' ? 1 : 0;
        $check = $pdo->prepare("SELECT id FROM users WHERE id = :u AND role = 'admin' AND is_platform_owner = 0");
        $check->execute([':u' => $userId]);
        $permissionCheck = $pdo->prepare('SELECT 1 FROM permissions WHERE permission_key = :p');
        $permissionCheck->execute([':p' => $permission]);
        if ($check->fetchColumn() && $permissionCheck->fetchColumn()) {
            $pdo->prepare(
                'INSERT INTO user_permission_overrides (user_id, permission_key, allowed, updated_by)
                 VALUES (:u, :p, :a, :by)
                 ON DUPLICATE KEY UPDATE allowed = VALUES(allowed), updated_by = VALUES(updated_by)'
            )->execute([':u' => $userId, ':p' => $permission, ':a' => $allowed, ':by' => (int) current_user()['id']]);
            audit_log('administrator.permission_changed', 'user', $userId, null, ['permission' => $permission, 'allowed' => $allowed]);
            set_flash('success', 'Individual permission override saved.');
        } else set_flash('error', 'Select a valid delegated administrator and permission.');
    } elseif ($action === 'remove_override') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $permission = (string) ($_POST['permission_key'] ?? '');
        $pdo->prepare('DELETE FROM user_permission_overrides WHERE user_id = :u AND permission_key = :p')
            ->execute([':u' => $userId, ':p' => $permission]);
        audit_log('administrator.permission_override_removed', 'user', $userId, ['permission' => $permission], null);
        set_flash('success', 'Individual override removed. The assigned roles now determine this permission.');
    } elseif ($action === 'remove_role') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $roleId = (int) ($_POST['role_id'] ?? 0);
        $check = $pdo->prepare("SELECT id FROM users WHERE id = :u AND role = 'admin' AND is_platform_owner = 0");
        $check->execute([':u' => $userId]);
        if ($check->fetchColumn()) {
            $pdo->prepare('DELETE FROM user_admin_roles WHERE user_id = :u AND role_id = :r')->execute([':u' => $userId, ':r' => $roleId]);
            audit_log('administrator.role_removed', 'user', $userId, ['role_id' => $roleId], null);
            set_flash('success', 'Administrator role removed.');
        } else set_flash('error', 'The delegated administrator could not be found.');
    } elseif ($action === 'demote') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT id, role, admin_previous_role, is_platform_owner FROM users WHERE id = :id");
        $stmt->execute([':id' => $userId]);
        $target = $stmt->fetch();
        if (!$target || $target['role'] !== 'admin' || $target['is_platform_owner']) {
            set_flash('error', 'The Main Administrator cannot be demoted.');
        } else {
            $restoredRole = in_array($target['admin_previous_role'], ['member', 'mentor'], true) ? $target['admin_previous_role'] : 'member';
            $pdo->prepare("UPDATE users SET role = :role, admin_previous_role = NULL WHERE id = :id")->execute([':role' => $restoredRole, ':id' => $userId]);
            $pdo->prepare('DELETE FROM user_admin_roles WHERE user_id = :id')->execute([':id' => $userId]);
            $pdo->prepare('DELETE FROM user_permission_overrides WHERE user_id = :id')->execute([':id' => $userId]);
            audit_log('administrator.demoted', 'user', $userId, ['role' => 'admin'], ['role' => $restoredRole]);
            notify_user($userId, 'administrator', 'Administrator access removed', 'Your delegated administrator privileges have been removed.', 'dashboard.php', (int) current_user()['id']);
            set_flash('success', 'Administrator privileges removed.');
        }
    }
    redirect('administrator_management.php');
}

$roles = $pdo->query('SELECT r.*, (SELECT COUNT(*) FROM admin_role_permissions p WHERE p.role_id = r.id) AS permission_count FROM admin_roles r ORDER BY r.role_name')->fetchAll();
$permissions = $pdo->query('SELECT * FROM permissions ORDER BY permission_key')->fetchAll();
$eligible = $pdo->query("SELECT id, first_name, last_name, email, role FROM users WHERE role IN ('member','mentor') AND status='active' ORDER BY first_name, last_name")->fetchAll();
$admins = $pdo->query(
    "SELECT u.id, u.first_name, u.last_name, u.email, u.status, u.profile_picture, MIN(ur.assigned_at) AS appointed_at,
       GROUP_CONCAT(DISTINCT r.role_name ORDER BY r.role_name SEPARATOR ', ') AS assigned_roles,
       (SELECT COUNT(*) FROM user_permission_overrides o WHERE o.user_id = u.id) AS overrides
     FROM users u LEFT JOIN user_admin_roles ur ON ur.user_id = u.id LEFT JOIN admin_roles r ON r.id = ur.role_id
     WHERE u.role='admin' AND u.is_platform_owner=0 GROUP BY u.id ORDER BY u.created_at DESC"
)->fetchAll();
$overrideStmt = $pdo->prepare('SELECT permission_key, allowed FROM user_permission_overrides WHERE user_id = :u ORDER BY permission_key');

$pageTitle = 'Administrator management';
$activePage = 'admin';
$adminActive = 'administrators';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin_nav.php';
?>
<div class="page-head"><div><h1>Administrator management</h1><p class="muted">The platform owner remains the highest authority. Delegated administrators receive only the roles and individual permissions assigned here.</p></div><span class="badge badge-ok">Main Administrator / Owner</span></div>

<section class="card">
  <h2>Promote an existing member or mentor</h2>
  <p class="muted">Promotion does not grant unrestricted access. Choose one or more responsibilities; add individual overrides afterwards.</p>
  <form method="post" class="stack">
    <?= csrf_field() ?><input type="hidden" name="action" value="promote">
    <div class="field"><label for="user_id">Account</label><select name="user_id" id="user_id" required><option value="">Select a member or mentor</option><?php foreach ($eligible as $u): ?><option value="<?= (int) $u['id'] ?>"><?= e(full_name($u)) ?> · <?= e(ucfirst($u['role'])) ?> · <?= e($u['email']) ?></option><?php endforeach; ?></select></div>
    <fieldset class="field fieldset"><legend>Initial responsibilities</legend><div class="check-grid"><?php foreach ($roles as $r): ?><label><input type="checkbox" name="role_ids[]" value="<?= (int) $r['id'] ?>"> <?= e($r['role_name']) ?></label><?php endforeach; ?></div></fieldset>
    <button class="btn" type="submit">Promote to delegated administrator</button>
  </form>
</section>

<section class="card">
  <h2>Create a custom administrator role</h2>
  <form method="post" class="stack">
    <?= csrf_field() ?><input type="hidden" name="action" value="create_role">
    <div class="field"><label for="role_name">Role name</label><input id="role_name" name="role_name" maxlength="100" required></div>
    <div class="field"><label for="description">Responsibilities</label><textarea id="description" name="description" maxlength="255"></textarea></div>
    <fieldset class="field fieldset"><legend>Permissions included in this role</legend><div class="check-grid"><?php foreach ($permissions as $p): ?><label><input type="checkbox" name="permissions[]" value="<?= e($p['permission_key']) ?>"> <span><strong><?= e($p['permission_key']) ?></strong><br><small class="muted"><?= e($p['description']) ?></small></span></label><?php endforeach; ?></div></fieldset>
    <button class="btn" type="submit">Create custom role</button>
  </form>
</section>

<section>
  <div class="page-head"><div><h2>Review and edit administrator roles</h2><p class="muted">Update a role's title, duties and permission set. Changes apply to everyone assigned to that role.</p></div></div>
  <?php $rolePermissionQuery = $pdo->prepare('SELECT permission_key FROM admin_role_permissions WHERE role_id = :r'); ?>
  <?php foreach ($roles as $r): $rolePermissionQuery->execute([':r' => $r['id']]); $rolePermissionSet = $rolePermissionQuery->fetchAll(PDO::FETCH_COLUMN); ?>
    <article class="card"><form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="action" value="update_role"><input type="hidden" name="role_id" value="<?= (int) $r['id'] ?>"><div class="two-col"><div class="field"><label>Role name</label><input name="role_name" value="<?= e($r['role_name']) ?>" maxlength="100" required></div><div class="field"><label>Responsibilities</label><input name="description" value="<?= e($r['description']) ?>" maxlength="255"></div></div><fieldset class="field fieldset"><legend>Permissions</legend><div class="check-grid"><?php foreach ($permissions as $p): ?><label><input type="checkbox" name="permissions[]" value="<?= e($p['permission_key']) ?>" <?= in_array($p['permission_key'], $rolePermissionSet, true) ? 'checked' : '' ?>> <?= e($p['permission_key']) ?></label><?php endforeach; ?></div></fieldset><button class="btn btn-small" type="submit">Save role changes</button></form></article>
  <?php endforeach; ?>
</section>
<section>
  <div class="page-head"><div><h2>Delegated administrators</h2><p class="muted"><?= count($admins) ?> active administrator record(s).</p></div></div>
  <?php foreach ($admins as $a): ?>
    <article class="approval-card">
      <div class="page-head"><div class="meta"><?= avatar($a, 'sm') ?><div><h3><?= e(full_name($a)) ?></h3><p class="muted small"><?= e($a['email']) ?> · Appointed <?= e($a['appointed_at'] ? date('d M Y', strtotime($a['appointed_at'])) : 'Not recorded') ?></p><p><strong>Assigned roles:</strong> <?= e($a['assigned_roles'] ?: 'No roles assigned') ?></p></div></div><span class="badge <?= $a['status'] === 'active' ? 'badge-ok' : 'badge-bad' ?>"><?= e(ucfirst($a['status'])) ?></span></div>
      <div class="two-col">
        <form method="post" class="stack">
          <?= csrf_field() ?><input type="hidden" name="action" value="assign_role"><input type="hidden" name="user_id" value="<?= (int) $a['id'] ?>">
          <div class="field"><label>Add a role</label><select name="role_id" required><option value="">Choose responsibility</option><?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>"><?= e($r['role_name']) ?></option><?php endforeach; ?></select></div><button class="btn btn-small" type="submit">Assign role</button>
        </form>
        <form method="post" class="stack">
          <?= csrf_field() ?><input type="hidden" name="action" value="permission_override"><input type="hidden" name="user_id" value="<?= (int) $a['id'] ?>">
          <div class="field"><label>Individual permission</label><select name="permission_key" required><?php foreach ($permissions as $p): ?><option value="<?= e($p['permission_key']) ?>"><?= e($p['permission_key']) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label>Decision</label><select name="allowed"><option value="1">Grant this permission</option><option value="0">Revoke this permission</option></select></div>
          <button class="btn btn-small btn-outline" type="submit">Save override</button>
        </form>
      </div>
      <?php $assignedRoleStmt = $pdo->prepare('SELECT r.id, r.role_name FROM user_admin_roles ur JOIN admin_roles r ON r.id = ur.role_id WHERE ur.user_id = :u ORDER BY r.role_name'); $assignedRoleStmt->execute([':u' => $a['id']]); $assignedRoleRows = $assignedRoleStmt->fetchAll(); ?>
      <?php if ($assignedRoleRows): ?><div class="chips"><?php foreach ($assignedRoleRows as $ar): ?><span class="tag"><?= e($ar['role_name']) ?><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="remove_role"><input type="hidden" name="user_id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="role_id" value="<?= (int) $ar['id'] ?>"><button class="btn btn-small btn-outline" type="submit">Remove role</button></form></span><?php endforeach; ?></div><?php endif; ?>
      <?php $overrideStmt->execute([':u' => $a['id']]); $overrides = $overrideStmt->fetchAll(); if ($overrides): ?>
        <p class="small"><strong>Individual overrides:</strong></p>
        <div class="chips"><?php foreach ($overrides as $o): ?><span class="tag"><?= e($o['permission_key']) ?>: <?= $o['allowed'] ? 'Granted' : 'Revoked' ?></span><form method="post" class="inline-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="remove_override"><input type="hidden" name="user_id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="permission_key" value="<?= e($o['permission_key']) ?>"><button type="submit" class="btn btn-small btn-outline">Clear</button></form><?php endforeach; ?></div>
      <?php endif; ?>
      <div class="approval-actions">
        <form method="post" class="inline-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="demote"><input type="hidden" name="user_id" value="<?= (int) $a['id'] ?>"><button class="btn btn-small btn-danger" type="submit" onclick="return confirm('Remove this administrator and all delegated permissions?')">Remove administrator privileges</button></form>
        <a href="audit.php?actor=<?= (int) $a['id'] ?>" class="btn btn-small btn-outline">View activity</a>
      </div>
    </article>
  <?php endforeach; ?>
  <?php if (!$admins): ?><div class="empty-state">No delegated administrators have been appointed yet.</div><?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
