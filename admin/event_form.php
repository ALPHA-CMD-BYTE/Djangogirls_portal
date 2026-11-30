<?php
$base = '../';
require_once __DIR__ . '/../includes/functions.php';
require_permission('events.manage');

$id = (int) ($_GET['id'] ?? 0);
$ev = ['title' => '', 'description' => '', 'event_type' => 'workshop', 'track' => 'General',
       'event_date' => '', 'start_time' => '10:00', 'venue' => '', 'capacity' => 0];
if ($id > 0) {
    $stmt = db()->prepare('SELECT * FROM events WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $found = $stmt->fetch();
    if (!$found) {
        set_flash('error', 'Event not found.');
        redirect('events.php');
    }
    $ev = $found;
    $ev['start_time'] = substr($ev['start_time'], 0, 5);
}

$errors = [];
if (post_guard()) {
    $ev = [
        'title'       => trim($_POST['title'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'event_type'  => $_POST['event_type'] ?? '',
        'track'       => $_POST['track'] ?? '',
        'event_date'  => $_POST['event_date'] ?? '',
        'start_time'  => $_POST['start_time'] ?? '',
        'venue'       => trim($_POST['venue'] ?? ''),
        'capacity'    => $_POST['capacity'] ?? '0',
    ];
    if (mb_strlen($ev['title']) < 3 || mb_strlen($ev['title']) > 120) { $errors['title'] = 'Title must be 3 to 120 characters.'; }
    if (mb_strlen($ev['description']) < 10 || mb_strlen($ev['description']) > 2000) { $errors['description'] = 'Description must be 10 to 2000 characters.'; }
    if (!isset(EVENT_TYPES[$ev['event_type']])) { $errors['event_type'] = 'Choose a type.'; }
    if (!in_array($ev['track'], TRACK_CHOICES, true)) { $errors['track'] = 'Choose a track.'; }
    $d = DateTime::createFromFormat('Y-m-d', $ev['event_date']);
    if (!$d || $d->format('Y-m-d') !== $ev['event_date']) { $errors['event_date'] = 'Enter a valid date.'; }
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $ev['start_time'])) { $errors['start_time'] = 'Enter a valid time (HH:MM).'; }
    if ($ev['venue'] === '' || mb_strlen($ev['venue']) > 120) { $errors['venue'] = 'Venue is required (max 120 characters).'; }
    if (!ctype_digit((string) $ev['capacity']) || (int) $ev['capacity'] > 100000) { $errors['capacity'] = 'Capacity must be 0 or a positive number.'; }

    if (!$errors) {
        $vals = [':t' => $ev['title'], ':d' => $ev['description'], ':ty' => $ev['event_type'], ':tr' => $ev['track'],
                 ':dt' => $ev['event_date'], ':st' => $ev['start_time'] . ':00', ':v' => $ev['venue'], ':c' => (int) $ev['capacity']];
        if ($id > 0) {
            db()->prepare('UPDATE events SET title=:t, description=:d, event_type=:ty, track=:tr, event_date=:dt, start_time=:st, venue=:v, capacity=:c WHERE id=:id')
                ->execute($vals + [':id' => $id]);
            set_flash('success', 'Event updated.');
        } else {
            db()->prepare('INSERT INTO events (title, description, event_type, track, event_date, start_time, venue, capacity, created_by)
                           VALUES (:t, :d, :ty, :tr, :dt, :st, :v, :c, :by)')
                ->execute($vals + [':by' => (int) current_user()['id']]);
            set_flash('success', 'Event created.');
        }
        redirect('events.php');
    }
}

$pageTitle   = $id > 0 ? 'Edit event' : 'New event';
$activePage  = 'admin';
$adminActive = 'events';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin_nav.php';
?>
<div class="page-head"><h1><?= e($pageTitle) ?></h1><a href="events.php">&larr; Back to events</a></div>
<section class="card form-narrow">
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <div class="field"><label for="title">Title</label><input id="title" name="title" value="<?= e($ev['title']) ?>" required>
      <?php field_error($errors, 'title'); ?></div>
    <div class="field"><label for="description">Description</label><textarea id="description" name="description" required><?= e($ev['description']) ?></textarea>
      <?php field_error($errors, 'description'); ?></div>
    <div class="row">
      <div class="field"><label for="event_type">Type</label>
        <select id="event_type" name="event_type">
          <?php foreach (EVENT_TYPES as $k => $label): ?><option value="<?= e($k) ?>" <?= $ev['event_type'] === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select><?php field_error($errors, 'event_type'); ?></div>
      <div class="field"><label for="track">Track</label>
        <select id="track" name="track">
          <?php foreach (TRACK_CHOICES as $t): ?><option value="<?= e($t) ?>" <?= $ev['track'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select><?php field_error($errors, 'track'); ?></div>
    </div>
    <div class="row">
      <div class="field"><label for="event_date">Date</label><input id="event_date" type="date" name="event_date" value="<?= e($ev['event_date']) ?>" required>
        <?php field_error($errors, 'event_date'); ?></div>
      <div class="field"><label for="start_time">Start time</label><input id="start_time" type="time" name="start_time" value="<?= e($ev['start_time']) ?>" required>
        <?php field_error($errors, 'start_time'); ?></div>
    </div>
    <div class="field"><label for="venue">Venue</label><input id="venue" name="venue" value="<?= e($ev['venue']) ?>" placeholder="e.g. Online (Zoom) or a Freetown address" required>
      <?php field_error($errors, 'venue'); ?></div>
    <div class="field"><label for="capacity">Capacity (0 = no limit)</label><input id="capacity" type="number" min="0" name="capacity" value="<?= e($ev['capacity']) ?>">
      <?php field_error($errors, 'capacity'); ?></div>
    <button class="btn" type="submit"><?= $id > 0 ? 'Save changes' : 'Create event' ?></button>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
