<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
process_event_post();

$user = current_user();
$view  = in_array($_GET['view'] ?? '', ['upcoming', 'past', 'mine'], true) ? $_GET['view'] : 'upcoming';
$filters = [
    'view'  => $view,
    'type'  => $_GET['type'] ?? '',
    'track' => $_GET['track'] ?? '',
    'q'     => trim($_GET['q'] ?? ''),
];
$events = fetch_events($filters, (int) $user['id']);

$pageTitle  = 'Events and workshops';
$activePage = 'events';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div><h1>Events and workshops</h1><p class="muted">Register for sessions and keep track of your participation.</p></div>
</div>

<nav class="tabs" aria-label="Event views">
  <a href="events.php?view=upcoming" <?= $view === 'upcoming' ? 'class="active"' : '' ?>>Upcoming</a>
  <a href="events.php?view=mine" <?= $view === 'mine' ? 'class="active"' : '' ?>>My participation</a>
  <a href="events.php?view=past" <?= $view === 'past' ? 'class="active"' : '' ?>>Past events</a>
</nav>

<form class="filters" method="get">
  <input type="hidden" name="view" value="<?= e($view) ?>">
  <div class="field"><label for="q">Search</label><input id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Search events"></div>
  <div class="field"><label for="type">Type</label>
    <select id="type" name="type"><option value="">All types</option>
      <?php foreach (EVENT_TYPES as $k => $label): ?><option value="<?= e($k) ?>" <?= $filters['type'] === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select></div>
  <div class="field"><label for="track">Track</label>
    <select id="track" name="track"><option value="">All tracks</option>
      <?php foreach (TRACK_CHOICES as $t): ?><option value="<?= e($t) ?>" <?= $filters['track'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
    </select></div>
  <button class="btn btn-small" type="submit">Filter</button>
</form>

<?php if ($events): ?>
  <ul class="workshop-list">
    <?php foreach ($events as $ev) { render_event_card($ev); } ?>
  </ul>
<?php else: ?>
  <p class="empty">
    <?= $view === 'mine' ? 'You have not registered for any events yet.' : 'No events found.' ?>
  </p>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
