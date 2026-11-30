<?php
$base = '../';
require_once __DIR__ . '/../includes/functions.php';
require_permission('events.attendance');

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM events WHERE id = :id');
$stmt->execute([':id' => $id]);
$ev = $stmt->fetch();
if (!$ev) {
    set_flash('error', 'Event not found.');
    redirect('events.php');
}

if (post_guard()) {
    $allowed = ['registered', 'attended', 'cancelled'];
    $upd = db()->prepare('UPDATE event_registrations SET status = :s WHERE id = :rid AND event_id = :e');
    foreach (($_POST['status'] ?? []) as $rid => $status) {
        if (in_array($status, $allowed, true)) {
            $upd->execute([':s' => $status, ':rid' => (int) $rid, ':e' => $id]);
        }
    }
    set_flash('success', 'Attendance saved.');
    redirect(self_url());
}

$stmt = db()->prepare(
    'SELECT r.id AS rid, r.status, r.registered_at, u.id, u.first_name, u.last_name, u.email, u.track, u.profile_picture
     FROM event_registrations r JOIN users u ON u.id = r.user_id WHERE r.event_id = :e ORDER BY u.first_name'
);
$stmt->execute([':e' => $id]);
$rows = $stmt->fetchAll();

$pageTitle   = 'Attendance';
$activePage  = 'admin';
$adminActive = 'events';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin_nav.php';
?>
<div class="page-head">
  <div><h1>Attendance</h1><p class="muted"><?= e($ev['title']) ?> · <?= e(short_date($ev['event_date'])) ?></p></div>
  <a href="events.php">&larr; Back to events</a>
</div>
<?php if ($rows): ?>
<form method="post">
  <?= csrf_field() ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Member</th><th>Track</th><th>Registered</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><div class="meta" style="margin:0"><?= avatar($r, 'xs') ?><div><?= e(full_name($r)) ?><br><span class="muted small"><?= e($r['email']) ?></span></div></div></td>
        <td><?= e($r['track']) ?></td>
        <td><?= e(fmt_datetime($r['registered_at'])) ?></td>
        <td><select name="status[<?= (int) $r['rid'] ?>]" aria-label="Status for <?= e(full_name($r)) ?>">
          <?php foreach (['registered', 'attended', 'cancelled'] as $s): ?>
            <option value="<?= e($s) ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
          <?php endforeach; ?></select></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <button class="btn" type="submit">Save attendance</button>
</form>
<?php else: ?>
  <p class="empty">Nobody has registered for this event yet.</p>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
