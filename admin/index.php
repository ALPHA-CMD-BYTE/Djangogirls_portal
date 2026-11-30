<?php
$base = '../';
require_once __DIR__ . '/../includes/functions.php';
require_permission('admin.access');

$pdo = db();
/** Run a query and return the first column of the first row as an int. */
$n = fn(string $sql) => (int) $pdo->query($sql)->fetchColumn();

// ----- KPI numbers -----
$members     = $n("SELECT COUNT(*) FROM users WHERE role = 'member'");
$mentors     = $n("SELECT COUNT(*) FROM users WHERE role = 'mentor'");
$newMonth    = $n("SELECT COUNT(*) FROM users WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')");
$active30    = $n("SELECT COUNT(*) FROM users WHERE last_login >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$events      = $n('SELECT COUNT(*) FROM events');
$upcoming    = $n('SELECT COUNT(*) FROM events WHERE event_date >= CURDATE()');
$registered  = $n("SELECT COUNT(*) FROM event_registrations WHERE status <> 'cancelled'");
$pastRegs    = $n("SELECT COUNT(*) FROM event_registrations r JOIN events e ON e.id = r.event_id WHERE r.status <> 'cancelled' AND e.event_date < CURDATE()");
$attended    = $n("SELECT COUNT(*) FROM event_registrations WHERE status = 'attended'");
$attendRate  = $pastRegs > 0 ? (int) round($attended / $pastRegs * 100) : 0;
$resources   = $n('SELECT COUNT(*) FROM resources');
$completions = $n('SELECT COUNT(*) FROM resource_progress');
$posts       = $n('SELECT COUNT(*) FROM forum_topics') + $n('SELECT COUNT(*) FROM forum_replies');
$matches     = $n("SELECT COUNT(*) FROM mentorships WHERE status = 'accepted'");
$pending     = $n("SELECT COUNT(*) FROM mentorships WHERE status = 'pending'");

// ----- Chart data -----
$byTrack = $pdo->query("SELECT track AS label, COUNT(*) AS value FROM users WHERE role <> 'admin' GROUP BY track ORDER BY value DESC")->fetchAll();

$signups = [];                                            // last 6 months, including empty ones
for ($i = 5; $i >= 0; $i--) {
    $signups[date('Y-m', strtotime("first day of -$i month"))] = 0;
}
$rows = $pdo->query(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS c FROM users
     WHERE created_at >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH) GROUP BY ym"
)->fetchAll();
foreach ($rows as $r) {
    if (isset($signups[$r['ym']])) { $signups[$r['ym']] = (int) $r['c']; }
}

$topEvents = $pdo->query(
    "SELECT e.title AS label, COUNT(r.id) AS value FROM events e
     LEFT JOIN event_registrations r ON r.event_id = e.id AND r.status <> 'cancelled'
     GROUP BY e.id ORDER BY value DESC, e.event_date DESC LIMIT 6"
)->fetchAll();

$byResourceTrack = $pdo->query(
    'SELECT r.track AS label, COUNT(p.resource_id) AS value FROM resources r
     LEFT JOIN resource_progress p ON p.resource_id = r.id GROUP BY r.track ORDER BY value DESC'
)->fetchAll();

$viewed = $pdo->query('SELECT title AS label, views AS value FROM resources ORDER BY views DESC LIMIT 5')->fetchAll();

$leaders = $pdo->query(
    "SELECT u.id, u.first_name, u.last_name, u.profile_picture, u.track,
       ( (SELECT COUNT(*) FROM event_registrations r WHERE r.user_id = u.id AND r.status = 'attended') * 3
       + (SELECT COUNT(*) FROM event_registrations r WHERE r.user_id = u.id AND r.status = 'registered')
       + (SELECT COUNT(*) FROM resource_progress p WHERE p.user_id = u.id) * 2
       + (SELECT COUNT(*) FROM forum_topics t WHERE t.user_id = u.id)
       + (SELECT COUNT(*) FROM forum_replies f WHERE f.user_id = u.id) ) AS score
     FROM users u WHERE u.role <> 'admin' ORDER BY score DESC LIMIT 5"
)->fetchAll();

/** Draw a list of [label, value] rows as bars. */
function chart(array $rows): void
{
    $max = 0;
    foreach ($rows as $r) { $max = max($max, (int) $r['value']); }
    if (!$rows) { echo '<p class="muted">No data yet.</p>'; return; }
    foreach ($rows as $r) { render_bar((string) $r['label'], (int) $r['value'], $max); }
}

$pageTitle   = 'Admin overview';
$activePage  = 'admin';
$adminActive = 'overview';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin_nav.php';
?>
<div class="page-head">
  <div><h1>Admin overview</h1><p class="muted">Member engagement and participation at a glance.</p></div>
  <a class="btn btn-small" href="reports.php">Reports and export</a>
</div>

<section class="kpis">
  <div class="kpi"><strong><?= $members ?></strong><span>Members</span></div>
  <div class="kpi"><strong><?= $mentors ?></strong><span>Mentors</span></div>
  <div class="kpi"><strong><?= $newMonth ?></strong><span>New this month</span></div>
  <div class="kpi"><strong><?= $active30 ?></strong><span>Active in last 30 days</span></div>
  <div class="kpi"><strong><?= $events ?></strong><span>Events (<?= $upcoming ?> upcoming)</span></div>
  <div class="kpi"><strong><?= $registered ?></strong><span>Event registrations</span></div>
  <div class="kpi"><strong><?= $attendRate ?>%</strong><span>Attendance rate (past events)</span></div>
  <div class="kpi"><strong><?= $completions ?></strong><span>Resources completed (of <?= $resources ?> items)</span></div>
  <div class="kpi"><strong><?= $posts ?></strong><span>Forum posts</span></div>
  <div class="kpi"><strong><?= $matches ?></strong><span>Mentor matches (<?= $pending ?> pending)</span></div>
</section>

<div class="two-col">
  <section class="card"><h2>Members by track</h2><?php chart($byTrack); ?></section>
  <section class="card"><h2>New sign-ups (last 6 months)</h2>
    <?php chart(array_map(fn($ym, $c) => ['label' => date('M Y', strtotime($ym . '-01')), 'value' => $c], array_keys($signups), $signups)); ?>
  </section>
  <section class="card"><h2>Most popular events</h2><?php chart($topEvents); ?></section>
  <section class="card"><h2>Resources completed by track</h2><?php chart($byResourceTrack); ?></section>
  <section class="card"><h2>Most viewed resources</h2><?php chart($viewed); ?></section>
  <section class="card"><h2>Most engaged members</h2>
    <?php if ($leaders): ?>
      <ol class="plain-list">
        <?php foreach ($leaders as $l): ?>
          <li><a href="<?= e(base()) ?>member.php?id=<?= (int) $l['id'] ?>"><?= e(full_name($l)) ?></a>
            <span class="muted small">· <?= e($l['track']) ?> · <?= (int) $l['score'] ?> points</span></li>
        <?php endforeach; ?>
      </ol>
      <p class="muted small">Points: attended event 3, resource completed 2, registration 1, forum post 1.</p>
    <?php else: ?><p class="muted">No data yet.</p><?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
