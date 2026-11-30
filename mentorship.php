<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$user = current_user();
$uid  = (int) $user['id'];
$isMentor = $user['role'] === 'mentor';
$isMember = $user['role'] === 'member';
$errors = [];

if (post_guard()) {
    require_verified_account();
    $action = $_POST['action'] ?? '';

    if ($action === 'request' && $isMember) {
        $mentorId = (int) ($_POST['mentor_id'] ?? 0);
        $msg = trim($_POST['message'] ?? '');
        $chk = db()->prepare("SELECT 1 FROM users WHERE id = :id AND role = 'mentor' AND status = 'active' AND verification_status = 'approved'");
        $chk->execute([':id' => $mentorId]);
        $dup = db()->prepare("SELECT 1 FROM mentorships WHERE mentee_id = :m AND mentor_id = :t AND status IN ('pending','accepted')");
        $dup->execute([':m' => $uid, ':t' => $mentorId]);

        if (!$chk->fetchColumn()) {
            set_flash('error', 'That mentor could not be found.');
        } elseif ($dup->fetchColumn()) {
            set_flash('info', 'You already have a pending or active request with this mentor.');
        } elseif (mb_strlen($msg) < 10 || mb_strlen($msg) > 500) {
            set_flash('error', 'Please write a short message (10 to 500 characters) to the mentor.');
        } else {
            db()->prepare('INSERT INTO mentorships (mentee_id, mentor_id, message) VALUES (:m, :t, :msg)')
                ->execute([':m' => $uid, ':t' => $mentorId, ':msg' => $msg]);
            $mentorshipId = (int) db()->lastInsertId();
            notify_user($mentorId, 'mentorship_request', 'New mentorship request', full_name($user) . ' would like you to be their mentor.', 'mentorship.php?tab=incoming', $uid);
            audit_log('mentorship.requested', 'mentorship', $mentorshipId, null, ['mentee_id' => $uid, 'mentor_id' => $mentorId]);
            set_flash('success', 'Your request has been sent. The mentor will reply soon.');
        }
        redirect('mentorship.php?tab=requests');

    } elseif ($action === 'cancel' && $isMember) {
        db()->prepare("DELETE FROM mentorships WHERE id = :id AND mentee_id = :m AND status = 'pending'")
            ->execute([':id' => (int) ($_POST['id'] ?? 0), ':m' => $uid]);
        set_flash('info', 'Request cancelled.');
        redirect('mentorship.php?tab=requests');

    } elseif ($action === 'respond' && $isMentor) {
        $decision = ($_POST['decision'] ?? '') === 'accept' ? 'accepted' : 'declined';
        $requestId = (int) ($_POST['id'] ?? 0);
        $find = db()->prepare("SELECT id, mentee_id FROM mentorships WHERE id = :id AND mentor_id = :t AND status = 'pending'");
        $find->execute([':id' => $requestId, ':t' => $uid]);
        $request = $find->fetch();
        if (!$request) {
            set_flash('error', 'That mentorship request is no longer pending.');
        } else {
            $conflict = db()->prepare("SELECT 1 FROM mentorships WHERE mentee_id = :m AND status = 'accepted' AND id <> :id LIMIT 1");
            $conflict->execute([':m' => (int) $request['mentee_id'], ':id' => $requestId]);
            if ($decision === 'accepted' && $conflict->fetchColumn()) {
                set_flash('error', 'This member already has an active assigned mentor. An administrator can review the assignment.');
            } else {
                db()->prepare("UPDATE mentorships SET status = :s, responded_at = UTC_TIMESTAMP() WHERE id = :id AND mentor_id = :t AND status = 'pending'")
                    ->execute([':s' => $decision, ':id' => $requestId, ':t' => $uid]);
                if ($decision === 'accepted') {
                    get_or_create_conversation($uid, (int) $request['mentee_id']);
                    notify_user((int) $request['mentee_id'], 'mentorship_accepted', 'Your mentorship request was accepted', full_name($user) . ' accepted your mentorship request. You can now message your mentor privately.', 'mentorship.php?tab=requests', $uid);
                } else {
                    notify_user((int) $request['mentee_id'], 'mentorship_declined', 'Your mentorship request was declined', full_name($user) . ' is unable to take this mentorship request at this time.', 'mentorship.php?tab=find', $uid);
                }
                audit_log('mentorship.' . $decision, 'mentorship', $requestId, ['status' => 'pending'], ['status' => $decision]);
                set_flash('success', 'Request ' . $decision . '.');
            }
        }
        redirect('mentorship.php?tab=incoming');
    }
    redirect('mentorship.php');
}

