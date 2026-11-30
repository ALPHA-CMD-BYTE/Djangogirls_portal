<?php
$base = '../';
require_once __DIR__ . '/../includes/functions.php';
require_permission('content.review');
$pdo = db();
if (post_guard()) {
    $type = $_POST['type'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $note = trim($_POST['note'] ?? '');
    if (!in_array($decision, ['approved', 'rejected'], true) || mb_strlen($note) > 500) {
        set_flash('error', 'Choose an approval decision and keep review notes under 500 characters.');
        redirect('reviews.php');
    }
    $map = [
        'resource' => ['resources', 'moderation_status', 'created_by', 'moderation_note'],
        'event' => ['events', 'moderation_status', 'created_by', 'moderation_note'],
        'announcement' => ['announcements', 'moderation_status', 'created_by', 'moderation_note'],
    ];
    if (!isset($map[$type])) { set_flash('error', 'Invalid content type.'); redirect('reviews.php'); }
    [$table, $statusCol, $ownerCol, $noteCol] = $map[$type];
    $stmt = $pdo->prepare("SELECT id, {$ownerCol} AS owner_id, {$statusCol} AS status, title FROM {$table} WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $item = $stmt->fetch();
    if (!$item) { set_flash('error', 'Submission not found.'); redirect('reviews.php'); }
    $pdo->prepare("UPDATE {$table} SET {$statusCol} = :status, {$noteCol} = :note, approved_by = :by, approved_at = UTC_TIMESTAMP() WHERE id = :id")
        ->execute([':status' => $decision, ':note' => $note ?: null, ':by' => (int) current_user()['id'], ':id' => $id]);
    audit_log('content.' . $decision, $type, $id, ['status' => $item['status']], ['status' => $decision, 'note' => $note]);
    notify_user((int) $item['owner_id'], 'content_decision', 'Your submission was ' . $decision, 'The administrator ' . $decision . ' your submission: ' . $item['title'] . ($note ? '. Note: ' . $note : '.'), $type === 'resource' ? 'mentor_content.php' : ($type === 'event' ? 'mentor_content.php' : 'mentor_content.php'), (int) current_user()['id']);
    set_flash('success', 'The submission was ' . $decision . '.');
    redirect('reviews.php');
}
$resources = $pdo->query("SELECT r.*, u.first_name, u.last_name FROM resources r JOIN users u ON u.id=r.created_by WHERE r.moderation_status='pending' ORDER BY r.created_at")->fetchAll();
$events = $pdo->query("SELECT e.*, u.first_name, u.last_name FROM events e JOIN users u ON u.id=e.created_by WHERE e.moderation_status='pending' ORDER BY e.created_at")->fetchAll();
$announcements = $pdo->query("SELECT a.*, u.first_name, u.last_name FROM announcements a JOIN users u ON u.id=a.created_by WHERE a.moderation_status='pending' ORDER BY a.created_at")->fetchAll();
$pageTitle = 'Content approvals'; $activePage = 'admin'; $adminActive = 'reviews';
require __DIR__ . '/../includes/header.php'; require __DIR__ . '/../includes/admin_nav.php';
?>
<div class="page-head"><div><h1>Content approvals</h1><p class="muted">Only authorised content reviewers can publish mentor-submitted content.</p></div></div>
<?php foreach ($resources as $r): ?><article class="approval-card"><span class="badge">Learning resource</span><h2><?= e($r['title']) ?></h2><p><?= e($r['description']) ?></p><p class="muted small">Submitted by <?= e($r['first_name'] . ' ' . $r['last_name']) ?> · <?= e(local_datetime($r['created_at'])) ?> · <?= e($r['track']) ?></p><?php if ($r['body']): ?><div class="prose"><?= nl($r['body']) ?></div><?php endif; ?><?php if ($r['url']): ?><p><a href="<?= e($r['url']) ?>" rel="noopener noreferrer" target="_blank">Review external link</a></p><?php endif; ?><form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="type" value="resource"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><div class="field"><label>Review note (optional)</label><input name="note" maxlength="500"></div><div class="approval-actions"><button class="btn btn-small" name="decision" value="approved">Approve and publish</button><button class="btn btn-small btn-danger" name="decision" value="rejected">Reject</button></div></form></article><?php endforeach; ?>
<?php foreach ($events as $ev): ?><article class="approval-card"><span class="badge">Event / Workshop</span><h2><?= e($ev['title']) ?></h2><p><?= e($ev['description']) ?></p><p class="muted small">Submitted by <?= e($ev['first_name'] . ' ' . $ev['last_name']) ?> · <?= e(short_date($ev['event_date'])) ?>, <?= e(fmt_time($ev['start_time'])) ?> · <?= e($ev['venue']) ?></p><form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="type" value="event"><input type="hidden" name="id" value="<?= (int) $ev['id'] ?>"><div class="field"><label>Review note (optional)</label><input name="note" maxlength="500"></div><div class="approval-actions"><button class="btn btn-small" name="decision" value="approved">Approve and publish</button><button class="btn btn-small btn-danger" name="decision" value="rejected">Reject</button></div></form></article><?php endforeach; ?>
<?php foreach ($announcements as $a): ?><article class="approval-card"><span class="badge">Announcement</span><h2><?= e($a['title']) ?></h2><div class="prose"><?= nl($a['body']) ?></div><p class="muted small">Submitted by <?= e($a['first_name'] . ' ' . $a['last_name']) ?> · <?= e(local_datetime($a['created_at'])) ?></p><form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="type" value="announcement"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><div class="field"><label>Review note (optional)</label><input name="note" maxlength="500"></div><div class="approval-actions"><button class="btn btn-small" name="decision" value="approved">Approve and publish</button><button class="btn btn-small btn-danger" name="decision" value="rejected">Reject</button></div></form></article><?php endforeach; ?>
<?php if (!$resources && !$events && !$announcements): ?><div class="empty-state">There are no submissions waiting for approval.</div><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
