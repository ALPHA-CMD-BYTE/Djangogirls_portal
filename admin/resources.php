<?php
$base = '../';
require_once __DIR__ . '/../includes/functions.php';
require_permission('resources.manage');

if (post_guard() && ($_POST['action'] ?? '') === 'delete') {
    db()->prepare('DELETE FROM resources WHERE id = :id')->execute([':id' => (int) ($_POST['id'] ?? 0)]);
    set_flash('success', 'Resource deleted.');
    redirect('resources.php');
}

$rows = db()->query(
    'SELECT r.*, (SELECT COUNT(*) FROM resource_progress p WHERE p.resource_id = r.id) AS completions
     FROM resources r ORDER BY r.track, r.id'
)->fetchAll();

$pageTitle   = 'Manage resources';
$activePage  = 'admin';
$adminActive = 'resources';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin_nav.php';
?>
<div class="page-head">
  <div><h1>Manage resources</h1><p class="muted">Add tutorials, guides and links to the learning library.</p></div>
  <a class="btn" href="resource_form.php">+ New resource</a>
</div>
<div class="table-wrap"><table class="table">
  <thead><tr><th>Title</th><th>Type</th><th>Track</th><th>Views</th><th>Completed</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><a href="<?= e(base()) ?>resource.php?id=<?= (int) $r['id'] ?>"><?= e($r['title']) ?></a></td>
      <td><?= e(RESOURCE_CATEGORIES[$r['category']] ?? '') ?></td>
      <td><?= e($r['track']) ?></td>
      <td><?= (int) $r['views'] ?></td>
      <td><?= (int) $r['completions'] ?></td>
      <td><div class="actions">
        <a class="btn btn-small btn-outline" href="resource_form.php?id=<?= (int) $r['id'] ?>">Edit</a>
        <form method="post" class="inline-form" onsubmit="return confirm('Delete this resource?');"><?= csrf_field() ?>
          <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <button class="btn btn-small btn-danger" type="submit">Delete</button></form>
      </div></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="empty">No resources yet.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