$tab = $_GET['tab'] ?? ($isMentor ? 'incoming' : 'find');
$allowed = $isMentor ? ['incoming', 'find'] : ['find', 'requests'];
if (!in_array($tab, $allowed, true)) {
    $tab = $allowed[0];
}

$trackFilter = $_GET['track'] ?? '';
$openMentor  = (int) ($_GET['mentor'] ?? 0);

// ----- Data for each tab -----
$mentors = [];
$my = [];
$incoming = [];
if ($tab === 'find') {
    $where = "u.role = 'mentor' AND u.status = 'active' AND u.verification_status = 'approved' AND u.id <> :me";
    $params = [':me' => $uid];
    if (in_array($trackFilter, TRACKS, true)) {
        $where .= ' AND (u.track = :t1 OR EXISTS (SELECT 1 FROM user_interests i WHERE i.user_id = u.id AND i.interest = :t2))';
        $params[':t1'] = $params[':t2'] = $trackFilter;
    }
    $stmt = db()->prepare(
        "SELECT u.id, u.first_name, u.last_name, u.track, u.bio, u.location, u.profile_picture,
                (SELECT COUNT(*) FROM mentorships m WHERE m.mentor_id = u.id AND m.status = 'accepted') AS mentees,
                (SELECT m2.status FROM mentorships m2 WHERE m2.mentor_id = u.id AND m2.mentee_id = :mine
                   ORDER BY m2.created_at DESC LIMIT 1) AS my_status
         FROM users u WHERE $where ORDER BY u.first_name"
    );
    $stmt->execute($params + [':mine' => $uid]);
    $mentors = $stmt->fetchAll();
} elseif ($tab === 'requests') {
    $stmt = db()->prepare(
        'SELECT m.*, u.first_name, u.last_name, u.profile_picture, u.track
         FROM mentorships m JOIN users u ON u.id = m.mentor_id WHERE m.mentee_id = :u ORDER BY m.created_at DESC'
    );
    $stmt->execute([':u' => $uid]);
    $my = $stmt->fetchAll();
} else {
    $stmt = db()->prepare(
        'SELECT m.*, u.id AS uid, u.first_name, u.last_name, u.profile_picture, u.track
         FROM mentorships m JOIN users u ON u.id = m.mentee_id WHERE m.mentor_id = :u
         ORDER BY (m.status = \'pending\') DESC, m.created_at DESC'
    );
    $stmt->execute([':u' => $uid]);
    $incoming = $stmt->fetchAll();
}

$pageTitle  = 'Mentorship';
$activePage = 'mentorship';
require __DIR__ . '/includes/header.php';

function status_badge(string $s): string
{
    $cls = $s === 'accepted' ? 'badge-ok' : ($s === 'pending' ? 'badge-warn' : 'badge-bad');
    return '<span class="badge ' . $cls . '">' . e(ucfirst($s)) . '</span>';
}
?>
<div class="page-head">
  <div><h1>Mentorship</h1>
    <p class="muted"><?= $isMentor ? 'Support new members on their learning journey.' : 'Connect with experienced developers and designers.' ?></p></div>
</div>

<nav class="tabs" aria-label="Mentorship sections">
  <?php if ($isMentor): ?>
    <a href="mentorship.php?tab=incoming" <?= $tab === 'incoming' ? 'class="active"' : '' ?>>Requests to me</a>
    <a href="mentorship.php?tab=find" <?= $tab === 'find' ? 'class="active"' : '' ?>>Other mentors</a>
  <?php else: ?>
    <a href="mentorship.php?tab=find" <?= $tab === 'find' ? 'class="active"' : '' ?>>Find a mentor</a>
    <a href="mentorship.php?tab=requests" <?= $tab === 'requests' ? 'class="active"' : '' ?>>My requests</a>
  <?php endif; ?>
</nav>

<?php if ($tab === 'find'): ?>
  <form class="filters" method="get">
    <input type="hidden" name="tab" value="find">
    <div class="field"><label for="track">Track</label>
      <select id="track" name="track"><option value="">All tracks</option>
        <?php foreach (TRACKS as $t): ?><option value="<?= e($t) ?>" <?= $trackFilter === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
      </select></div>
    <span></span><span></span>
    <button class="btn btn-small" type="submit">Filter</button>
  </form>

  <?php if ($mentors): ?>
    <div class="grid grid-3" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">
      <?php foreach ($mentors as $m): ?>
        <article class="card" <?= $openMentor === (int) $m['id'] ? 'id="request"' : '' ?>>
          <div class="meta" style="margin:0 0 10px">
            <?= avatar($m, 'sm') ?>
            <div>
              <strong><a href="member.php?id=<?= (int) $m['id'] ?>"><?= e(full_name($m)) ?></a></strong><br>
              <span class="tag"><?= e($m['track']) ?></span>
            </div>
          </div>
          <p class="muted"><?= e($m['bio'] ? mb_strimwidth($m['bio'], 0, 120, '…') : 'Volunteer mentor') ?></p>
          <p class="small muted"><?= (int) $m['mentees'] ?> active mentee<?= (int) $m['mentees'] === 1 ? '' : 's' ?></p>
          <?php if ($isMember): ?>
            <?php if (in_array($m['my_status'], ['pending', 'accepted'], true)): ?>
              <?= status_badge($m['my_status']) ?>
            <?php else: ?>
              <details <?= $openMentor === (int) $m['id'] ? 'open' : '' ?>>
                <summary class="btn btn-small" style="display:inline-block">Request mentorship</summary>
                <form method="post" style="margin-top:12px">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="request">
                  <input type="hidden" name="mentor_id" value="<?= (int) $m['id'] ?>">
                  <label for="msg<?= (int) $m['id'] ?>" class="small">Tell <?= e($m['first_name']) ?> what you would like help with</label>
                  <textarea id="msg<?= (int) $m['id'] ?>" name="message" maxlength="500" required></textarea>
                  <button class="btn btn-small" type="submit" style="margin-top:8px">Send request</button>
                </form>
              </details>
            <?php endif; ?>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="empty">No mentors found for this track yet.</p>
  <?php endif; ?>

<?php elseif ($tab === 'requests'): ?>
  <?php if ($my): ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Mentor</th><th>Message</th><th>Sent</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($my as $r): ?>
        <tr>
          <td><a href="member.php?id=<?= (int) $r['mentor_id'] ?>"><?= e(full_name($r)) ?></a><br><span class="muted small"><?= e($r['track']) ?></span></td>
          <td><?= e($r['message']) ?></td>
          <td><?= e(time_ago($r['created_at'])) ?></td>
          <td><?= status_badge($r['status']) ?></td>
          <td><?php if ($r['status'] === 'accepted'): ?><a class="btn btn-small btn-outline" href="messages.php?with=<?= (int) $r['mentor_id'] ?>">Message mentor</a><?php endif; ?>
            <?php if ($r['status'] === 'pending'): ?>
              <form method="post" class="inline-form"><?= csrf_field() ?>
                <input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <button class="btn btn-small btn-outline" type="submit">Cancel</button></form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php else: ?>
    <p class="empty">You have not sent any mentorship requests yet. <a href="mentorship.php?tab=find">Find a mentor</a>.</p>
  <?php endif; ?>

<?php else: ?>
  <?php if ($incoming): ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Member</th><th>Message</th><th>Received</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($incoming as $r): ?>
        <tr>
          <td><a href="member.php?id=<?= (int) $r['uid'] ?>"><?= e(full_name($r)) ?></a><br><span class="muted small"><?= e($r['track']) ?></span></td>
          <td><?= e($r['message']) ?></td>
          <td><?= e(time_ago($r['created_at'])) ?></td>
          <td><?= status_badge($r['status']) ?></td>
          <td><?php if ($r['status'] === 'accepted'): ?><a class="btn btn-small btn-outline" href="messages.php?with=<?= (int) $r['uid'] ?>">Message mentee</a><?php endif; ?>
            <?php if ($r['status'] === 'pending'): ?>
              <div class="actions">
                <?php foreach (['accept' => 'Accept', 'decline' => 'Decline'] as $d => $label): ?>
                  <form method="post" class="inline-form"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="respond"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <input type="hidden" name="decision" value="<?= e($d) ?>">
                    <button class="btn btn-small <?= $d === 'decline' ? 'btn-outline' : '' ?>" type="submit"><?= e($label) ?></button></form>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php else: ?>
    <p class="empty">No mentorship requests yet.</p>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
