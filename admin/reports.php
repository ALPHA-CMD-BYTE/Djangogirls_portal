<?php
$base = '../';
require_once __DIR__ . '/../includes/functions.php';
require_permission('reports.view');

$memberSql =
    "SELECT u.id, u.first_name, u.last_name, u.email, u.role, u.track, u.created_at, u.last_login,
            (SELECT COUNT(*) FROM event_registrations r WHERE r.user_id = u.id AND r.status <> 'cancelled') AS registrations,
            (SELECT COUNT(*) FROM event_registrations r WHERE r.user_id = u.id AND r.status = 'attended') AS attended,
            (SELECT COUNT(*) FROM resource_progress p WHERE p.user_id = u.id) AS completed,
            (SELECT COUNT(*) FROM forum_topics t WHERE t.user_id = u.id) + (SELECT COUNT(*) FROM forum_replies f WHERE f.user_id = u.id) AS posts
     FROM users u WHERE u.role <> 'admin' ORDER BY u.created_at DESC";

$eventSql =
    "SELECT e.event_date, e.title, e.event_type, e.track, e.capacity,
            COALESCE(SUM(r.status <> 'cancelled'), 0) AS registered,
            COALESCE(SUM(r.status = 'attended'), 0) AS attended,
            COALESCE(SUM(r.status = 'cancelled'), 0) AS cancelled
     FROM events e LEFT JOIN event_registrations r ON r.event_id = e.id
     GROUP BY e.id ORDER BY e.event_date DESC";

/** Stop spreadsheet programs from running formulas hidden in text. */
function csv_safe($v): string
{
    $v = (string) $v;
    return ($v !== '' && strpos('=+-@', $v[0]) !== false) ? "'" . $v : $v;
}

$export = $_GET['export'] ?? '';
if ($export === 'members' || $export === 'events') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $export . '_report_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    if ($export === 'members') {
        fputcsv($out, ['Name', 'Email', 'Role', 'Track', 'Joined', 'Last login', 'Event registrations', 'Events attended', 'Resources completed', 'Forum posts']);
        foreach (db()->query($memberSql) as $m) {
            fputcsv($out, array_map('csv_safe', [full_name($m), $m['email'], $m['role'], $m['track'], $m['created_at'],
                $m['last_login'] ?? '', $m['registrations'], $m['attended'], $m['completed'], $m['posts']]));
        }
    } else {
        fputcsv($out, ['Date', 'Event', 'Type', 'Track', 'Capacity', 'Registered', 'Attended', 'Cancelled', 'Attendance rate %']);
        foreach (db()->query($eventSql) as $e) {
            $rate = (int) $e['registered'] > 0 ? round($e['attended'] / $e['registered'] * 100) : 0;
            fputcsv($out, array_map('csv_safe', [$e['event_date'], $e['title'], $e['event_type'], $e['track'], $e['capacity'],
                $e['registered'], $e['attended'], $e['cancelled'], $rate]));
        }
    }
    fclose($out);
    exit;
}

$members = db()->query($memberSql)->fetchAll();
$events  = db()->query($eventSql)->fetchAll();

$pageTitle   = 'Reports';
$activePage  = 'admin';
$adminActive = 'reports';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin_nav.php';
?>
<div class="page-head">
  <div><h1>Engagement and participation reports</h1><p class="muted">Generated <?= e(date('d M Y, H:i')) ?></p></div>
  <div class="actions no-print" style="display:flex;gap:8px;flex-wrap:wrap">
    <a class="btn btn-small" href="reports.php?export=members">Download members CSV</a>
    <a class="btn btn-small" href="reports.php?export=events">Download events CSV</a>
    <button class="btn btn-small btn-outline" type="button" onclick="window.print()">Print report</button>
  </div>
</div>

<h2>Member engagement</h2>
<div class="table-wrap"><table class="table">
  <thead><tr><th>Member</th><th>Role</th><th>Track</th><th>Joined</th><th>Last login</th><th>Registrations</th><th>Attended</th><th>Resources done</th><th>Posts</th></tr></thead>
  <tbody>
  <?php foreach ($members as $m): ?>
    <tr>
      <td><?= e(full_name($m)) ?><br><span class="muted small"><?= e($m['email']) ?></span></td>
      <td><?= e(role_label($m['role'])) ?></td><td><?= e($m['track']) ?></td>
      <td><?= e(date('d M Y', strtotime($m['created_at']))) ?></td><td><?= e(fmt_datetime($m['last_login'])) ?></td>
      <td><?= (int) $m['registrations'] ?></td><td><?= (int) $m['attended'] ?></td><td><?= (int) $m['completed'] ?></td><td><?= (int) $m['posts'] ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$members): ?><tr><td colspan="9" class="empty">No members yet.</td></tr><?php endif; ?>
  </tbody>
</table></div>

<h2>Event participation</h2>
<div class="table-wrap"><table class="table">
  <thead><tr><th>Date</th><th>Event</th><th>Track</th><th>Capacity</th><th>Registered</th><th>Attended</th><th>Cancelled</th><th>Attendance</th></tr></thead>
  <tbody>
  <?php foreach ($events as $ev):
      $rate = (int) $ev['registered'] > 0 ? (int) round($ev['attended'] / $ev['registered'] * 100) : 0; ?>
    <tr>
      <td><?= e(short_date($ev['event_date'])) ?></td><td><?= e($ev['title']) ?></td><td><?= e($ev['track']) ?></td>
      <td><?= (int) $ev['capacity'] > 0 ? (int) $ev['capacity'] : 'No limit' ?></td>
      <td><?= (int) $ev['registered'] ?></td><td><?= (int) $ev['attended'] ?></td><td><?= (int) $ev['cancelled'] ?></td>
      <td><?= $ev['event_date'] < date('Y-m-d') ? $rate . '%' : 'Upcoming' ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$events): ?><tr><td colspan="8" class="empty">No events yet.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
