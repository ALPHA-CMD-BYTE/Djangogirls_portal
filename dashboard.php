<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
process_event_post();                       // register / cancel buttons on this page

$user = current_user();
$uid  = (int) $user['id'];
$pdo  = db();

// ----- Personalisation: main track + extra interests -----
$tracks   = user_tracks($uid);
$progress = track_progress($uid, $tracks);
$overall  = overall_progress($progress);
$interests = user_interests($uid);

// ----- Activity numbers -----
$count = function (string $sql) use ($pdo, $uid): int {
    $s = $pdo->prepare($sql);
    $s->execute([':u' => $uid]);
    return (int) $s->fetchColumn();
};
$attended  = $count("SELECT COUNT(*) FROM event_registrations WHERE user_id = :u AND status = 'attended'");
$completed = $count('SELECT COUNT(*) FROM resource_progress WHERE user_id = :u');
$posts     = $count('SELECT COUNT(*) FROM forum_topics WHERE user_id = :u') + $count('SELECT COUNT(*) FROM forum_replies WHERE user_id = :u');

// ----- Events -----
$mine = array_filter(
    fetch_events(['view' => 'mine'], $uid, 50),
    fn($e) => $e['my_status'] === 'registered' && $e['event_date'] >= date('Y-m-d')
);
$mine = array_reverse($mine);                         // soonest first
$suggested = fetch_events(['view' => 'upcoming', 'tracks' => $tracks, 'not_registered' => 1], $uid, 3);

// ----- Recommended resources (not completed yet, in the member's tracks) -----
$marks = [];
$params = [':u' => $uid];
foreach (array_values($tracks) as $i => $t) {
    $marks[] = ':t' . $i;
    $params[':t' . $i] = $t;
}
$stmt = $pdo->prepare(
    'SELECT r.* FROM resources r
     LEFT JOIN resource_progress rp ON rp.resource_id = r.id AND rp.user_id = :u
     WHERE rp.user_id IS NULL AND r.moderation_status = \'approved\' AND r.track IN (' . implode(',', $marks) . ')
     ORDER BY r.views DESC LIMIT 4'
);
$stmt->execute($params);
$resources = $stmt->fetchAll();

// ----- Mentorship summary -----
if ($user['role'] === 'mentor') {
    $pendingIn = $count("SELECT COUNT(*) FROM mentorships WHERE mentor_id = :u AND status = 'pending'");
    $menteeCnt = $count("SELECT COUNT(*) FROM mentorships WHERE mentor_id = :u AND status = 'accepted'");
} else {
    $stmt = $pdo->prepare(
        "SELECT m.status, u.id, u.first_name, u.last_name, u.profile_picture
         FROM mentorships m JOIN users u ON u.id = m.mentor_id
         WHERE m.mentee_id = :u ORDER BY m.created_at DESC LIMIT 3"
    );
    $stmt->execute([':u' => $uid]);
    $myMentors = $stmt->fetchAll();
}

// ----- Community -----
$announcements = platform_schema_ready() ? $pdo->query("SELECT title, body, created_at FROM announcements WHERE moderation_status='approved' ORDER BY created_at DESC LIMIT 3")->fetchAll() : [];

$topics = $pdo->query(
    'SELECT t.id, t.title, t.category, t.last_activity, u.first_name,
            (SELECT COUNT(*) FROM forum_replies r WHERE r.topic_id = t.id) AS replies
     FROM forum_topics t JOIN users u ON u.id = t.user_id
     ORDER BY t.last_activity DESC LIMIT 4'
)->fetchAll();

