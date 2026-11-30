<?php
$base='../';require_once __DIR__.'/../includes/functions.php';require_permission('payments.manage');$pdo=db();
if(post_guard()){
 $id=(int)($_POST['payment_id']??0);$decision=$_POST['decision']??'';$note=trim($_POST['note']??'');
 if(!in_array($decision,['verified','failed','refunded'],true) || mb_strlen($note)>500){set_flash('error','Invalid payment action.');redirect('payments.php');}
 $q=$pdo->prepare('SELECT p.*,c.title course_title FROM course_payments p JOIN courses c ON c.id=p.course_id WHERE p.id=:id');$q->execute([':id'=>$id]);$payment=$q->fetch();
 if(!$payment || ($decision==='verified' && !$payment['provider_reference'])){set_flash('error','Payment record is missing or has no provider reference.');redirect('payments.php');}
 $pdo->prepare('UPDATE course_payments SET status=:s,verified_by=:by,verified_at=UTC_TIMESTAMP() WHERE id=:id')->execute([':s'=>$decision,':by'=>(int)current_user()['id'],':id'=>$id]);
 if($decision==='verified'){
  // A verified reference grants access even if the enrolment was still in its initial state.
  $pdo->prepare("UPDATE course_enrolments SET status=CASE WHEN status='completed' THEN 'completed' ELSE 'paid' END WHERE user_id=:u AND course_id=:c")->execute([':u'=>$payment['user_id'],':c'=>$payment['course_id']]);
  notify_user((int)$payment['user_id'],'payment_verified','Course payment verified','Your payment for '.$payment['course_title'].' has been verified. Full course access is now available.','course.php?id='.$payment['course_id'],(int)current_user()['id']);
 } elseif($decision==='refunded'){
  // Do not remove access if a different verified payment still covers this enrolment.
  $remaining=$pdo->prepare("SELECT COUNT(*) FROM course_payments WHERE user_id=:u AND course_id=:c AND status='verified' AND id<>:id");
  $remaining->execute([':u'=>$payment['user_id'],':c'=>$payment['course_id'],':id'=>$id]);
  if((int)$remaining->fetchColumn()===0){
   $pdo->prepare("UPDATE course_enrolments SET status='cancelled' WHERE user_id=:u AND course_id=:c")->execute([':u'=>$payment['user_id'],':c'=>$payment['course_id']]);
  }
  notify_user((int)$payment['user_id'],'payment_refunded','Course payment marked as refunded','Your payment record for '.$payment['course_title'].' was marked refunded. Contact the platform team if you have questions.','course.php?id='.$payment['course_id'],(int)current_user()['id']);
 }
 audit_log('payment.'.$decision,'course_payment',$id,['status'=>$payment['status']],['status'=>$decision,'note'=>$note]);set_flash('success','Payment record updated.');redirect('payments.php');
}
$rows=$pdo->query('SELECT p.*,u.first_name,u.last_name,u.email,c.title course_title FROM course_payments p JOIN users u ON u.id=p.user_id JOIN courses c ON c.id=p.course_id ORDER BY p.created_at DESC LIMIT 500')->fetchAll();
$pageTitle='Course payments';$activePage='admin';$adminActive='payments';require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/admin_nav.php';
?>
<div class="page-head"><div><h1>Course payments</h1><p class="muted">Review submitted references and reconcile them with the payment provider’s merchant records. These are not automatically verified webhooks.</p></div></div>
<div class="table-wrap"><table class="table"><thead><tr><th>Date</th><th>Learner</th><th>Course</th><th>Amount</th><th>Reference</th><th>Status</th><th>Review</th></tr></thead><tbody><?php foreach($rows as $p): ?><tr><td><?= e(local_datetime($p['created_at'])) ?></td><td><?= e($p['first_name'].' '.$p['last_name']) ?><br><small><?= e($p['email']) ?></small></td><td><?= e($p['course_title']) ?></td><td><?= e($p['currency']) ?> <?= number_format((float)$p['amount'],2) ?></td><td><strong><?= e($p['payment_reference']) ?></strong><br><small><?= e($p['provider_reference']?:'No provider reference') ?></small></td><td><span class="badge <?= $p['status']==='verified'?'badge-ok':($p['status']==='pending'?'badge-warn':'badge-bad') ?>"><?= e(ucfirst($p['status'])) ?></span></td><td><?php if($p['status']==='pending'): ?><form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>"><input name="note" maxlength="500" placeholder="Reconciliation note"><div class="approval-actions"><button class="btn btn-small" name="decision" value="verified">Verify & unlock</button><button class="btn btn-small btn-outline" name="decision" value="failed">Mark failed</button></div></form><?php elseif($p['status']==='verified'): ?><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>"><button class="btn btn-small btn-outline" name="decision" value="refunded" onclick="return confirm('Mark this payment as refunded and cancel course access?')">Record refund</button></form><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php if(!$rows): ?><p class="empty-state">No course payments have been submitted.</p><?php endif; ?>
<?php require __DIR__.'/../includes/footer.php'; ?>
