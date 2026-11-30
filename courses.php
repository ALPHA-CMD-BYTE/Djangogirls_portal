<?php
require_once __DIR__.'/includes/functions.php'; require_login();
$user=current_user(); $uid=(int)$user['id'];
if(post_guard()){
 require_verified_account();
 $courseId=(int)($_POST['course_id']??0); $q=db()->prepare("SELECT * FROM courses WHERE id=:id AND status='published'");$q->execute([':id'=>$courseId]);$course=$q->fetch();
 if(!$course){set_flash('error','This course is not available.');redirect('courses.php');}
 if($course['access_type']==='paid'){redirect('course_checkout.php?id='.$courseId);}
 db()->prepare("INSERT INTO course_enrolments (user_id,course_id,status) VALUES (:u,:c,'enrolled') ON DUPLICATE KEY UPDATE status=IF(status='cancelled','enrolled',status)")->execute([':u'=>$uid,':c'=>$courseId]);
 notify_user($uid,'course_enrolment','Course enrolment confirmed','You are enrolled in '.$course['title'].'. Start your first lesson when ready.','course.php?id='.$courseId);
 set_flash('success','You are enrolled in this free course.'); redirect('course.php?id='.$courseId);
}
$rows=db()->prepare("SELECT c.*, CONCAT(u.first_name,' ',u.last_name) instructor_name, e.status enrolment_status, (SELECT COUNT(*) FROM course_lessons l JOIN course_modules m ON m.id=l.module_id WHERE m.course_id=c.id) lesson_count FROM courses c LEFT JOIN users u ON u.id=c.instructor_id LEFT JOIN course_enrolments e ON e.course_id=c.id AND e.user_id=:u WHERE c.status='published' ORDER BY c.access_type='free' DESC,c.created_at DESC");$rows->execute([':u'=>$uid]);$courses=$rows->fetchAll();
$pageTitle='Courses and Learning Academy';$activePage='courses';require __DIR__.'/includes/header.php';
?>
<div class="page-head"><div><p class="eyebrow">Learn at your pace</p><h1>Courses and Learning Academy</h1><p class="muted">Build confidence through free foundations and progress into advanced professional learning.</p></div></div>
<div class="course-intro"><div><strong>Free beginner courses</strong><p>Start with essential digital skills at no cost.</p></div><div><strong>Paid advanced courses</strong><p>Unlock structured professional training after payment is verified.</p></div></div>
<div class="grid grid-3 course-grid"><?php foreach($courses as $c): ?><article class="course-card"><div class="course-card-top"><span class="badge <?= $c['access_type']==='free'?'badge-ok':'badge-warn' ?>"><?= $c['access_type']==='free'?'Free course':'Advanced · Paid' ?></span><span class="small muted"><?= e(ucfirst($c['level'])) ?></span></div><h2><?= e($c['title']) ?></h2><p><?= e($c['short_description']) ?></p><div class="course-meta"><span><?= e($c['category']) ?></span><span><?= (int)$c['lesson_count'] ?> lessons</span><span><?= e($c['duration_label']?:'Self-paced') ?></span></div><p class="course-instructor">Instructor: <?= e($c['instructor_name']??'Django Girls Learning Team') ?></p><div class="course-card-bottom"><strong><?= $c['access_type']==='free'?'Free':'SLE '.number_format((float)$c['price'],2) ?></strong><a class="btn btn-small" href="course.php?id=<?= (int)$c['id'] ?>">View course</a></div><?php if($c['enrolment_status']): ?><p class="small muted">Your status: <?= e(str_replace('_',' ',ucfirst($c['enrolment_status']))) ?></p><?php endif; ?></article><?php endforeach; ?></div>
<?php if(!$courses): ?><div class="empty-state">Courses are being prepared. Please check back soon.</div><?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
