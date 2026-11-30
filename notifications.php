<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
if (!platform_schema_ready()) { set_flash('error', 'Please apply the platform upgrade database migration first.'); redirect('dashboard.php'); }
$uid = (int) current_user()['id'];
if (post_guard()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'read_one') {
        db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = :id AND recipient_id = :u')
            ->execute([':id' => (int) ($_POST['id'] ?? 0), ':u' => $uid]);
    } elseif ($action === 'read_all') {
        db()->prepare('UPDATE notifications SET is_read = 1 WHERE recipient_id = :u')->execute([':u' => $uid]);
    }
    redirect('notifications.php');
}
$stmt = db()->prepare('SELECT n.*, u.first_name, u.last_name, u.profile_picture FROM notifications n LEFT JOIN users u ON u.id = n.actor_id WHERE n.recipient_id = :u ORDER BY n.created_at DESC LIMIT 100');
$stmt->execute([':u' => $uid]);
$items = $stmt->fetchAll();
$pageTitle = 'Notifications';
$activePage = 'notifications';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div><h1>Notifications</h1><p class="muted">Mentorship requests, new messages, content decisions and learning updates.</p></div><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="read_all"><button class="btn btn-small btn-outline" type="submit">Mark all as read</button></form></div>
<?php foreach ($items as $n): ?>
  <article class="notification-item<?= !$n['is_read'] ? ' unread' : '' ?>">
    <?php if ($n['profile_picture']): ?><img src="<?= e(UPLOAD_URL . $n['profile_picture']) ?>" class="avatar avatar-sm" alt="Profile picture"><?php else: ?><span class="avatar avatar-sm" aria-hidden="true"><?= e($n['first_name'] ? initials($n['first_name'], $n['last_name']) : 'DG') ?></span><?php endif; ?>
    <div style="flex:1;min-width:0"><strong><?= e($n['title']) ?></strong><p><?= e($n['body']) ?></p><small class="muted"><?= e(local_datetime($n['created_at'])) ?></small><div class="approval-actions">
      <?php if ($n['target_url']): ?><a class="btn btn-small btn-outline" href="<?= e($n['target_url']) ?>">Open</a><?php endif; ?>
      <?php if (!$n['is_read']): ?><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="read_one"><input type="hidden" name="id" value="<?= (int) $n['id'] ?>"><button class="btn btn-small btn-outline" type="submit">Mark read</button></form><?php endif; ?>
    </div></div>
  </article>
<?php endforeach; ?>
<?php if (!$items): ?><div class="empty-state">You are all caught up. New notifications will appear here.</div><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
