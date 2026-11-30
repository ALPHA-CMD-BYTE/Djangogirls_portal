<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$me = current_user();
$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    "SELECT id, first_name, last_name, email, role, track, bio, location, profile_picture, created_at, last_login
     FROM users WHERE id = :id AND status = 'active' AND verification_status = 'approved'"
);
$stmt->execute([':id' => $id]);
$m = $stmt->fetch();
if (!$m) {
    set_flash('error', 'That member could not be found.');
    redirect('members.php');
}
$interests = user_interests($id);

$stats = db()->prepare(
    "SELECT (SELECT COUNT(*) FROM event_registrations WHERE user_id = :a AND status = 'attended') AS attended,
            (SELECT COUNT(*) FROM resource_progress WHERE user_id = :b) AS completed,
            (SELECT COUNT(*) FROM forum_topics WHERE user_id = :c) + (SELECT COUNT(*) FROM forum_replies WHERE user_id = :d) AS posts"
);
$stats->execute([':a' => $id, ':b' => $id, ':c' => $id, ':d' => $id]);
$stats = $stats->fetch();

$pageTitle  = full_name($m);
$activePage = 'members';
require __DIR__ . '/includes/header.php';
?>
<section class="profile-head">
  <?= avatar($m, 'lg') ?>
  <div>
    <h1><?= e(full_name($m)) ?></h1>
    <p style="margin:0"><span class="badge"><?= e(role_label($m['role'])) ?></span> <?= e($m['track']) ?><?= $m['location'] ? ' · ' . e($m['location']) : '' ?></p>
    <?php if ((int) $m['id'] === (int) $me['id']): ?>
      <p style="margin:8px 0 0"><a class="btn btn-small btn-light" href="profile.php">Edit my profile</a></p>
    <?php elseif ($m['role'] === 'mentor' && $me['role'] === 'member'): ?>
      <p style="margin:8px 0 0"><a class="btn btn-small btn-light" href="mentorship.php?mentor=<?= (int) $m['id'] ?>#request">Request mentorship</a></p>
    <?php endif; ?>
  </div>
</section>

<div class="two-col">
  <section class="card">
    <h2>About</h2>
    <?php if ($m['bio']): ?>
      <p><?= nl($m['bio']) ?></p>
    <?php else: ?>
      <p class="muted">This member has not written a bio yet.</p>
    <?php endif; ?>
    <?php if ($interests): ?>
      <h3 class="sub">Also interested in</h3>
      <div class="chips"><?php foreach ($interests as $i): ?><span class="tag"><?= e($i) ?></span><?php endforeach; ?></div>
    <?php endif; ?>
  </section>
  <section class="card">
    <h2>Activity</h2>
    <dl>
      <dt>Joined</dt><dd><?= e(date('d M Y', strtotime($m['created_at']))) ?></dd>
      <dt>Events</dt><dd><?= (int) $stats['attended'] ?> attended</dd>
      <dt>Resources</dt><dd><?= (int) $stats['completed'] ?> completed</dd>
      <dt>Forum</dt><dd><?= (int) $stats['posts'] ?> posts</dd>
      <?php if ($me['role'] === 'admin' && has_permission('users.manage')): ?><dt>Email</dt><dd><?= e($m['email']) ?></dd><?php endif; ?>
    </dl>
  </section>
</div>
<?php if (is_logged_in() && (int) current_user()['id'] !== (int) $m['id'] && platform_schema_ready() && can_start_conversation((int) current_user()['id'], (int) $m['id'])): ?>
  <p><a class="btn btn-small" href="messages.php?with=<?= (int) $m['id'] ?>">Send a private message</a></p>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
