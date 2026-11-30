<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
process_resource_post();

$uid = (int) current_user()['id'];
$id  = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT r.*, rp.user_id IS NOT NULL AS done
     FROM resources r LEFT JOIN resource_progress rp ON rp.resource_id = r.id AND rp.user_id = :u
     WHERE r.id = :id AND r.moderation_status = :approved'
);
$stmt->execute([':u' => $uid, ':id' => $id, ':approved' => 'approved']);
$r = $stmt->fetch();
if (!$r) {
    set_flash('error', 'That resource could not be found.');
    redirect('resources.php');
}
db()->prepare('UPDATE resources SET views = views + 1 WHERE id = :id')->execute([':id' => $id]);   // for analytics

$pageTitle  = $r['title'];
$activePage = 'resources';
require __DIR__ . '/includes/header.php';
?>
<p><a href="resources.php">&larr; All resources</a></p>
<article class="card">
  <div class="meta">
    <span class="tag"><?= e(RESOURCE_CATEGORIES[$r['category']] ?? '') ?></span>
    <span class="tag tag-soft"><?= e($r['track']) ?></span>
    <?php if ($r['done']): ?><span class="badge badge-ok">Completed</span><?php endif; ?>
  </div>
  <h1 style="margin-top:10px"><?= e($r['title']) ?></h1>
  <p class="muted"><?= e($r['description']) ?></p>

  <?php if ($r['body']): ?>
    <div class="prose">
      <?php foreach (preg_split('/\R{2,}/', trim($r['body'])) as $para): ?>
        <p><?= nl($para) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($r['file_path']): ?><p><a class="btn btn-small btn-outline" href="download.php?id=<?= (int) $r['id'] ?>">Download attached material</a></p><?php endif; ?>

  <?php if ($r['url']): ?>
    <p><a class="btn btn-small btn-outline" href="<?= e($r['url']) ?>" target="_blank" rel="noopener noreferrer">Open external link &#8599;</a></p>
  <?php endif; ?>

  <form method="post" style="margin-top:16px">
    <?= csrf_field() ?>
    <input type="hidden" name="resource_id" value="<?= (int) $r['id'] ?>">
    <?php if ($r['done']): ?>
      <input type="hidden" name="action" value="uncomplete">
      <button type="submit" class="btn btn-outline">Mark as not completed</button>
    <?php else: ?>
      <input type="hidden" name="action" value="complete">
      <button type="submit" class="btn">Mark as completed</button>
    <?php endif; ?>
  </form>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>
