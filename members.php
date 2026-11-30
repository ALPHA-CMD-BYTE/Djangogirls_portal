<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$q     = trim($_GET['q'] ?? '');
$track = $_GET['track'] ?? '';
$role  = $_GET['role'] ?? '';

$where = ["status = 'active'", "verification_status = 'approved'"];
$params = [];
if ($q !== '') {
    $where[] = "(first_name LIKE :q1 OR last_name LIKE :q2 OR CONCAT(first_name, ' ', last_name) LIKE :q3)";
    $params[':q1'] = $params[':q2'] = $params[':q3'] = '%' . $q . '%';
}
if (in_array($track, TRACKS, true)) {
    $where[] = 'track = :track';
    $params[':track'] = $track;
}
if (isset(ROLES[$role]) && $role !== 'admin') {
    $where[] = 'role = :role';
    $params[':role'] = $role;
}
$stmt = db()->prepare(
    "SELECT id, first_name, last_name, role, track, location, profile_picture
     FROM users WHERE " . implode(' AND ', $where) . " AND role <> 'admin'
     ORDER BY (role = 'mentor') DESC, first_name LIMIT 60"
);
$stmt->execute($params);
$members = $stmt->fetchAll();

$pageTitle  = 'Members';
$activePage = 'members';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div><h1>Members and mentors</h1><p class="muted">Meet the people in our community.</p></div>
</div>

<form class="filters" method="get">
  <div class="field"><label for="q">Search by name</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="e.g. Fatmata"></div>
  <div class="field"><label for="track">Track</label>
    <select id="track" name="track"><option value="">All tracks</option>
      <?php foreach (TRACKS as $t): ?><option value="<?= e($t) ?>" <?= $track === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
    </select></div>
  <div class="field"><label for="role">Role</label>
    <select id="role" name="role"><option value="">Everyone</option>
      <option value="member" <?= $role === 'member' ? 'selected' : '' ?>>Members</option>
      <option value="mentor" <?= $role === 'mentor' ? 'selected' : '' ?>>Mentors</option>
    </select></div>
  <button class="btn btn-small" type="submit">Filter</button>
</form>

<?php if ($members): ?>
  <div class="members-grid">
    <?php foreach ($members as $m): ?>
      <article class="card member-card">
        <?= avatar($m) ?>
        <h3><a href="member.php?id=<?= (int) $m['id'] ?>"><?= e(full_name($m)) ?></a></h3>
        <p class="meta" style="justify-content:center">
          <span class="badge <?= $m['role'] === 'mentor' ? 'badge-ok' : '' ?>"><?= e(role_label($m['role'])) ?></span>
          <span class="tag tag-soft"><?= e($m['track']) ?></span>
        </p>
        <?php if ($m['location']): ?><p class="muted small"><?= e($m['location']) ?></p><?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <p class="empty">No members match your search.</p>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
