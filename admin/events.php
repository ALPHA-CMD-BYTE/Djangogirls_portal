<?php
$base = '../';
require_once __DIR__ . '/../includes/functions.php';
require_permission('events.manage');

if (post_guard() && ($_POST['action'] ?? '') === 'delete') {
    db()->prepare('DELETE FROM events WHERE id = :id')->execute([':id' => (int) ($_POST['id'] ?? 0)]);
    set_flash('success', 'Event deleted.');
    redirect('events.php');
}

$events = db()->query(
    "SELECT e.*,
            SUM(r.status <> 'cancelled') AS registered,
            SUM(r.status = 'attended') AS attended
     FROM events e LEFT JOIN event_registrations r ON r.event_id = e.id
     GROUP BY e.id ORDER BY e.event_date DESC, e.start_time"
)->fetchAll();

$pageTitle   = 'Manage events';
$activePage  = 'admin';
$adminActive = 'events';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin_nav.php';
?>
<div class="page-head">
  <div><h1>Manage events</h1><p class="muted">Create workshops, events and training sessions and record attendance.</p></div>
  <a class="btn" href="event_form.php">+ New event</a>
</div>

<div class="table-wrap"><table class="table">
  <thead><tr><th>Date</th><th>Title</th><th>Type</th><th>Track</th><th>Registered</th><th>Attended</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($events as $ev): $past = $ev['event_date'] < date('Y-m-d'); ?>
    <tr>
      <td><?= e(short_date($ev['event_date'])) ?><br><span class="muted small"><?= e(fmt_time($ev['start_time'])) ?><?= $past ? ' · past' : '' ?></span></td>
      <td><a href="<?= e(base()) ?>event.php?id=<?= (int) $ev['id'] ?>"><?= e($ev['title']) ?></a></td>
      <td><?= e(EVENT_TYPES[$ev['event_type']] ?? '') ?></td>
      <td><?= e($ev['track']) ?></td>
      <td><?= (int) $ev['registered'] ?><?= (int) $ev['capacity'] > 0 ? ' / ' . (int) $ev['capacity'] : '' ?></td>
      <td><?= (int) $ev['attended'] ?></td>
      <td><div class="actions">
        <a class="btn btn-small btn-outline" href="attendees.php?id=<?= (int) $ev['id'] ?>">Attendance</a>
        <a class="btn btn-small btn-outline" href="event_form.php?id=<?= (int) $ev['id'] ?>">Edit</a>
        <form method="post" class="inline-form" onsubmit="return confirm('Delete this event and its registrations?');"><?= csrf_field() ?>
          <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $ev['id'] ?>">
          <button class="btn btn-small btn-danger" type="submit">Delete</button></form>
      </div></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$events): ?><tr><td colspan="7" class="empty">No events yet. Create the first one.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
