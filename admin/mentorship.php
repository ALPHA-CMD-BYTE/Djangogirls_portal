<?php
$base = '../';
require_once __DIR__ . '/../includes/functions.php';
require_permission('mentorship.manage');
$pdo = db();

if (post_guard()) {
    $memberId = (int) ($_POST['member_id'] ?? 0);
    $mentorId = (int) ($_POST['mentor_id'] ?? 0);
    $note = trim($_POST['note'] ?? 'Administrator-assigned mentorship.');
    $memberQ = $pdo->prepare("SELECT id, first_name, last_name FROM users WHERE id=:id AND role='member' AND status='active'");
    $memberQ->execute([':id' => $memberId]);
    $member = $memberQ->fetch();
    $mentorQ = $pdo->prepare("SELECT id, first_name, last_name FROM users WHERE id=:id AND role='mentor' AND status='active'");
    $mentorQ->execute([':id' => $mentorId]);
    $mentor = $mentorQ->fetch();
    if (!$member || !$mentor || $memberId === $mentorId || mb_strlen($note) > 500) {
        set_flash('error', 'Choose an active member and an active mentor.');
    } else {
        $active = $pdo->prepare("SELECT id, mentor_id FROM mentorships WHERE mentee_id=:m AND status='accepted' ORDER BY responded_at DESC LIMIT 1");
        $active->execute([':m' => $memberId]);
        $current = $active->fetch();
        if ($current && (int)$current['mentor_id'] !== $mentorId) {
            set_flash('error', 'This member already has another active mentor. End or review that relationship before assigning a new mentor.');
        } else {
            $existing = $pdo->prepare('SELECT id,status FROM mentorships WHERE mentee_id=:m AND mentor_id=:t ORDER BY created_at DESC LIMIT 1');
            $existing->execute([':m' => $memberId, ':t' => $mentorId]);
            $rel = $existing->fetch();
            if ($rel && $rel['status'] === 'accepted') {
                set_flash('info', 'This mentorship relationship is already active.');
            } else {
                if ($rel) {
                    $pdo->prepare("UPDATE mentorships SET status='accepted', message=:msg, responded_at=UTC_TIMESTAMP() WHERE id=:id")
                        ->execute([':msg' => $note, ':id' => $rel['id']]);
                    $relationshipId = (int)$rel['id'];
                } else {
                    $pdo->prepare("INSERT INTO mentorships (mentee_id,mentor_id,message,status,responded_at) VALUES (:m,:t,:msg,'accepted',UTC_TIMESTAMP())")
                        ->execute([':m'=>$memberId, ':t'=>$mentorId, ':msg'=>$note]);
                    $relationshipId = (int)$pdo->lastInsertId();
                }
                get_or_create_conversation($memberId, $mentorId);
                $actor = (int) current_user()['id'];
                notify_user($memberId, 'mentorship_assigned', 'A mentor has been assigned to you', full_name($mentor) . ' is now your mentor. You can message them privately.', 'mentorship.php?tab=requests', $actor);
                notify_user($mentorId, 'mentorship_assigned', 'A mentee has been assigned to you', full_name($member) . ' has been assigned to you. A private conversation is ready.', 'mentorship.php?tab=incoming', $actor);
                audit_log('mentorship.admin_assigned', 'mentorship', $relationshipId, $rel ?: null, ['mentee_id'=>$memberId,'mentor_id'=>$mentorId,'status'=>'accepted']);
                set_flash('success', 'Mentorship assigned. Both users have been notified and a private conversation is ready.');
            }
        }
    }
    redirect('mentorship.php');
}

$members = $pdo->query("SELECT id,first_name,last_name,email FROM users WHERE role='member' AND status='active' ORDER BY first_name,last_name")->fetchAll();
$mentors = $pdo->query("SELECT id,first_name,last_name,email FROM users WHERE role='mentor' AND status='active' ORDER BY first_name,last_name")->fetchAll();
$rows = $pdo->query("SELECT m.*, CONCAT(a.first_name,' ',a.last_name) AS member_name, a.email AS member_email, CONCAT(b.first_name,' ',b.last_name) AS mentor_name, b.email AS mentor_email FROM mentorships m JOIN users a ON a.id=m.mentee_id JOIN users b ON b.id=m.mentor_id ORDER BY (m.status='accepted') DESC,m.created_at DESC LIMIT 250")->fetchAll();
$pageTitle='Mentorship management'; $activePage='admin'; $adminActive='mentorship';
require __DIR__ . '/../includes/header.php'; require __DIR__ . '/../includes/admin_nav.php';
?>
<div class="page-head"><div><h1>Mentorship management</h1><p class="muted">Assign relationships, review requests and keep each mentor–mentee conversation separate.</p></div></div>
<section class="card"><h2>Assign a member to a mentor</h2><form method="post" class="stack"><?= csrf_field() ?><div class="two-col"><div class="field"><label for="member_id">Member</label><select id="member_id" name="member_id" required><option value="">Choose a member</option><?php foreach($members as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['first_name'].' '.$m['last_name'].' · '.$m['email']) ?></option><?php endforeach; ?></select></div><div class="field"><label for="mentor_id">Mentor</label><select id="mentor_id" name="mentor_id" required><option value="">Choose a mentor</option><?php foreach($mentors as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['first_name'].' '.$m['last_name'].' · '.$m['email']) ?></option><?php endforeach; ?></select></div></div><div class="field"><label for="note">Assignment note</label><textarea id="note" name="note" maxlength="500">Administrator-assigned mentorship.</textarea></div><button class="btn" type="submit">Assign mentor and notify both users</button></form></section>
<section><div class="page-head"><div><h2>Mentorship relationships</h2><p class="muted">Showing the most recent 250 records.</p></div></div><div class="table-wrap"><table class="table"><thead><tr><th>Member</th><th>Mentor</th><th>Request / note</th><th>Created</th><th>Status</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= e($r['member_name']) ?><br><small class="muted"><?= e($r['member_email']) ?></small></td><td><?= e($r['mentor_name']) ?><br><small class="muted"><?= e($r['mentor_email']) ?></small></td><td><?= e($r['message']) ?></td><td><?= e(local_datetime($r['created_at'])) ?></td><td><span class="badge <?= $r['status']==='accepted'?'badge-ok':($r['status']==='pending'?'badge-warn':'badge-bad') ?>"><?= e(ucfirst($r['status'])) ?></span></td></tr><?php endforeach; ?></tbody></table></div><?php if(!$rows): ?><p class="empty-state">No mentorship relationships have been recorded.</p><?php endif; ?></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
