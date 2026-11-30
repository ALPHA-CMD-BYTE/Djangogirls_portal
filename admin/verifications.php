<?php
$base = '../';
require_once __DIR__ . '/../includes/functions.php';
require_permission('verifications.review');
$pdo = db();
if (post_guard()) {
    $id=(int)($_POST['user_id']??0); $decision=$_POST['decision']??''; $note=trim($_POST['note']??'');
    if (!in_array($decision,['approved','rejected'],true) || mb_strlen($note)>500) { set_flash('error','Invalid verification decision or note.'); redirect('verifications.php'); }
    $q=$pdo->prepare("SELECT id,first_name,last_name,role,verification_status FROM users WHERE id=:id AND role IN ('member','mentor')"); $q->execute([':id'=>$id]); $u=$q->fetch();
    if(!$u){set_flash('error','Account not found.'); redirect('verifications.php');}
    $pdo->prepare('UPDATE users SET verification_status=:s, verification_note=:n WHERE id=:id')->execute([':s'=>$decision,':n'=>$note?:null,':id'=>$id]);
    notify_user($id,'verification_'.$decision,'Eligibility review: '.$decision, $decision==='approved'?'Your account eligibility declaration has been approved. You can now use the platform features available to your role.':'Your eligibility declaration was not approved. Please review the note and contact the platform team if you need assistance.'.($note?' Note: '.$note:''),'dashboard.php',(int)current_user()['id']);
    audit_log('verification.'.$decision,'user',$id,['verification_status'=>$u['verification_status']],['verification_status'=>$decision,'note'=>$note]);
    set_flash('success','Account verification updated.'); redirect('verifications.php');
}
$pending=$pdo->query("SELECT id,first_name,last_name,email,role,track,location,age_group,guardian_consent,guardian_contact,created_at,verification_status,verification_note FROM users WHERE role IN ('member','mentor') AND verification_status='pending' ORDER BY created_at ASC")->fetchAll();
$recent=$pdo->query("SELECT id,first_name,last_name,email,role,verification_status,verification_note FROM users WHERE role IN ('member','mentor') AND verification_status IN ('approved','rejected') ORDER BY id DESC LIMIT 30")->fetchAll();
$pageTitle='Eligibility verification'; $activePage='admin'; $adminActive='verifications'; require __DIR__.'/../includes/header.php'; require __DIR__.'/../includes/admin_nav.php';
?>
<div class="page-head"><div><h1>Eligibility verification</h1><p class="muted">Review the applicant’s eligibility declaration. Do not use appearance, facial recognition or AI guesses. The platform has no age ceiling.</p></div><span class="badge badge-warn"><?= count($pending) ?> pending</span></div>
<?php foreach($pending as $u): ?><article class="approval-card"><div class="page-head"><div><h2><?= e($u['first_name'].' '.$u['last_name']) ?></h2><p class="muted"><?= e($u['email']) ?> · <?= e(ucfirst($u['role'])) ?> · <?= e($u['track']) ?></p><p class="small muted">Registered <?= e(local_datetime($u['created_at'])) ?><?= $u['location']?' · '.e($u['location']):'' ?></p><p class="small"><strong>Safeguarding:</strong> <?= e(str_replace('_',' ',$u['age_group'])) ?> · Guardian consent: <?= $u['guardian_consent']?'Recorded':'Not recorded' ?><?= $u['guardian_contact']?' · Contact supplied: '.e($u['guardian_contact']):'' ?></p></div><span class="badge badge-warn">Pending</span></div><form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><div class="field"><label>Review note (optional)</label><textarea name="note" maxlength="500" placeholder="Explain any action needed. Do not request unnecessary sensitive documents."></textarea></div><div class="approval-actions"><button class="btn" name="decision" value="approved">Approve declaration</button><button class="btn btn-danger" name="decision" value="rejected">Reject with explanation</button></div></form></article><?php endforeach; ?>
<?php if(!$pending): ?><div class="empty-state">There are no pending eligibility declarations.</div><?php endif; ?>
<section><h2>Recent decisions</h2><div class="table-wrap"><table class="table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Decision</th><th>Note</th></tr></thead><tbody><?php foreach($recent as $u): ?><tr><td><?= e($u['first_name'].' '.$u['last_name']) ?></td><td><?= e($u['email']) ?></td><td><?= e(ucfirst($u['role'])) ?></td><td><span class="badge <?= $u['verification_status']==='approved'?'badge-ok':'badge-bad' ?>"><?= e(ucfirst($u['verification_status'])) ?></span></td><td><?= e($u['verification_note']??'—') ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php require __DIR__.'/../includes/footer.php'; ?>
