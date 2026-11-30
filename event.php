<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
process_event_post();

$user = current_user();
$id = (int) ($_GET['id'] ?? 0);
$rows = fetch_events(['view' => 'all', 'id' => $id], (int) $user['id'], 1);
$ev = $rows[0] ?? null;
if (!$ev) {
    set_flash('error', 'That event could not be found.');
    redirect('events.php');
}

// Who is going (names shown to everyone; picture + link to profile)
$stmt = db()->prepare(
    "SELECT u.id, u.first_name, u.last_name, u.profile_picture, r.status
     FROM event_registrations r JOIN users u ON u.id = r.user_id
     WHERE r.event_id = :e AND r.status <> 'cancelled' ORDER BY r.registered_at LIMIT 60"
);
$stmt->execute([':e' => $id]);
$going = $stmt->fetchAll();

$pageTitle  = $ev['title'];
$activePage = 'events';
require __DIR__ . '/includes/header.php';
?>
<p><a href="events.php">&larr; All events</a></p>
<section class="card">
  <div class="meta"><span class="tag"><?= e(EVENT_TYPES[$ev['event_type']] ?? '') ?></span><span class="tag tag-soft"><?= e($ev['track']) ?></span></div>
  <h1 style="margin-top:10px"><?= e($ev['title']) ?></h1>
  <dl>
    <dt>Date</dt><dd><?= e(date('l j F Y', strtotime($ev['event_date']))) ?></dd>
    <dt>Time</dt><dd><?= e(fmt_time($ev['start_time'])) ?></dd>
    <dt>Venue</dt><dd><?= e($ev['venue']) ?></dd>
    <dt>Seats</dt><dd><?= (int) $ev['capacity'] > 0 ? (int) $ev['registered'] . ' of ' . (int) $ev['capacity'] . ' taken' : (int) $ev['registered'] . ' registered, no limit' ?></dd>
  </dl>
  <div class="prose" style="margin-top:14px"><p><?= nl($ev['description']) ?></p></div>
  <ul class="workshop-list" style="margin-top:14px"><?php render_event_card($ev); ?></ul>
</section>

<section class="card">
  <h2>Who is going (<?= count($going) ?>)</h2>
  <?php if ($going): ?>
    <div class="chips">
      <?php foreach ($going as $g): ?>
        <a class="meta" href="member.php?id=<?= (int) $g['id'] ?>" style="text-decoration:none">
          <?= avatar($g, 'xs') ?> <?= e(full_name($g)) ?>
          <?php if ($g['status'] === 'attended'): ?><span class="badge badge-ok">Attended</span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="muted">Be the first to register!</p>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
