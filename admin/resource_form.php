<?php
$base = '../';
require_once __DIR__ . '/../includes/functions.php';
require_permission('resources.manage');

$id = (int) ($_GET['id'] ?? 0);
$r = ['title' => '', 'description' => '', 'body' => '', 'url' => '', 'category' => 'tutorial', 'track' => 'General'];
if ($id > 0) {
    $stmt = db()->prepare('SELECT * FROM resources WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $found = $stmt->fetch();
    if (!$found) {
        set_flash('error', 'Resource not found.');
        redirect('resources.php');
    }
    $r = $found;
    $r['body'] = (string) $r['body'];
    $r['url'] = (string) $r['url'];
}

$errors = [];
if (post_guard()) {
    $r = [
        'title'       => trim($_POST['title'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'body'        => trim($_POST['body'] ?? ''),
        'url'         => trim($_POST['url'] ?? ''),
        'category'    => $_POST['category'] ?? '',
        'track'       => $_POST['track'] ?? '',
    ];
    if (mb_strlen($r['title']) < 3 || mb_strlen($r['title']) > 150) { $errors['title'] = 'Title must be 3 to 150 characters.'; }
    if (mb_strlen($r['description']) < 5 || mb_strlen($r['description']) > 255) { $errors['description'] = 'Short description must be 5 to 255 characters.'; }
    if (!isset(RESOURCE_CATEGORIES[$r['category']])) { $errors['category'] = 'Choose a type.'; }
    if (!in_array($r['track'], TRACK_CHOICES, true)) { $errors['track'] = 'Choose a track.'; }
    if ($r['url'] !== '' && (!preg_match('#^https?://#i', $r['url']) || !filter_var($r['url'], FILTER_VALIDATE_URL) || strlen($r['url']) > 255)) {
        $errors['url'] = 'Enter a full link starting with http:// or https://';
    }
    if ($r['body'] === '' && $r['url'] === '') { $errors['body'] = 'Add the lesson text or an external link (or both).'; }

    if (!$errors) {
        $vals = [':t' => $r['title'], ':d' => $r['description'], ':b' => $r['body'] !== '' ? $r['body'] : null,
                 ':u' => $r['url'] !== '' ? $r['url'] : null, ':c' => $r['category'], ':tr' => $r['track']];
        if ($id > 0) {
            db()->prepare('UPDATE resources SET title=:t, description=:d, body=:b, url=:u, category=:c, track=:tr WHERE id=:id')
                ->execute($vals + [':id' => $id]);
            set_flash('success', 'Resource updated.');
        } else {
            db()->prepare('INSERT INTO resources (title, description, body, url, category, track, created_by) VALUES (:t, :d, :b, :u, :c, :tr, :by)')
                ->execute($vals + [':by' => (int) current_user()['id']]);
            set_flash('success', 'Resource added.');
        }
        redirect('resources.php');
    }
}

$pageTitle   = $id > 0 ? 'Edit resource' : 'New resource';
$activePage  = 'admin';
$adminActive = 'resources';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin_nav.php';
?>
<div class="page-head"><h1><?= e($pageTitle) ?></h1><a href="resources.php">&larr; Back to resources</a></div>
<section class="card form-narrow">
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <div class="field"><label for="title">Title</label><input id="title" name="title" value="<?= e($r['title']) ?>" required>
      <?php field_error($errors, 'title'); ?></div>
    <div class="field"><label for="description">Short description</label><input id="description" name="description" maxlength="255" value="<?= e($r['description']) ?>" required>
      <?php field_error($errors, 'description'); ?></div>
    <div class="row">
      <div class="field"><label for="category">Type</label>
        <select id="category" name="category">
          <?php foreach (RESOURCE_CATEGORIES as $k => $label): ?><option value="<?= e($k) ?>" <?= $r['category'] === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select><?php field_error($errors, 'category'); ?></div>
      <div class="field"><label for="track">Track</label>
        <select id="track" name="track">
          <?php foreach (TRACK_CHOICES as $t): ?><option value="<?= e($t) ?>" <?= $r['track'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select><?php field_error($errors, 'track'); ?></div>
    </div>
    <div class="field"><label for="body">Lesson text (separate paragraphs with a blank line)</label>
      <textarea id="body" name="body" style="min-height:180px"><?= e($r['body']) ?></textarea>
      <?php field_error($errors, 'body'); ?></div>
    <div class="field"><label for="url">External link (optional)</label><input id="url" type="url" name="url" value="<?= e($r['url']) ?>" placeholder="https://">
      <?php field_error($errors, 'url'); ?></div>
    <button class="btn" type="submit"><?= $id > 0 ? 'Save changes' : 'Add resource' ?></button>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