$previous   = $_SESSION['previous_login'] ?? null;
$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="dash-layout">
  <aside class="dash-side" aria-label="Dashboard sections">
    <div class="profile-mini">
      <?= avatar($user, 'sm') ?>
      <div>
        <strong><?= e(full_name($user)) ?></strong>
        <small><?= e(role_label($user['role'])) ?> · <?= e($user['track']) ?></small>
      </div>
    </div>
    <nav class="dash-nav">
      <a href="#overview">Overview</a>
      <a href="#progress">Training progress</a>
      <a href="#events">Events</a>
      <a href="#resources">Resources</a>
      <a href="#mentors">Mentorship</a>
      <a href="#community">Community</a>
      <a href="courses.php">Learning academy</a>
      <a href="messages.php">Private messages</a>
    </nav>
  </aside>

  <div class="dash-main">
    <section id="overview" class="banner">
      <div>
        <h1><?= e(time_greeting()) ?>, <?= e($user['first_name']) ?>!</h1>
        <p><?= $previous ? 'Last login: ' . e(fmt_datetime($previous)) : 'This is your first visit. Welcome to the community!' ?></p>
        <?php if ($interests): ?>
          <div class="chips" style="margin-top:10px">
            <?php foreach ($tracks as $t): ?><span class="tag"><?= e($t) ?></span><?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <span class="banner-icon" aria-hidden="true"><?= e(TRACK_INFO[$user['track']]['icon'] ?? '⭐') ?></span>
    </section>

    <?php if (($user['verification_status'] ?? 'approved') !== 'approved'): ?><div class="alert alert-info"><strong>Account review: <?= e(ucfirst($user['verification_status'] ?? 'pending')) ?>.</strong> Your eligibility declaration is awaiting administrator review. You may explore the community; access to sensitive enrolment and mentoring actions may be limited until review is complete.</div><?php endif; ?>

    <section class="grid grid-4 stat-cards">
      <article class="card"><h3>Training progress</h3><p class="big"><?= $overall ?>%</p></article>
      <article class="card"><h3>Upcoming events</h3><p class="big"><?= count($mine) ?></p></article>
      <article class="card"><h3>Events attended</h3><p class="big"><?= $attended ?></p></article>
      <article class="card"><h3>Resources done</h3><p class="big"><?= $completed ?></p></article>
    </section>

    <section class="card"><div class="card-head"><h2>Courses and learning academy</h2><a href="courses.php">Browse courses</a></div><p>Explore free beginner courses and structured advanced learning. Course completion and certificates are tracked separately from the resource library.</p></section>

    <?php if ($announcements): ?><section class="card"><h2>Community announcements</h2><?php foreach ($announcements as $announcement): ?><article class="notification-item"><div><strong><?= e($announcement['title']) ?></strong><p><?= e(mb_strimwidth($announcement['body'], 0, 260, '…')) ?></p><small class="muted"><?= e(local_datetime($announcement['created_at'])) ?></small></div></article><?php endforeach; ?></section><?php endif; ?>

    <section id="progress" class="card">
      <div class="card-head"><h2>Your training progress</h2><a href="resources.php">Open resources</a></div>
      <?php foreach ($progress as $p): ?>
        <?php render_bar($p['track'] . ' (' . $p['done'] . '/' . $p['total'] . ')', $p['pct'], 100, '%'); ?>
      <?php endforeach; ?>
      <p class="muted small">Complete resources in each track to move the bars. Add interests in your <a href="profile.php">profile</a> to follow more tracks.</p>
    </section>

    <section id="events" class="card">
      <div class="card-head"><h2>Your upcoming events</h2><a href="events.php?view=mine">My participation</a></div>
      <?php if ($mine): ?>
        <ul class="workshop-list compact">
          <?php foreach ($mine as $ev) { render_event_card($ev); } ?>
        </ul>
      <?php else: ?>
        <p class="muted">You have not registered for any upcoming events yet.</p>
      <?php endif; ?>

      <h3 class="sub">Recommended for your interests</h3>
      <?php if ($suggested): ?>
        <ul class="workshop-list compact">
          <?php foreach ($suggested as $ev) { render_event_card($ev); } ?>
        </ul>
      <?php else: ?>
        <p class="muted">No new events match your interests right now. <a href="events.php">Browse all events</a>.</p>
      <?php endif; ?>
    </section>

    <section id="resources" class="card">
      <div class="card-head"><h2>Recommended resources</h2><a href="resources.php">See library</a></div>
      <?php if ($resources): ?>
        <div class="grid grid-3" style="grid-template-columns:repeat(auto-fit,minmax(230px,1fr))">
          <?php foreach ($resources as $r) { render_resource_card($r); } ?>
        </div>
      <?php else: ?>
        <p class="muted">You have completed everything in your tracks. Great job!</p>
      <?php endif; ?>
    </section>

    <section id="mentors" class="card">
      <div class="card-head"><h2>Mentorship</h2><a href="mentorship.php">Open mentorship</a></div>
      <?php if ($user['role'] === 'mentor'): ?>
        <p>You have <strong><?= $pendingIn ?></strong> pending request<?= $pendingIn === 1 ? '' : 's' ?> and
           <strong><?= $menteeCnt ?></strong> active mentee<?= $menteeCnt === 1 ? '' : 's' ?>.</p>
      <?php elseif ($myMentors): ?>
        <ul class="plain-list" style="list-style:none;padding:0">
          <?php foreach ($myMentors as $m): ?>
            <li class="meta" style="margin-bottom:8px">
              <?= avatar($m, 'xs') ?>
              <a href="member.php?id=<?= (int) $m['id'] ?>"><?= e(full_name($m)) ?></a>
              <span class="badge <?= $m['status'] === 'accepted' ? 'badge-ok' : ($m['status'] === 'pending' ? 'badge-warn' : 'badge-bad') ?>"><?= e(ucfirst($m['status'])) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="muted">You do not have a mentor yet. <a href="mentorship.php">Find a mentor</a> in your track.</p>
      <?php endif; ?>
    </section>

    <section id="community" class="card">
      <div class="card-head"><h2>Latest in the community</h2><a href="forum.php">Open forum</a></div>
      <?php if ($topics): ?>
        <ul class="plain-list">
          <?php foreach ($topics as $t): ?>
            <li>
              <a href="topic.php?id=<?= (int) $t['id'] ?>"><?= e($t['title']) ?></a>
              <span class="muted small">· <?= e($t['first_name']) ?> · <?= (int) $t['replies'] ?> repl<?= (int) $t['replies'] === 1 ? 'y' : 'ies' ?> · <?= e(time_ago($t['last_activity'])) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="muted">No discussions yet. Start the first one!</p>
      <?php endif; ?>
      <p class="muted small">You have written <?= $posts ?> post<?= $posts === 1 ? '' : 's' ?> so far.</p>
    </section>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
