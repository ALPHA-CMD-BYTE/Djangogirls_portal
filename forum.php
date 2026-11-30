<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$user = current_user();
$uid  = (int) $user['id'];
$errors = [];
$old = ['title' => '', 'category' => 'General', 'body' => ''];

if (post_guard()) {
    require_verified_account();
    $old = [
        'title'    => trim($_POST['title'] ?? ''),
        'category' => $_POST['category'] ?? '',
        'body'     => trim($_POST['body'] ?? ''),
    ];
    if (mb_strlen($old['title']) < 5 || mb_strlen($old['title']) > 150) {
        $errors['title'] = 'Title must be 5 to 150 characters.';
    }
    if (!in_array($old['category'], FORUM_CATEGORIES, true)) {
        $errors['category'] = 'Choose a category.';
    }
    if (mb_strlen($old['body']) < 10 || mb_strlen($old['body']) > 5000) {
        $errors['body'] = 'Your message must be 10 to 5000 characters.';
    }
    if (!$errors) {
        db()->prepare('INSERT INTO forum_topics (user_id, title, category, body) VALUES (:u, :t, :c, :b)')
            ->execute([':u' => $uid, ':t' => $old['title'], ':c' => $old['category'], ':b' => $old['body']]);
        set_flash('success', 'Your discussion has been posted.');
        redirect('topic.php?id=' . db()->lastInsertId());
    }
}

$q   = trim($_GET['q'] ?? '');
$cat = $_GET['category'] ?? '';
$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(t.title LIKE :q1 OR t.body LIKE :q2)';
    $params[':q1'] = $params[':q2'] = '%' . $q . '%';
}
if (in_array($cat, FORUM_CATEGORIES, true)) {
    $where[] = 't.category = :cat';
    $params[':cat'] = $cat;
}
$stmt = db()->prepare(
    'SELECT t.id, t.title, t.category, t.is_locked, t.last_activity, u.id AS uid, u.first_name, u.last_name, u.profile_picture,
            (SELECT COUNT(*) FROM forum_replies r WHERE r.topic_id = t.id) AS replies
     FROM forum_topics t JOIN users u ON u.id = t.user_id
     WHERE ' . implode(' AND ', $where) . ' ORDER BY t.last_activity DESC LIMIT 60'
);
$stmt->execute($params);
$topics = $stmt->fetchAll();

$pageTitle  = 'Community forum';
$activePage = 'forum';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div><h1>Community forum</h1><p class="muted">Ask questions, share ideas and help each other.</p></div>
</div>

<details class="card" <?= $errors ? 'open' : '' ?>>
  <summary><strong>Start a new discussion</strong></summary>
  <form method="post" novalidate style="margin-top:14px">
    <?= csrf_field() ?>
    <div class="row">
      <div class="field"><label for="title">Title</label>
        <input id="title" name="title" value="<?= e($old['title']) ?>" maxlength="150" required>
        <?php field_error($errors, 'title'); ?></div>
      <div class="field"><label for="category">Category</label>
        <select id="category" name="category">
          <?php foreach (FORUM_CATEGORIES as $c): ?><option value="<?= e($c) ?>" <?= $old['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
        </select>
        <?php field_error($errors, 'category'); ?></div>
    </div>
    <div class="field"><label for="body">Message</label>
      <textarea id="body" name="body" maxlength="5000" required><?= e($old['body']) ?></textarea>
      <?php field_error($errors, 'body'); ?></div>
    <button type="submit" class="btn btn-small">Post discussion</button>
  </form>
</details>

<form class="filters" method="get" style="margin-top:18px">
  <div class="field"><label for="q">Search</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Search discussions"></div>
  <div class="field"><label for="fcat">Category</label>
    <select id="fcat" name="category"><option value="">All categories</option>
      <?php foreach (FORUM_CATEGORIES as $c): ?><option value="<?= e($c) ?>" <?= $cat === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
    </select></div>
  <span></span>
  <button class="btn btn-small" type="submit">Filter</button>
</form>

<?php if ($topics): ?>
  <ul class="forum-list">
    <?php foreach ($topics as $t): ?>
      <li class="forum-item">
        <?= avatar(['first_name' => $t['first_name'], 'last_name' => $t['last_name'], 'profile_picture' => $t['profile_picture']], 'sm') ?>
        <div>
          <h3><a href="topic.php?id=<?= (int) $t['id'] ?>"><?= e($t['title']) ?></a> <?php if ($t['is_locked']): ?><span class="badge">Locked</span><?php endif; ?></h3>
          <p class="meta" style="margin:0">
            <span class="tag tag-soft"><?= e($t['category']) ?></span>
            <span class="muted small">by <?= e($t['first_name'] . ' ' . $t['last_name']) ?> · <?= e(time_ago($t['last_activity'])) ?></span>
          </p>
        </div>
        <div class="count"><strong><?= (int) $t['replies'] ?></strong><span class="muted small">replies</span></div>
      </li>
    <?php endforeach; ?>
  </ul>
<?php else: ?>
  <p class="empty">No discussions found. Be the first to post!</p>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
