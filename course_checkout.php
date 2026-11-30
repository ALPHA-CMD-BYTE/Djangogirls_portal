<?php
require_once __DIR__.'/includes/functions.php';require_login();require_verified_account();$uid=(int)current_user()['id'];$courseId=(int)($_GET['id']??0);
$q=db()->prepare("SELECT * FROM courses WHERE id=:id AND status='published' AND access_type='paid'");$q->execute([':id'=>$courseId]);$course=$q->fetch();if(!$course){set_flash('error','Paid course not found.');redirect('courses.php');}
$paid=db()->prepare("SELECT id FROM course_enrolments WHERE user_id=:u AND course_id=:c AND status IN ('paid','completed')");$paid->execute([':u'=>$uid,':c'=>$courseId]);if($paid->fetchColumn()){redirect('course.php?id='.$courseId);}
if(post_guard()){
 $transaction=trim($_POST['provider_reference']??'');
 if(mb_strlen($transaction)<4 || mb_strlen($transaction)>120){set_flash('error','Enter the transaction reference supplied by your payment provider.');redirect('course_checkout.php?id='.$courseId);}
 $reference='DGF-'.strtoupper(bin2hex(random_bytes(8)));
 $duplicate=db()->prepare("SELECT id FROM course_payments WHERE provider='orange_money_webpay' AND provider_reference=:provider_ref AND status IN ('pending','verified') LIMIT 1");
 $duplicate->execute([':provider_ref'=>$transaction]);
 if($duplicate->fetchColumn()){set_flash('error','That provider transaction reference has already been submitted. Please check the reference or contact support.');redirect('course_checkout.php?id='.$courseId);}
 db()->beginTransaction();try{
  db()->prepare("INSERT INTO course_payments (user_id,course_id,payment_reference,provider,provider_reference,amount,currency,status) VALUES (:u,:c,:ref,'orange_money_webpay',:provider_ref,:amount,:currency,'pending')")
   ->execute([':u'=>$uid,':c'=>$courseId,':ref'=>$reference,':provider_ref'=>$transaction,':amount'=>$course['price'],':currency'=>$course['currency']]);
  $paymentId=(int)db()->lastInsertId();
  db()->prepare("INSERT INTO course_enrolments (user_id,course_id,status) VALUES (:u,:c,'pending_payment') ON DUPLICATE KEY UPDATE status=IF(status IN ('cancelled','pending_payment'),'pending_payment',status)")->execute([':u'=>$uid,':c'=>$courseId]);
  db()->commit();audit_log('payment.submitted','course_payment',$paymentId,null,['payment_reference'=>$reference,'provider_reference'=>$transaction]);
  $admins=db()->query("SELECT id FROM users WHERE role='admin' AND status='active'")->fetchAll(PDO::FETCH_COLUMN);foreach($admins as $adminId){if(has_permission('payments.manage',(int)$adminId))notify_user((int)$adminId,'payment_review','Course payment needs review','A learner submitted a course payment reference for '.$course['title'].'.','admin/payments.php',$uid);}
  set_flash('success','Your payment reference has been submitted. Course access remains locked until the finance team confirms the payment. Reference: '.$reference);redirect('course.php?id='.$courseId);
 }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();error_log($e->getMessage());set_flash('error','We could not submit the payment record. Please try again or contact support.');redirect('course_checkout.php?id='.$courseId);}
}
$pageTitle='Course payment';$activePage='courses';require __DIR__.'/includes/header.php';
?>
<div class="page-head"><div><p class="eyebrow">Advanced learning</p><h1>Course payment</h1><p class="muted">You are registering for <?= e($course['title']) ?>.</p></div></div>
<section class="card payment-summary"><h2><?= e($course['title']) ?></h2><p><?= e($course['short_description']) ?></p><strong class="price-large"><?= e($course['currency']) ?> <?= number_format((float)$course['price'],2) ?></strong><p class="muted small">Payment method shown: Orange Money Web Payment. This installation is currently in payment-reference review mode; no direct provider checkout is enabled yet.</p></section>
<section class="card"><h2>Submit your payment reference</h2><p>Complete the payment using the organisation’s confirmed payment instructions, then enter the transaction reference issued by the provider. Do not enter your PIN, OTP, password or card details.</p><form method="post" class="stack"><?= csrf_field() ?><div class="field"><label for="provider_reference">Provider transaction reference</label><input id="provider_reference" name="provider_reference" maxlength="120" required autocomplete="off"></div><button class="btn">Submit for finance review</button></form><p class="small muted">Submitting a reference does not unlock the course. An authorised finance administrator must reconcile it against the provider’s merchant records.</p></section>
<?php require __DIR__.'/includes/footer.php'; ?>
