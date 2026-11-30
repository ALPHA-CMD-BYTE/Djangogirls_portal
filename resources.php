<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$user = current_user();
$uid  = (int) $user['id'];
$q    = trim($_GET['q'] ?? '');
$cat  = $_GET['category'] ?? '';
$track = $_GET['track'] ?? '';
$mineOnly = ($_GET['for'] ?? '') === 'me';

$where = ["r.moderation_status = 'approved'"];
$params = [':u' => $uid];
if ($q !== '') {
    $where[] = '(r.title LIKE :q1 OR r.description LIKE :q2)';
    $params[':q1'] = $params[':q2'] = '%' . $q . '%';
}
if (isset(RESOURCE_CATEGORIES[$cat])) {
    $where[] = 'r.category = :cat';
    $params[':cat'] = $cat;
}
if (in_array($track, TRACK_CHOICES, true)) {
    $where[] = 'r.track = :track';
    $params[':track'] = $track;
}
if ($mineOnly) {                                   // only the member's own tracks (+ General)
    $marks = [];
    foreach (array_values(user_tracks($uid)) as $i => $t) {
        $marks[] = ':m' . $i;
        $params[':m' . $i] = $t;
    }
    $where[] = "(r.track IN (" . implode(',', $marks) . ") OR r.track = 'General')";
}
$stmt = db()->prepare(
    'SELECT r.*, rp.user_id IS NOT NULL AS done
     FROM resources r LEFT JOIN resource_progress rp ON rp.resource_id = r.id AND rp.user_id = :u
     WHERE ' . implode(' AND ', $where) . ' ORDER BY r.track, r.id'
);
$stmt->execute($params);
$resources = $stmt->fetchAll();

$pageTitle  = 'Resources';
$activePage = 'resources';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div><h1>Learning resources</h1><p class="muted">Tutorials, guides and tools for every track. Mark items as done to build your progress.</p></div>
  <a class="btn btn-small btn-outline" href="resources.php?for=me">Only my tracks</a>
</div>

<form class="filters" method="get">
  <div class="field"><label for="q">Search</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Search resources"></div>
  <div class="field"><label for="category">Type</label>
    <select id="category" name="category"><option value="">All types</option>
      <?php foreach (RESOURCE_CATEGORIES as $k => $label): ?><option value="<?= e($k) ?>" <?= $cat === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select></div>
  <div class="field"><label for="track">Track</label>
    <select id="track" name="track"><option value="">All tracks</option>
      <?php foreach (TRACK_CHOICES as $t): ?><option value="<?= e($t) ?>" <?= $track === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
    </select></div>
  <button class="btn btn-small" type="submit">Filter</button>
</form>

<?php if ($resources): ?>
  <div class="grid grid-3">
    <?php foreach ($resources as $r) { render_resource_card($r, (bool) $r['done']); } ?>
  </div>
<?php else: ?>
  <p class="empty">No resources match your search.</p>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
