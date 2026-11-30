<?php
require_once __DIR__.'/includes/functions.php';require_login();$uid=(int)current_user()['id'];$lessonId=(int)($_GET['id']??0);
$q=db()->prepare('SELECT l.*,m.title module_title,m.course_id,c.title course_title,c.access_type,c.status course_status FROM course_lessons l JOIN course_modules m ON m.id=l.module_id JOIN courses c ON c.id=m.course_id WHERE l.id=:id');$q->execute([':id'=>$lessonId]);$lesson=$q->fetch();if(!$lesson||$lesson['course_status']!=='published'){set_flash('error','Lesson not found.');redirect('courses.php');}
$access=can_access_course($uid,['id'=>$lesson['course_id'],'access_type'=>$lesson['access_type']]) || (bool)$lesson['is_preview'];if(!$access){set_flash('error','This lesson is locked until the course is enrolled or payment is verified.');redirect('course.php?id='.$lesson['course_id']);}
if(post_guard() && ($_POST['action']??'')==='complete'){
 require_verified_account();
 db()->prepare('INSERT IGNORE INTO course_lesson_progress (user_id,lesson_id) VALUES (:u,:l)')->execute([':u'=>$uid,':l'=>$lessonId]);
 audit_log('course.lesson_completed','lesson',$lessonId,null,['user_id'=>$uid]);
 $code=issue_course_certificate($uid,(int)$lesson['course_id']);
 set_flash('success',$code?'Lesson completed. Congratulations — your completion certificate is ready.':'Lesson marked complete. Continue with the remaining lessons and required final assessment.');redirect('lesson.php?id='.$lessonId);
}
$done=db()->prepare('SELECT completed_at FROM course_lesson_progress WHERE user_id=:u AND lesson_id=:l');$done->execute([':u'=>$uid,':l'=>$lessonId]);$completed=$done->fetchColumn();
$pageTitle=$lesson['title'];$activePage='courses';require __DIR__.'/includes/header.php';
?>
<p class="small"><a href="course.php?id=<?= (int)$lesson['course_id'] ?>">← Back to <?= e($lesson['course_title']) ?></a></p><div class="page-head"><div><p class="eyebrow"><?= e($lesson['module_title']) ?></p><h1><?= e($lesson['title']) ?></h1></div><?php if($completed): ?><span class="badge badge-ok">Completed</span><?php endif; ?></div>
<article class="card prose"><?php if($lesson['content_type']==='video' && $lesson['media_url']): ?><p><a href="<?= e($lesson['media_url']) ?>" target="_blank" rel="noopener noreferrer">Open video lesson</a></p><?php endif; ?><?= nl((string)($lesson['content']??'')) ?><?php if($lesson['content_type']==='link' && $lesson['media_url']): ?><p><a href="<?= e($lesson['media_url']) ?>" target="_blank" rel="noopener noreferrer">Open learning resource</a></p><?php endif; ?><?php if($lesson['file_path']): ?><p><a class="btn btn-outline" href="course_download.php?id=<?= (int)$lessonId ?>">Download lesson material</a></p><?php endif; ?></article>
<?php if(!$completed && !$lesson['is_preview']): ?><form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="complete"><p>When you have finished this lesson, mark it as completed to update your learning progress.</p><button class="btn">Mark lesson complete</button></form><?php elseif(!$completed && $lesson['is_preview']): ?><p class="muted small">Preview lessons do not count towards course completion until you enrol.</p><?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
