<?php
$base = '../';
require_once __DIR__ . '/../includes/functions.php';
require_permission('community.moderate');

if (post_guard()) {
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        db()->prepare('DELETE FROM forum_topics WHERE id = :id')->execute([':id' => $id]);
        set_flash('success', 'Discussion deleted.');
    } elseif ($action === 'toggle_lock') {
        db()->prepare('UPDATE forum_topics SET is_locked = 1 - is_locked WHERE id = :id')->execute([':id' => $id]);
        set_flash('success', 'Discussion updated.');
    }
    redirect('forum.php');
}

$topics = db()->query(
    'SELECT t.id, t.title, t.category, t.is_locked, t.created_at, u.first_name, u.last_name,
            (SELECT COUNT(*) FROM forum_replies r WHERE r.topic_id = t.id) AS replies
     FROM forum_topics t JOIN users u ON u.id = t.user_id ORDER BY t.last_activity DESC'
)->fetchAll();

$pageTitle   = 'Moderate forum';
$activePage  = 'admin';
$adminActive = 'forum';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin_nav.php';
?>
<div class="page-head"><div><h1>Moderate forum</h1><p class="muted">Lock or remove discussions. Individual replies can be removed inside each discussion.</p></div></div>
<div class="table-wrap"><table class="table">
  <thead><tr><th>Discussion</th><th>Category</th><th>Author</th><th>Replies</th><th>Posted</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($topics as $t): ?>
    <tr>
      <td><a href="<?= e(base()) ?>topic.php?id=<?= (int) $t['id'] ?>"><?= e($t['title']) ?></a> <?= $t['is_locked'] ? '<span class="badge">Locked</span>' : '' ?></td>
      <td><?= e($t['category']) ?></td>
      <td><?= e(full_name($t)) ?></td>
      <td><?= (int) $t['replies'] ?></td>
      <td><?= e(time_ago($t['created_at'])) ?></td>
      <td><div class="actions">
        <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_lock"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
          <button class="btn btn-small btn-outline" type="submit"><?= $t['is_locked'] ? 'Unlock' : 'Lock' ?></button></form>
        <form method="post" class="inline-form" onsubmit="return confirm('Delete this discussion and its replies?');"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
          <button class="btn btn-small btn-danger" type="submit">Delete</button></form>
      </div></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$topics): ?><tr><td colspan="6" class="empty">No discussions yet.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
